<?php
namespace epiphyt\Form_Block;

use DOMDocument;
use epiphyt\Form_Block\api\Submission;
use epiphyt\Form_Block\block_data\Data as Block_Data_Data;
use epiphyt\Form_Block\blocks\Block_Registry;
use epiphyt\Form_Block\blocks\Form;
use epiphyt\Form_Block\blocks\Input;
use epiphyt\Form_Block\blocks\Select;
use epiphyt\Form_Block\blocks\Textarea;
use epiphyt\Form_Block\form_data\Data as Form_Data_Data;
use epiphyt\Form_Block\form_data\Field;
use epiphyt\Form_Block\form_data\File;
use epiphyt\Form_Block\modules\Custom_Date;
use epiphyt\Form_Block\modules\Disallowed_Keys;
use epiphyt\Form_Block\modules\Flood_Control;
use epiphyt\Form_Block\modules\Time_Honeypot;
use epiphyt\Form_Block\submissions\Submission_Handler;

/**
 * Form Block main class.
 * 
 * @author	Epiphyt
 * @license	GPL2
 * @package	epiphyt\Form_Block
 */
final class Form_Block {
	public const MAX_INT = 2147483647;
	
	/**
	 * @var		array Registered APIs
	 */
	public array $apis = [
		Submission::class,
	];
	
	/**
	 * @var		array List of block name attributes
	 */
	private array $block_name_attributes = [
		'_town',
	];
	
	/**
	 * @var		?\epiphyt\Form_Block\blocks\Block_Registry Block registry
	 */
	public ?Block_Registry $block_registry = null;
	
	/**
	 * @var		array Registered Modules
	 */
	public array $modules = [
		Custom_Date::class,
		Disallowed_Keys::class,
		Flood_Control::class,
		Time_Honeypot::class,
	];
	
	/**
	 * @var		\epiphyt\Form_Block\Form_Block
	 */
	public static ?self $instance = null;
	
	/**
	 * Initialize the class.
	 */
	public function init(): void {
		\add_action( 'admin_init', [ self::class, 'register_cron' ] );
		\add_filter( 'wp_kses_allowed_html', [ $this, 'set_allow_tags' ], 10, 2 );
		\register_activation_hook( \EPI_FORM_BLOCK_FILE, [ self::class, 'activate' ] );
		\register_deactivation_hook( \EPI_FORM_BLOCK_FILE, [ self::class, 'deactivate' ] );
		
		$this->block_registry = new Block_Registry();
		$this->block_registry->init();
		
		Admin::get_instance()->init();
		Block_Data_Data::get_instance()->init();
		// initialize before any block
		Theme_Styles::get_instance()->init();
		File::init();
		Form::get_instance()->init();
		Form_Data_Data::get_instance()->init();
		Input::get_instance()->init();
		Select::get_instance()->init();
		Submission_Handler::init();
		Textarea::get_instance()->init();
		
		foreach ( $this->apis as $key => $api ) {
			$this->apis[ $key ] = new $api(); // phpcs:ignore NeutronStandard.Functions.VariableFunctions.VariableFunction
			$this->apis[ $key ]->init();
		}
		
		foreach ( $this->modules as $key => $module ) {
			$this->modules[ $key ] = new $module(); // phpcs:ignore NeutronStandard.Functions.VariableFunctions.VariableFunction
			$this->modules[ $key ]->init();
		}
	}
	
	/**
	 * Tasks to do on plugin activation.
	 */
	public static function activate(): void {
		self::register_cron();
	}
	
