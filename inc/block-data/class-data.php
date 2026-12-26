<?php
namespace epiphyt\Form_Block\block_data;

use epiphyt\Form_Block\form_data\Data as Form_Data;
use epiphyt\Form_Block\submissions\methods\Local_Storage;
use WP_HTML_Tag_Processor;
use WP_Post;

/**
 * Block data class.
 * 
 * @author	Epiphyt
 * @license	GPL2
 * @package	epiphyt\Form_Block
 */
final class Data {
	// version 2 stores decoded text instead of HTML
	private const DATA_VERSION = 2;
	
	// boolean attributes whose value is their name, if set without value
	private const NAMED_BOOLEAN_ATTRIBUTES = [
		'checked',
		'compact',
		'declare',
		'defer',
		'disabled',
		'ismap',
		'multiple',
		'nohref',
		'noresize',
		'noshade',
		'nowrap',
		'readonly',
		'selected',
	];
	
	/**
	 * @var		\epiphyt\Form_Block\block_data\Data
	 */
	public static ?self $instance = null;
	
	/**
	 * @var		int[] IDs of the synced patterns that are currently processed
	 */
	private array $current_refs = [];
	
	/**
	 * Initialize the class.
	 */
	public function init(): void {
		\add_action( 'deleted_post', [ $this, 'remove_post' ] );
		\add_action( 'init', [ self::class, 'upgrade_data' ] );
		\add_action( 'save_post', [ $this, 'set' ], 20, 2 );
		\add_action( 'update_option_widget_block', [ $this, 'set_for_widget' ], 20, 2 );
		\add_filter( 'form_block_get_data', [ $this, 'set_contextual_block_data' ], 5, 5 );
	}
	
	/**
	 * Check whether the current user can edit all other objects containing a form.
	 * 
	 * @since	1.9.0
	 * 
	 * @param	array<int|string>	$object_ids Object IDs containing the form
	 * @param	int|string			$current_id Object ID to ignore
	 * @return	bool Whether the current user can edit all other objects
	 */
	private static function can_edit_other_objects( array $object_ids, int|string $current_id ): bool {
		foreach ( $object_ids as $object_id ) {
			if ( $object_id === $current_id ) {
				continue;
			}
			
			if ( ! \is_numeric( $object_id ) ) {
				if ( ! \current_user_can( 'edit_theme_options' ) ) {
					return false;
				}
				
				continue;
			}
			
			// deleted posts stay in the list, but nobody can edit them
			if ( \get_post( (int) $object_id ) && ! \current_user_can( 'edit_post', (int) $object_id ) ) {
				return false;
			}
		}
		
		return true;
	}
	
	/**
	 * Decode text of fields, which has been stored HTML-encoded before data version 2.
	 * 
	 * @since	1.9.0
	 * 
	 * @param	mixed[]	$fields Fields data
	 * @return	mixed[] Fields data with decoded text
	 */
	private static function decode_legacy_fields( array $fields ): array {
		$entities = [
			'&amp;' => '&',
			'&gt;' => '>',
			'&lt;' => '<',
		];
		
		foreach ( $fields as $key => $field ) {
			if ( ! \is_array( $field ) ) {
				continue;
			}
			
			if ( isset( $field['label'] ) && \is_string( $field['label'] ) ) {
				$fields[ $key ]['label'] = \strtr( $field['label'], $entities );
			}
			
			if ( isset( $field['legend']['textContent'] ) && \is_string( $field['legend']['textContent'] ) ) {
				$fields[ $key ]['legend']['textContent'] = \strtr( $field['legend']['textContent'], $entities );
			}
			
			if ( ! empty( $field['options'] ) && \is_array( $field['options'] ) ) {
				foreach ( $field['options'] as $option_key => $option ) {
					if ( isset( $option['value'] ) && \is_string( $option['value'] ) ) {
						$fields[ $key ]['options'][ $option_key ]['value'] = \strtr( $option['value'], $entities );
					}
				}
			}
			
			if ( ! empty( $field['fields'] ) && \is_array( $field['fields'] ) ) {
				$fields[ $key ]['fields'] = self::decode_legacy_fields( $field['fields'] );
			}
		}
		
		return $fields;
	}
	
	/**
	 * Delete the data of a form that isn't used anymore.
	 * 
	 * As long as there are submissions, the data is required to display them and
	 * to delete them automatically.
	 * 
	 * @since	1.9.1
	 * 
	 * @param	int|string	$form_id The form ID
	 */
	public static function delete_unused( int|string $form_id ): void {
		$form_ids = \get_option( 'form_block_form_ids', [] );
		
		if (
			! isset( $form_ids[ $form_id ] )
			|| ! empty( $form_ids[ $form_id ] )
			|| Local_Storage::has_submissions( (string) $form_id )
		) {
			return;
		}
		
		unset( $form_ids[ $form_id ] );
		
		\delete_option( 'form_block_data_' . $form_id );
		\update_option( 'form_block_form_ids', $form_ids );
	}
	
	/**
	 * Get form data from blocks.
	 * 
	 * @param	array	$blocks Blocks from parsed_blocks()
	 * @param	array	$data Current form data
	 * @param	string	$form_id The form ID
	 * @param	string	$context Current context
	 * @return	array Form data
	 */
	public function get( array $blocks, array $data = [], string $form_id = '', string $context = '' ): array {
		foreach ( $blocks as $block ) {
			// don't process empty blocks
			if ( $block['blockName'] === null ) {
				continue;
			}
			
			$field_data = [];
			
			// reusable blocks need to be processed first
			if ( $block['blockName'] === 'core/block' && ! empty( $block['attrs']['ref'] ) ) {
				$ref = (int) $block['attrs']['ref'];
				$reusable_post = \get_post( $ref );
				
				// a synced pattern may contain itself
				if ( ! $reusable_post instanceof WP_Post || \in_array( $ref, $this->current_refs, true ) ) {
					continue;
				}
				
				$this->current_refs[] = $ref;
				$reusable_blocks = \parse_blocks( $reusable_post->post_content );
				$data = $this->get( $reusable_blocks, $data );
				
				\array_pop( $this->current_refs );
			}
			else if (
				\str_starts_with( $block['blockName'], 'form-block/' )
				|| \str_starts_with( $block['blockName'], 'form-block-pro/' )
			) {
				// ignore fields without a form block
				if ( empty( $form_id ) && $block['blockName'] !== 'form-block/form' ) {
					if ( ! empty( $block['innerBlocks'] ) ) {
						$data = \array_merge( $data, $this->get( $block['innerBlocks'], $data, $form_id ) );
					}
					
					continue;
				}
				
				if ( empty( $context ) ) {
					$context = self::get_block_context( $block );
				}
				
				switch ( $block['blockName'] ) {
					case 'form-block/fieldset':
						$field_data = $this->get_attributes( $block['innerHTML'], 'fieldset' );
						$field_data['block_type'] = 'fieldset';
						$field_data['fields'] = $this->get( $block['innerBlocks'], [], $form_id, $context );
						break;
					case 'form-block/form':
						if ( empty( $block['attrs']['formId'] ) ) {
							break;
						}
						
						$form_id = $block['attrs']['formId'];
						$data[ $form_id ] = [
							'block_type' => 'form',
							'fields' => [],
							'label' => $block['attrs']['label'] ?? '',
							'subject' => $block['attrs']['subject'] ?? '',
						];
						
						/**
						 * Filter form block data.
						 * 
						 * @param	array	$form_data The current block data that is being stored
						 * @param	array	$block The original block data
						 * @param	string	$form_id The form ID
						 */
						$data[ $form_id ] = \apply_filters( 'form_block_data_form', $data[ $form_id ], $block, $form_id );
						break;
					case 'form-block/input':
						$field_data = $this->get_attributes( $block['innerHTML'], 'input' );
						$field_data['block_type'] = 'input';
						
						if ( isset( $block['attrs']['isReplyTo'] ) ) {
							$field_data['is_reply_to'] = $block['attrs']['isReplyTo'];
						}
						break;
					case 'form-block/radio-group':
						$field_data = $this->get_attributes( $block['innerHTML'], 'fieldset' );
						$field_data['block_type'] = 'radio-group';
						$field_data['fields'] = $this->get( $block['innerBlocks'], [], $form_id, $context );
						$field_data['legend'] = $this->get_element_attributes(
							$block['innerHTML'],
							'span',
							[
								'class_name' => 'form-block__legend-content',
								'get_text_content' => true,
							]
						)[0] ?? [];
						
						// without a legend, the selected option would be missing in the output
						if ( empty( $field_data['legend']['textContent'] ) ) {
							$field_data['legend']['textContent'] = \__( 'Radio group', 'form-block' );
						}
						break;
					case 'form-block/select':
						$field_data = $this->get_attributes( $block['innerHTML'], 'select' );
						$field_data['block_type'] = 'select';
						break;
					case 'form-block/textarea':
						$field_data = $this->get_attributes( $block['innerHTML'], 'textarea' );
						$field_data['block_type'] = 'textarea';
						break;
				}
				
				if ( $block['blockName'] !== 'form-block/form' ) {
					$field_data = \array_merge( $block['attrs'], $field_data );
				}
				
				/**
				 * Filter the field data.
				 * 
				 * @param	array	$field_data The field data
				 * @param	array	$blocks Blocks from parsed_blocks()
				 * @param	array	$data Current form data
				 * @param	string	$form_id The form ID
				 */
				$field_data = (array) \apply_filters( 'form_block_get_form_data', $field_data, $block, $data, $form_id );
			}
			
			/**
			 * Filter the form data.
			 * 
			 * @since	1.5.2 Added parameters $field_data and $context
			 * 
			 * @param	mixed[]	$data Current form data
			 * @param	mixed[]	$block Current parsed block
			 * @param	string	$form_id The form ID
			 * @param	mixed[]	$field_data Field data
			 * @param	string	$context Block context
			 */
			$data = (array) \apply_filters( 'form_block_get_data', $data, $block, $form_id, $field_data, $context );
			
			if ( $context && self::is_current_context( $block, $context ) ) {
				$context = '';
			}
		}
		
		return \array_filter( $data );
	}
	