	/**
	 * Add form block attributes.
	 * 
	 * @param	string	$block_content The block content
	 * @param	array	$block Block attributes
	 * @return	string Updated block content
	 */
	public function add_attributes( string $block_content, array $block ): string {
		$dom = new DOMDocument();
		$element_type = \str_replace( 'form-block/', '', $block['blockName'] );
		$label = '';
		$multiple_regex = '/<input([^>]+)\s+multiple\s*/';
		$name_regex = '/name="(?<attribute>[^"]*)"/';
		$type_regex = '/type="(?<attribute>[^"]*)"/';
		
		$dom->loadHTML(
			'<html><meta charset="UTF-8">' . $block_content . '</html>',
			\LIBXML_HTML_NOIMPLIED | \LIBXML_HTML_NODEFDTD
		);
		
		// get label content
		/** @var	\DOMElement $element */
		foreach ( $dom->getElementsByTagName( 'span' ) as $element ) {
			if ( ! \str_contains( $element->getAttribute( 'class' ), 'form-block__label-content' ) ) {
				continue;
			}
			
			$label = $element->textContent; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
		}
		
		// get multiple attribute
		\preg_match( $multiple_regex, $block_content, $multiple_matches );
		// get name attribute
		\preg_match( $name_regex, $block_content, $name_matches );
		
		// get type attribute only if not yet set
		if ( empty( $block['attrs']['type'] ) ) {
			\preg_match( $type_regex, $block_content, $type_matches );
			
			$block['attrs']['type'] = $type_matches['attribute'] ?? '';
		}
		
		$block['attrs']['label'] = $label;
		$block['attrs']['name'] = $name_matches['attribute'] ?? '';
		$name = $this->get_block_name_attribute( $block );
		$id = \wp_unique_prefixed_id( 'id-' . $name . '-' );
		$value_as_array = ! empty( $multiple_matches ) && ( empty( $block['attrs']['type'] ) || $block['attrs']['type'] !== 'email' );
		$attribute_replacement = 'name="' . \esc_attr( $name ) . ( $value_as_array ? '[]' : '' ) . '" id="' . \esc_attr( $id ) . '"';
		
		if ( \preg_match( $name_regex, $block_content ) ) {
			$block_content = \preg_replace( $name_regex, $attribute_replacement, $block_content );
		}
		else {
			$block_content = \str_replace( '<' . $element_type, '<' . $element_type . ' ' . $attribute_replacement, $block_content );
		}
		
		$block_content = \str_replace( '<label', '<label for="' . \esc_attr( $id ) . '"', $block_content );
		
		$dom->loadHTML(
			'<html><meta charset="UTF-8">' . $block_content . '</html>',
			\LIBXML_HTML_NOIMPLIED | \LIBXML_HTML_NODEFDTD
		);
		
		$element = $dom->getElementById( \esc_attr( $id ) );
		$element->setAttribute( 'class', \trim( $element->getAttribute( 'class' ) . ' form-block__source' ) );
		
		if (
			! $element->hasAttribute( 'required' )
			&& ! $element->hasAttribute( 'disabled' )
			&& ! $element->hasAttribute( 'readonly' )
			&& $element->getAttribute( 'type' ) !== 'checkbox'
			&& $element->getAttribute( 'type' ) !== 'radio'
		) {
			$element->setAttribute( 'class', \trim( $element->getAttribute( 'class' ) . ' optional' ) );
		}
		
		if ( $element->hasAttribute( 'autocomplete' ) && ! empty( $block['attrs']['autoCompleteSection'] ) ) {
			$element->setAttribute( 'autocomplete', \esc_attr( $block['attrs']['autoCompleteSection'] . ' ' . $element->getAttribute( 'autocomplete' ) ) );
		}
		
		if ( $element->hasAttribute( 'capture' ) && empty( $element->getAttribute( 'capture' ) ) ) {
			$element->removeAttribute( 'capture' );
		}
		
		// make sure staring and ending slashes are available
		if ( $element->hasAttribute( 'pattern' ) ) {
			$element->setAttribute( 'pattern', '/' . \trim( $element->getAttribute( 'pattern' ) ) . '/' );
		}
		
		if ( $element->hasAttribute( 'min' ) && empty( $element->getAttribute( 'min' ) ) ) {
			$element->removeAttribute( 'min' );
		}
		
		if ( $element->hasAttribute( 'max' ) && empty( $element->getAttribute( 'max' ) ) ) {
			$element->removeAttribute( 'max' );
		}
		
		if ( $element->hasAttribute( 'minlength' ) && empty( $element->getAttribute( 'minlength' ) ) ) {
			$element->removeAttribute( 'minlength' );
		}
		
		if ( $element->hasAttribute( 'maxlength' ) && empty( $element->getAttribute( 'maxlength' ) ) ) {
			$element->removeAttribute( 'maxlength' );
		}
		
		if ( $element->hasAttribute( 'min' ) || $element->hasAttribute( 'max' ) ) {
			$value = '';
			
			if ( $element->hasAttribute( 'min' ) && ! empty( $element->getAttribute( 'min' ) ) ) {
				$value .= $element->getAttribute( 'min' );
			}
			
			if ( $element->hasAttribute( 'max' ) && ! empty( $element->getAttribute( 'max' ) ) ) {
				$value .= ',' . $element->getAttribute( 'max' );
			}
			
			if ( $value ) {
				$element->setAttribute( 'data-validate-minmax', $value );
			}
		}
		
		if ( $element->hasAttribute( 'minlength' ) || $element->hasAttribute( 'maxlength' ) ) {
			$value = '';
			
			if ( $element->hasAttribute( 'minlength' ) && ! empty( $element->getAttribute( 'minlength' ) ) ) {
				$value .= $element->getAttribute( 'minlength' );
			}
			
			if ( $element->hasAttribute( 'maxlength' ) && ! empty( $element->getAttribute( 'maxlength' ) ) ) {
				$value .= ',' . $element->getAttribute( 'maxlength' );
			}
			
			if ( $value ) {
				$element->setAttribute( 'data-validate-length-range', $value );
			}
		}
		
		if ( $element->getAttribute( 'type' ) === 'hidden' ) {
			foreach ( $dom->getElementsByTagName( 'label' ) as $label ) {
				$label->remove();
			}
		}
		
		return \str_replace( [ '<html><meta charset="UTF-8">', '</html>' ], '', $dom->saveHTML( $dom->documentElement ) ); // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
	}
	
	/**
	 * Tasks to do on plugin deactivation.
	 */
	public static function deactivate(): void {
		self::unregister_cron();
	}
	
	/**
	 * Get a valid name attribute of a form element.
	 * 
	 * @since	1.9.0 Deprecated second parameter
	 * 
	 * @param	array	$block Block attributes
	 * @param	string	$uniqueness Deprecated parameter
	 * @return	string A valid name attribute
	 */
	public function get_block_name_attribute( array $block, string $uniqueness = '' ): string {
		if ( $uniqueness !== '' ) {
			\_deprecated_argument( __METHOD__, '1.9.0' );
		}
		
		// if we only have field data, there is no 'attrs' key
		if ( ! isset( $block['attrs'] ) ) {
			$block = [
				'attrs' => $block,
			];
		}
		
		if ( ! empty( $block['attrs']['name'] ) ) {
			$name = $block['attrs']['name'];
		}
		else if ( ! empty( $block['attrs']['label'] ) ) {
			$name = Field::get_name_by_label( $block['attrs']['label'] );
		}
		else {
			$name = 'unknown';
		}
		
		if ( $uniqueness !== '' ) {
			return $this->get_legacy_unique_block_name_attribute( $name, $uniqueness );
		}
		
		return $name;
	}
	
	/**
	 * Get the current request URL.
	 * 
	 * @return	string The current request URL
	 */
	public function get_current_request_url(): string {
		$request_uri = \sanitize_text_field( \wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) );
		$current_path = $request_uri ?: '/';
		$home_path = \home_url( '', 'relative' );
		$home_path_position = \strpos( $current_path, $home_path );
		
		if ( $home_path_position !== false ) {
			$current_path = \substr_replace( $current_path, '', $home_path_position, \strlen( $home_path ) );
		}
		