	/**
	 * Get all attributes from a HTML element.
	 * 
	 * @1.5.2	Added $context parameter
	 * 
	 * @param	string	$element The HTML element
	 * @param	string	$tag_name The tag name
	 * @param	string	$context Current context
	 * @return	array List of attributes
	 */
	public function get_attributes( string $element, string $tag_name, string $context = '' ): array {
		$attributes = $this->get_element_attributes( $element, $tag_name, [ 'context' => $context ] )[0] ?? [];
		
		if ( $tag_name === 'fieldset' ) {
			$attributes['legend'] = $this->get_element_attributes(
				$element,
				'legend',
				[
					'get_text_content' => true,
				]
			)[0] ?? [];
		}
		else {
			// get label data
			$label_attributes = $this->get_element_attributes(
				$element,
				'span',
				[
					'class_name' => 'form-block__label-content',
					'context' => $context,
					'get_text_content' => true,
				]
			);
			$attributes['label'] = $label_attributes[0]['textContent'] ?? '';
		}
		
		// get options
		if ( $tag_name === 'select' ) {
			$option_attributes = $this->get_element_attributes(
				$element,
				'option',
				[
					'context' => $context,
					'get_text_content' => true,
				]
			);
			
			$attributes['options'] = \array_map( static function( array $option ): array {
				$option['value'] = $option['textContent'];
				unset( $option['textContent'] );
				
				return $option;
			}, $option_attributes );
		}
		
		return $attributes;
	}
	
	/**
	 * Get all attributes of an element.
	 * 
	 * @param	string	$html The HTML
	 * @param	string	$tag_name The tag name
	 * @param	array{class_name?: string, context?: string, get_text_content?: bool}|array{}	$arguments Additional arguments
	 * @return	array<int, array<string, string>> Attributes of all matching elements
	 */
	private function get_element_attributes( string $html, string $tag_name, array $arguments = [] ): array {
		$arguments = \wp_parse_args( $arguments, [
			'class_name' => '',
			'context' => '',
			'get_text_content' => false,
		] );
		$attributes = [];
		// nesting depth of elements whose text content is collected, by index
		$open_elements = [];
		$processor = new WP_HTML_Tag_Processor( $html );
		$tag_name = \strtoupper( $tag_name );
		
		while ( $processor->next_token() ) {
			$token_type = $processor->get_token_type();
			
			if ( $token_type === '#text' ) {
				$text = $processor->get_modifiable_text();
				
				foreach ( \array_keys( $open_elements ) as $index ) {
					$attributes[ $index ]['textContent'] .= $text;
				}
				
				continue;
			}
			
			if ( $token_type !== '#tag' ) {
				continue;
			}
			
			$current_tag_name = $processor->get_tag();
			$is_closer = $processor->is_tag_closer();
			
			if ( $current_tag_name === 'BR' ) {
				foreach ( \array_keys( $open_elements ) as $index ) {
					$attributes[ $index ]['textContent'] .= \PHP_EOL;
				}
				
				continue;
			}
			
			// options are closed implicitly by the next option or the end of the select
			if (
				$tag_name === 'OPTION'
				&& ( ( $current_tag_name === 'OPTION' && ! $is_closer ) || ( $current_tag_name === 'SELECT' && $is_closer ) )
			) {
				$open_elements = [];
			}
			
			if ( $current_tag_name !== $tag_name ) {
				continue;
			}
			
			if ( $is_closer ) {
				foreach ( $open_elements as $index => $depth ) {
					if ( $depth > 1 ) {
						$open_elements[ $index ] = $depth - 1;
					}
					else {
						unset( $open_elements[ $index ] );
					}
				}
				
				continue;
			}
			
			foreach ( $open_elements as $index => $depth ) {
				$open_elements[ $index ] = $depth + 1;
			}
			
			$element_attributes = self::get_tag_attributes( $processor );
			$class = $element_attributes['class'] ?? '';
			
			if (
				( ! empty( $arguments['class_name'] ) && \strpos( $class, $arguments['class_name'] ) === false )
				|| ( ! empty( $arguments['context'] ) && \strpos( $class, $arguments['context'] ) === false )
			) {
				continue;
			}
			
			$attributes[] = $element_attributes;
			
			if ( $arguments['get_text_content'] ) {
				$index = \array_key_last( $attributes );
				$attributes[ $index ]['textContent'] = '';
				$open_elements[ $index ] = 1;
			}
		}
		
		if ( $arguments['get_text_content'] ) {
			foreach ( $attributes as $index => $element_attributes ) {
				$attributes[ $index ]['textContent'] = \trim( $element_attributes['textContent'] );
			}
		}
		
		return $attributes;
	}
	
	/**
	 * Get context by a block.
	 * 
	 * @param	mixed[]	$block Block data
	 * @return	string Block context
	 */
	public static function get_block_context( array $block ): string {
		return \str_replace( self::get_block_context_prefixes(), '', $block['blockName'] );
	}
	
	/**
	 * Get block context prefixes.
	 * 
	 * @return	string[] Block context prefixes
	 */
	private static function get_block_context_prefixes(): array {
		$context_prefixes = [
			'form-block/',
			'form-block-pro/',
		];
		
		/**
		 * Filter replacements to get block context.
		 * 
		 * @since	1.5.2
		 * 
		 * @param	string[]	$context_prefixes List of prefixes
		 */
		$context_prefixes = (array) \apply_filters( 'form_block_block_context_prefixes', $context_prefixes );
		
		return $context_prefixes;
	}
	
	/**
	 * Get a unique instance of the class.
	 * 
	 * @return	\epiphyt\Form_Block\block_data\Data The single instance of this class
	 */
	public static function get_instance(): self {
		if ( self::$instance === null ) {
			self::$instance = new self();
		}
		
		return self::$instance;
	}
	
	/**
	 * Get all attributes of the matched tag.
	 * 
	 * @param	\WP_HTML_Tag_Processor	$processor Processor matching a tag
	 * @return	array<string, string> Decoded attribute values by name
	 */
	private static function get_tag_attributes( WP_HTML_Tag_Processor $processor ): array {
		$attributes = [];
		
		foreach ( $processor->get_attribute_names_with_prefix( '' ) ?? [] as $name ) {
			$value = $processor->get_attribute( $name );
			
			// boolean attributes without value return true
			if ( \is_string( $value ) ) {
				$attributes[ $name ] = $value;
			}
			else {
				// keep the values libxml used for HTML 4 boolean attributes
				$attributes[ $name ] = \in_array( $name, self::NAMED_BOOLEAN_ATTRIBUTES, true ) ? $name : '';
			}
		}
		
		return $attributes;
	}
	