		return \home_url( $current_path );
	}
	
	/**
	 * Get global HTML attributes, which are allowed on every element,
	 * mimicking the private _wp_add_global_attributes().
	 * 
	 * @since	1.9.0
	 * 
	 * @return	array<string, bool> Global HTML attributes
	 */
	private static function get_global_attributes(): array {
		return [
			'aria-controls' => true,
			'aria-current' => true,
			'aria-describedby' => true,
			'aria-details' => true,
			'aria-expanded' => true,
			'aria-hidden' => true,
			'aria-invalid' => true,
			'aria-label' => true,
			'aria-labelledby' => true,
			'aria-live' => true,
			'aria-required' => true,
			'class' => true,
			'data-*' => true,
			'dir' => true,
			'hidden' => true,
			'id' => true,
			'lang' => true,
			'role' => true,
			'style' => true,
			'title' => true,
			'xml:lang' => true,
		];
	}
	
	/**
	 * Get a unique instance of the class.
	 * 
	 * @return	\epiphyt\Form_Block\Form_Block The single instance of this class
	 */
	public static function get_instance(): self {
		if ( self::$instance === null ) {
			self::$instance = new self();
		}
		
		return self::$instance;
	}
	
	/**
	 * Get the maximum upload size.
	 * 
	 * @since	1.0.3
	 * 
	 * @return	int The maximum upload size
	 */
	public function get_maximum_upload_size(): int {
		$maximum_upload_size = (float) \get_option( 'form_block_maximum_upload_size', self::MAX_INT );
		
		if ( $maximum_upload_size && $maximum_upload_size !== (float) self::MAX_INT ) {
			$maximum_upload_size = \floor( (float) $maximum_upload_size * 1024 * 1024 );
		}
		else {
			$maximum_upload_size = self::MAX_INT;
		}
		
		return \min( \wp_max_upload_size(), $maximum_upload_size );
	}
	
	/**
	 * Get a unique name attribute.
	 * 
	 * @deprecated	1.9.0 Use wp_unique_prefixed_id() instead
	 * 
	 * @param	string	$block_name The block name
	 * @param	string	$uniqueness 'unique' or 'non-unique'
	 * @return	string A unique name attribute
	 */
	public function get_unique_block_name_attribute( string $block_name, string $uniqueness = 'unique' ): string {
		\_doing_it_wrong(
			__METHOD__,
			\sprintf(
				/* translators: alternative method */
				\esc_html__( 'Use %s instead', 'form-block' ),
				'wp_unique_prefixed_id()'
			),
			'1.9.0'
		);
		
		return $this->get_legacy_unique_block_name_attribute( $block_name, $uniqueness );
	}
	
	/**
	 * Get a unique name attribute via the deprecated name registry.
	 * Similar to wp_unique_post(), which has been the inspiration for this.
	 * 
	 * @since	1.9.0
	 * 
	 * @param	string	$block_name The block name
	 * @param	string	$uniqueness 'unique' or 'non-unique'
	 * @return	string A unique name attribute
	 */
	private function get_legacy_unique_block_name_attribute( string $block_name, string $uniqueness ): string {
		$block_name_check = \in_array( $block_name, $this->block_name_attributes, true );
		
		if ( $uniqueness === 'non-unique' ) {
			$block_name_check = false;
		}
		
		if ( ! $block_name_check ) {
			$this->block_name_attributes[] = $block_name;
			
			return $block_name;
		}
		
		$suffix = 2;
		
		do {
			$new_block_name = $block_name . '-' . $suffix;
			$block_name_check = \in_array( $new_block_name, $this->block_name_attributes, true );
			++$suffix;
		} while ( $block_name_check );
		
		$this->block_name_attributes[] = $new_block_name;
		
		return $new_block_name;
	}
	
	/**
	 * Get the directory and URL.
	 * 
	 * @param	string	$sub_dir Optional sub-directory
	 * @return	string[] Thumbnail directory and URL
	 */
	public static function get_upload_directory( string $sub_dir = '' ): array {
		$upload_dir = \wp_get_upload_dir();
		
		if ( ! $upload_dir || $upload_dir['error'] !== false ) {
			return [
				'base_dir' => '',
				'base_url' => '',
			];
		}
		
		$base_path = $upload_dir['basedir'] . '/form-block';
		$path = $base_path . ( ! empty( $sub_dir ) ? '/' . \ltrim( $sub_dir ) : '' );
		$url = $upload_dir['baseurl'] . '/form-block' . ( ! empty( $sub_dir ) ? '/' . \ltrim( $sub_dir ) : '' );
		
		if ( ! \file_exists( $path ) ) {
			\wp_mkdir_p( $path );
		}
		
		self::add_directory_index( $base_path );
		self::add_directory_index( $path );
		
		return [
			'base_dir' => $path,
			'base_url' => $url,
		];
	}
	
	/**
	 * Add a silent index.php to a directory to prevent direct listing.
	 * 
	 * @param	string	$directory Directory path
	 */
	private static function add_directory_index( string $directory ): void {
		$index_file = \trailingslashit( $directory ) . 'index.php';
		
		if ( \file_exists( $index_file ) ) {
			return;
		}
		
		\file_put_contents( $index_file, '<?php' . \PHP_EOL . '// Silence is golden.' . \PHP_EOL ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}
	
	/**
	 * Register cron job.
	 */
	public static function register_cron(): void {
		if ( ! \wp_next_scheduled( 'form_block_cleanup' ) ) {
			$date = new \DateTime( 'tomorrow 00:00:00', \wp_timezone() );
			$offset = $date->format( 'Z' );
			
			$date->add( \DateInterval::createFromDateString( $offset . ' seconds' ) );
			\wp_schedule_event( $date->getTimestamp(), 'daily', 'form_block_cleanup' );
		}
	}
	
	/**
	 * Reset the block name attributes.
	 * 
	 * @deprecated	1.9.0 Unique IDs are generated via wp_unique_prefixed_id()
	 */
	public function reset_block_name_attributes(): void {
		\_doing_it_wrong(
			__METHOD__,
			\esc_html__( 'This method is outdated and will be removed in the future.', 'form-block' ),
			'1.9.0'
		);
		
		$this->block_name_attributes = [
			'_town',
		];
	}
	
	/**
	 * Add some used HTML elements to the allowed tags.
	 * 
	 * @param	array[]|string	$tags The allowed HTML tags
	 * @param	string			$context The context
	 * @return	array[]|string The updated allowed tags
	 */
	public function set_allow_tags( array|string $tags, string $context ) { // phpcs:ignore SlevomatCodingStandard.TypeHints.ReturnTypeHint.MissingNativeTypeHint
		if ( $context !== 'post' ) {
			return $tags;
		}
		
		$global_attributes = self::get_global_attributes();
		$tags['form'] = \array_merge( $global_attributes, [
			'accept' => true,
			'accept-charset' => true,
			'action' => true,
			'enctype' => true,
			'method' => true,
			'name' => true,
			'target' => true,
		] );
		$tags['input'] = \array_merge( $global_attributes, [
			'autocomplete' => true,
			'disabled' => true,
			'max' => true,
			'maxlength' => true,
			'min' => true,
			'minlength' => true,
			'multiple' => true,
			'name' => true,
			'pattern' => true,
			'placeholder' => true,
			'readonly' => true,
			'required' => true,
			'size' => true,
			'spellcheck' => true,
			'step' => true,
			'type' => true,
			'value' => true,
		] );
		$tags['label'] = \array_merge( $global_attributes, [
			'for' => true,
		] );
		$tags['option'] = \array_merge( $global_attributes, [
			'disabled' => true,
			'label' => true,
			'name' => true,
			'selected' => true,
			'value' => true,
		] );
		$tags['select'] = \array_merge( $global_attributes, [
			'autocomplete' => true,
			'disabled' => true,
			'multiple' => true,
			'name' => true,
			'readonly' => true,
			'required' => true,
			'size' => true,
		] );
		$tags['span'] = $global_attributes;
		$tags['textarea'] = \array_merge( $global_attributes, [
			'autocomplete' => true,
			'cols' => true,
			'disabled' => true,
			'label' => true,
			'maxlength' => true,
			'minlength' => true,
			'name' => true,
			'placeholder' => true,
			'readonly' => true,
			'required' => true,
			'rows' => true,
			'spellcheck' => true,
			'type' => true,
			'value' => true,
			'wrap' => true,
		] );
		
		return $tags;
	}
	
	/**
	 * Unregister cron job.
	 */
	public static function unregister_cron(): void {
		if ( \wp_next_scheduled( 'form_block_cleanup' ) ) {
			\wp_clear_scheduled_hook( 'form_block_cleanup' );
		}
	}
}