	/**
	 * Check, whether the current block is in the current context.
	 * 
	 * @param	mixed[]	$block Block data
	 * @param	string	$context Current context
	 * @return	bool Whether the current block is in the current context
	 */
	public static function is_current_context( array $block, string $context ): bool {
		$prefixes = self::get_block_context_prefixes();
		
		foreach ( $prefixes as $prefix ) {
			if ( $block['blockName'] === $prefix . $context ) {
				return true;
			}
		}
		
		return false;
	}
	
	/**
	 * Maybe delete old form data.
	 * 
	 * @param	int|string	$id Current object ID
	 * @param	array		$data Form data
	 * @param	string		$type The object type
	 */
	private function maybe_delete( int|string $id, array $data, string $type = 'post' ): void {
		$data_ids = \array_keys( $data );
		$form_ids = \get_option( 'form_block_form_ids', [] );
		$original_form_ids = $form_ids;
		$original_id = $id;
		$widgets = [];
		$widgets_unset = [];
		
		if ( $type !== 'post' ) {
			$id = $type . '-' . $id;
		}
		
		if ( $type === 'widget' ) {
			$widgets = \get_option( 'widget_block', [] );
			$widget_content = $widgets[ $original_id ]['content'] ?? '';
			
			if ( empty( $widget_content ) || ! Util::has_block_in_content( 'form-block/form', $widget_content ) ) {
				$widgets_unset[] = $id;
			}
		}
		
		$unused_form_ids = [];
		
		foreach ( $form_ids as $form_id => $ids ) {
			if ( ! \in_array( $id, $ids, true ) ) {
				continue;
			}
			
			if ( \in_array( $form_id, $data_ids, true ) && ! \in_array( $id, $widgets_unset, true ) ) {
				continue;
			}
			
			$form_ids[ $form_id ] = \array_values( \array_diff( $ids, [ $id ] ) );
			
			// completely delete only if it's not used anywhere else
			if ( empty( $form_ids[ $form_id ] ) ) {
				$unused_form_ids[] = $form_id;
			}
		}
		
		if ( $form_ids !== $original_form_ids ) {
			\update_option( 'form_block_form_ids', $form_ids );
		}
		
		foreach ( $unused_form_ids as $form_id ) {
			self::delete_unused( $form_id );
		}
	}
	
	/**
	 * Remove a post from all forms.
	 * 
	 * @since	1.9.1
	 * 
	 * @param	int		$post_id Post ID
	 */
	public function remove_post( int $post_id ): void {
		$this->maybe_delete( $post_id, [] );
	}
	
	/**
	 * Set form data.
	 * 
	 * @param	int			$post_id Current post ID
	 * @param	\WP_Post	$post Current post object
	 */
	public function set( int $post_id, WP_Post $post ): void {
		if ( \defined( 'DOING_AUTOSAVE' ) && \DOING_AUTOSAVE ) {
			return;
		}
		
		if ( $post->post_type === 'revision' ) {
			return;
		}
		
		if ( $post->post_status === 'trash' || ! Util::has_block( 'form-block/form', $post->ID ) ) {
			$this->remove_post( $post_id );
			
			return;
		}
		
		$data = $this->get( \parse_blocks( $post->post_content ) );
		
		$this->set_form_block_data( $data, $post_id );
		
		if ( $post->post_type !== 'wp_block' ) {
			$this->maybe_delete( $post_id, $data );
		}
	}
	
	/**
	 * Set block data depending on context.
	 * 
	 * @param	mixed[]			$data Current form data
	 * @param	mixed[]			$block Current parsed block
	 * @param	string			$form_id The form ID
	 * @param	mixed[]|array{}	$field_data Field data
	 * @param	string			$context Block context
	 * @return	mixed[] Updated blocks form data
	 */
	public function set_contextual_block_data( array $data, array $block, string $form_id, array $field_data, string $context ): array {
		$ignored_contexts = [ 'fieldset', 'radio-group' ];
		
		/**
		 * Filter ignored context.
		 * 
		 * @since	1.5.2
		 * 
		 * @param	string[]	$ignored_contexts Current contexts to ignore
		 * @param	mixed[]		$block Current parsed block
		 */
		$ignored_contexts = (array) \apply_filters( 'form_block_data_ignored_context', $ignored_contexts, $block );
		
		if ( empty( $field_data ) ) {
			if ( ! empty( $block['innerBlocks'] ) && ! \in_array( $context, $ignored_contexts, true ) ) {
				$data = \array_merge( $data, $this->get( $block['innerBlocks'], $data, $form_id ) );
			}
			
			return $data;
		}
		
		if ( ! empty( $field_data ) ) { // @phpstan-ignore empty.variable
			if ( \in_array( $context, $ignored_contexts, true ) && ! self::is_current_context( $block, $context ) ) {
				unset( $data[ $form_id ] );
				
				$data[] = $field_data;
			}
			else {
				$data[ $form_id ]['fields'][] = $field_data;
			}
		}
		
		if ( ! empty( $block['innerBlocks'] ) && ! \in_array( $context, $ignored_contexts, true ) ) {
			$data = \array_merge( $data, $this->get( $block['innerBlocks'], $data, $form_id ) );
		}
		
		return $data;
	}
	
	/**
	 * Set form data for widgets.
	 * 
	 * @param	mixed	$old_value The old option value
	 * @param	mixed	$new_value The new option value
	 */
	public function set_for_widget( mixed $old_value, mixed $new_value ): void { // phpcs:ignore SlevomatCodingStandard.TypeHints.ReturnTypeHint.MissingNativeTypeHint
		if ( ! \is_array( $new_value ) ) {
			return;
		}
		
		// remove the forms of deleted widgets
		foreach ( \array_keys( \is_array( $old_value ) ? \array_diff_key( $old_value, $new_value ) : [] ) as $widget_id ) {
			$this->maybe_delete( $widget_id, [], 'widget' );
		}
		
		foreach ( $new_value as $widget_id => $widget_data ) {
			if ( ! \is_array( $widget_data ) ) {
				continue;
			}
			
			if ( empty( $widget_data['content'] ) ) {
				$this->maybe_delete( $widget_id, [], 'widget' );
				
				continue;
			}
			
			$data = $this->get( \parse_blocks( $widget_data['content'] ) );
			
			$this->set_form_block_data( $data, $widget_id, 'widget' );
			$this->maybe_delete( $widget_id, $data, 'widget' );
		}
	}
	
	/**
	 * Set form block data.
	 * 
	 * @param	array	$data Array of form data
	 * @param	int		$id The object ID
	 * @param	string	$type The object type
	 */
	public function set_form_block_data( array $data, int $id, string $type = 'post' ): void {
		$form_ids = \get_option( 'form_block_form_ids', [] );
		$new_form_ids = $form_ids;
		
		if ( $type !== 'post' ) {
			$id = $type . '-' . $id;
		}
		
		foreach ( $data as $form_id => $form ) {
			// the ID is part of option names, URLs and HTML attributes
			if ( ! \preg_match( '/^[\w\-]+$/D', (string) $form_id ) ) {
				continue;
			}
			
			// form IDs are public, so don't allow to overwrite the form of someone else
			if ( ! self::can_edit_other_objects( $new_form_ids[ $form_id ] ?? [], $id ) ) {
				continue;
			}
			
			if ( empty( $new_form_ids[ $form_id ] ) ) {
				$new_form_ids[ $form_id ] = [ $id ];
			}
			else if ( ! \in_array( $id, $new_form_ids[ $form_id ], true ) ) {
				$new_form_ids[ $form_id ][] = $id;
			}
			
			// store form data
			\update_option( 'form_block_data_' . $form_id, $form );
		}
		
		if ( $form_ids !== $new_form_ids ) {
			\update_option( 'form_block_form_ids', $new_form_ids );
		}
	}
	
	/**
	 * Upgrade the stored form data to the current data version.
	 * 
	 * @since	1.9.0
	 */
	public static function upgrade_data(): void {
		if ( (int) \get_option( 'form_block_data_version', 1 ) >= self::DATA_VERSION ) {
			return;
		}
		
		// update first to not decode twice in parallel requests
		\update_option( 'form_block_data_version', self::DATA_VERSION );
		
		foreach ( Form_Data::get_form_ids() as $form_id ) {
			$form = \get_option( 'form_block_data_' . $form_id );
			
			if ( ! \is_array( $form ) || empty( $form['fields'] ) || ! \is_array( $form['fields'] ) ) {
				continue;
			}
			
			$form['fields'] = self::decode_legacy_fields( $form['fields'] );
			
			\update_option( 'form_block_data_' . $form_id, $form );
		}
	}
}
