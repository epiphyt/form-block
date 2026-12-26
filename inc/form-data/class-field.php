<?php
namespace epiphyt\Form_Block\form_data;

use epiphyt\Form_Block\Form_Block;
use epiphyt\Form_Block\util\Array_Operations;

/**
 * Form field data class.
 * 
 * @since	1.5.0
 * 
 * @author	Epiphyt
 * @license	GPL2
 * @package	epiphyt\Form_Block
 */
final class Field {
	/**
	 * @var		\epiphyt\Form_Block\form_data\Field
	 */
	public static ?self $instance = null;
	
	/**
	 * Get the field data of a list of fields by its name.
	 * 
	 * @param	string	$name The name to search for
	 * @param	array	$fields The fields to search in
	 * @param	string	$mode Mode which matching fields to get, either 'single' or 'all'
	 * @return	array The field data
	 */
	public static function get_by_name( string $name, array $fields, string $mode = 'single' ): array {
		$fields_list = [];
		
		foreach ( $fields as $field ) {
			if ( ! \is_array( $field ) ) {
				continue;
			}
			
			if ( $name !== Form_Block::get_instance()->get_block_name_attribute( $field ) ) {
				continue;
			}
			
			if ( $mode === 'single' ) {
				return $field;
			}
			else if ( $mode === 'all' ) {
				$fields_list[] = $field;
			}
		}
		
		return $fields_list;
	}
	
	/**
	 * Get a unique instance of the class.
	 * 
	 * @return	\epiphyt\Form_Block\form_data\Field The single instance of this class
	 */
	public static function get_instance(): self {
		if ( self::$instance === null ) {
			self::$instance = new self();
		}
		
		return self::$instance;
	}
	
	/**
	 * Get a valid name by its label.
	 * 
	 * @since	1.7.2 Deprecated second parameter
	 * 
	 * @param	string	$label The original label
	 * @param	bool	$deprecated Deprecated parameter
	 * @return	string The valid name
	 */
	public static function get_name_by_label( string $label, bool $deprecated = true ): string {
		if ( $deprecated !== true ) {
			\_deprecated_argument( __FUNCTION__, '1.7.2' );
		}
		
		/**
		 * Filter the label before generating a name out of it.
		 * 
		 * @since	1.7.2 Deprecated second parameter
		 * 
		 * @param	string	$label The original label
		 * @param	bool	$deprecated Deprecated attribute
		 */
		$label = \apply_filters( 'form_block_pre_get_name_by_label', $label, $deprecated );
		
		$name = self::strip_special_characters( $label );
		
		/**
		 * Filter the generated name from a label.
		 * 
		 * @since	1.7.2 Deprecated second parameter
		 * 
		 * @param	string	$name The generated name
		 * @param	string	$label The original label
		 * @param	bool	$deprecated Deprecated attribute
		 */
		$name = \apply_filters( 'form_block_get_name_by_label', $name, $label, $deprecated );
		
		return $name;
	}
	
	/**
	 * Recursively format a field output.
	 * 
	 * @param	mixed	$value Value to format
	 * @param	string	$label Label for the field
	 * @param	array	$field Field data
	 * @param	int		$level Current indentation level
	 * @param	string	$format_type 'plain' text or 'html'
	 * @return	string Formatted output
	 */
	private static function format_output( mixed $value, string $label, array $field, int $level = 0, string $format_type = 'plain' ): string {
		$escape = static fn( string $text ): string => $format_type === 'plain' ? $text : \esc_html( $text );
		$output = '';
		$prefix = \str_repeat( ' ', ( $level > 0 ? $level - 1 : $level ) * 2 ) . ( $level > 0 ? '- ' : '' );
		
		if ( \is_array( $value ) ) {
			$increment_keys = \array_key_first( $value ) === 0;
			
			if ( $format_type === 'html' && $level === 0 ) {
				$output .= '<dt>' . $prefix . \esc_html( $label ) . ':</dt>' . \PHP_EOL;
			}
			else if ( $format_type === 'escape' ) {
				$output .= $prefix . \esc_html( $label ) . \PHP_EOL;
			}
			else {
				$output .= $prefix . $escape( $label ) . ':' . \PHP_EOL;
			}
			
			foreach ( $value as $key => $sub_value ) {
				if ( $level > 1 && \is_numeric( $key ) && ! \is_array( $sub_value ) ) {
					$key = '';
				}
				else if ( $increment_keys ) {
					$key += 1;
				}
				
				$value_output = self::format_output( $sub_value, $key, $field, $level + 1, $format_type );
				
				if ( $format_type === 'html' && $level === 0 ) {
					$output .= '<dd>' . \esc_html( \trim( $value_output ) ) . '</dd>' . \PHP_EOL;
				}
				else if ( $format_type === 'escape' ) {
					$output .= \esc_html( $value_output );
				}
				else {
					$output .= $value_output;
				}
			}
		}
		else if ( ! empty( $label ) ) {
			// multiline support
			if ( \str_contains( $value, \PHP_EOL ) ) {
				// indent value as well
				if ( $level > 0 ) {
					$lines = \explode( \PHP_EOL, $value );
					$lines = \array_map( static function( string $line ) use ( $level ) {
						return \str_repeat( ' ', $level * 2 ) . $line;
					}, $lines );
					$value = \implode( \PHP_EOL, $lines );
				}
				
				if ( $format_type === 'html' ) {
					$output .= '<dt>' . $prefix . \esc_html( $label ) . ':</dt>' . \PHP_EOL . '<dd>' . \esc_html( $value ) . '</dd>' . \PHP_EOL;
				}
				else if ( $format_type === 'escape' ) {
					$output .= $prefix . \esc_html( $label ) . ':' . \PHP_EOL . '<dd>' . \esc_html( $value ) . '</dd>' . \PHP_EOL;
				}
				else {
					$output .= "{$prefix}{$label}:" . \PHP_EOL . $value . \PHP_EOL;
				}
			}
			else if ( $format_type === 'html' && $level === 0 ) {
				$field_output = '<dt>' . $prefix . \esc_html( $label ) . ':</dt>' . \PHP_EOL;
				
				if ( $field['block_type'] !== 'repeater' ) {
					$matched_value = self::match_value_with_field_type( $value, $field, $label );
					
					if ( $matched_value !== $value ) {
						$output_parts = \explode( ':', $matched_value );
						$output_label = $output_parts[0];
						unset( $output_parts[0] );
						$output_value = \trim( \implode( ':', $output_parts ) );
						$field_output = '<dt>' . $prefix . \esc_html( $output_label ) . ':</dt>' . \PHP_EOL;
						$field_output .= '<dd>' . \esc_html( $output_value ) . '</dd>' . \PHP_EOL;
					}
					else {
						$field_output .= '<dd>' . \esc_html( $value ) . '</dd>' . \PHP_EOL;
					}
					
					$output .= $field_output;
				}
				else {
					$output .= '<dt>' . $prefix . \esc_html( $label ) . ':</dt>' . \PHP_EOL;
				}
			}
			else if ( $field['block_type'] !== 'repeater' ) {
				$output .= $prefix;
				$value_output = self::match_value_with_field_type( $value, $field, $label );
				
				if ( $value_output !== $value ) {
					if ( $format_type === 'html' || $format_type === 'escape' ) {
						return $output . \esc_html( $value_output ) . \PHP_EOL;
					}
					
					return $output . $value_output . \PHP_EOL;
				}
				else if ( $level === 0 ) {
					if ( $format_type === 'html' || $format_type === 'escape' ) {
						$output .= \esc_html( $label ) . ': ';
					}
					else {
						$output .= $label . ': ';
					}
				}
				
				$output .= $escape( $value ) . \PHP_EOL;
			}
			else {
				$output .= $escape( $value ) . \PHP_EOL;
			}
		}
		else if ( empty( $value ) ) {
			return $output;
		}
		else if ( $format_type === 'html' ) {
			$output .= '<dt></dt><dd>' . $prefix . \esc_html( $value ) . '</dd>' . \PHP_EOL;
		}
		else {
			$output .= $prefix . $escape( $value ) . \PHP_EOL;
		}
		
		return $output;
	}
	
	/**
	 * Merge values from a list while keeping associative items.
	 * 
	 * @param	array	$values List of values
	 * @return	array|string Merged values without numeric keys
	 */
	private static function get_list_values( array $values ) { // phpcs:ignore SlevomatCodingStandard.TypeHints.ReturnTypeHint.MissingNativeTypeHint
		$new_value = [];
		$string_value = '';
		
		foreach ( $values as $key => $value ) {
			if ( \is_numeric( $key ) && ! \is_array( $value ) ) {
				$string_value .= $value . ', ';
			}
			else {
				$new_value[ $key ] = $value;
			}
		}
		
		$string_value = \trim( $string_value, ', ' );
		
		if ( ! empty( $new_value ) && ! empty( $string_value ) ) {
			$values = \array_merge( [ $string_value ], $new_value );
		}
		else if ( empty( $new_value ) && ! empty( $string_value ) ) {
			$values = $string_value;
		}
		else {
			$values = $new_value;
		}
		
		return $values;
	}
	
	/**
	 * Get the matching value of an array in a given flat structure.
	 * 
	 * @param	array|string	$value Value to get the matching one from
	 * @param	string[]		$structure Target structure in a flat version
	 * @return	array|string Matching value
	 */
	private static function get_matching_value( array|string $value, array $structure ) { // phpcs:ignore SlevomatCodingStandard.TypeHints.ReturnTypeHint.MissingNativeTypeHint
		if ( empty( $structure ) ) {
			return $value;
		}
		
		$key = \array_shift( $structure );
		
		if ( $key === '[]' ) {
			$filtered = [];
			
			if ( ! \is_array( $value ) ) {
				return $filtered;
			}
			
			foreach ( $value as $k => $v ) {
				$nested = self::get_matching_value( $v, $structure );
				
				if ( ! empty( $nested ) ) {
					$filtered[ $k ] = $nested;
				}
			}
			
			return $filtered;
		}
		else if ( isset( $value[ $key ] ) ) {
			return [ $key => self::get_matching_value( $value[ $key ], $structure ) ];
		}
		
		return [];
	}
	
	/**
	 * Get matching field values from POST data.
	 * 
	 * @param	array<string, mixed>	$post_fields POST fields
	 * @param	mixed[]					$field Field data
	 * @return	mixed The value if the field exists, or false otherwise
	 */
	private static function get_matching_post_field_values( array $post_fields, array $field ) { // phpcs:ignore SlevomatCodingStandard.TypeHints.ReturnTypeHint.MissingNativeTypeHint
		$current = $post_fields;
		$keys = self::parse_field_name( $field['name'] );
		$structure = [];
		
		if ( empty( $keys ) ) {
			return false;
		}
		
		foreach ( $keys as $index => $key ) {
			// the structure of the field differs from the submitted one
			if ( ! \is_array( $current ) ) {
				return false;
			}
			
			if ( $key === '[]' ) {
				if (
					isset( $field['value'] )
					&& $field['value'] !== Array_Operations::get_most_nested_value( $current )
				) {
					return false;
				}
				
				if ( ! self::has_matching_value( $current, \array_slice( $keys, $index ) ) ) {
					return false;
				}
				
				$structure[] = $key;
				
				return self::get_matching_value( $post_fields, $structure );
			}
			else if ( \is_numeric( $key ) && isset( $current[ $key ] ) ) {
				$subsequent_keys = \array_slice( $keys, $index );
				
				if ( ! self::has_matching_value( $current, $subsequent_keys ) ) {
					return false;
				}
				
				return self::get_matching_value( $current, $subsequent_keys );
			}
			else if ( isset( $current[ $index - 1 ] ) ) {
				$subsequent_keys = \array_slice( $keys, $index );
				
				if (
					! empty( $subsequent_keys )
					&& (
						! \is_array( $current[ $index - 1 ] )
						|| ! self::has_matching_value( $current[ $index - 1 ], $subsequent_keys )
					)
				) {
					return false;
				}
				
				return self::get_matching_value( $current[ $index - 1 ], $subsequent_keys );
			}
			else if ( ! \array_key_exists( $key, $current ) ) {
				return false;
			}
			else {
				$structure[] = $key;
				$current = $current[ $key ];
			}
		}
		
		if ( isset( $field['value'] ) && $field['value'] !== $current ) {
			return false;
		}
		
		return $current;
	}
	
	/**
	 * Check each POST field and output its label and value.
	 * 
	 * @param	array<int, mixed[]>		$fields Fields data
	 * @param	array<string, mixed>	$post_fields POST fields
	 * @param	int						$level Current indentation level
	 * @param	string					$format_type 'plain' text or 'html'
	 * @return	string Aggregated output for all matched fields
	 */
	public function get_output( array $fields, array $post_fields, int $level = 0, string $format_type = 'plain' ): string {
		$output = '';
		
		foreach ( $fields as $field ) {
			$current_output = '';
			
			if ( empty( $field['name'] ) && isset( $field['label'] ) ) {
				$field['name'] = self::get_name_by_label( $field['label'] );
			}
			
			if ( ! empty( $field['name'] ) ) {
				/**
				 * Filter whether to omit the field from output.
				 * 
				 * @since	1.0.3
				 * @since	1.5.0	Replaced 4th parameter from form data to fields data
				 * 
				 * @param	bool	$omit_field Whether to omit the field from output
				 * @param	string	$name Field name
				 * @param	mixed	$value Field value
				 * @param	array	$fields Fields data
				 */
				$omit_field = \apply_filters( 'form_block_output_field_omit', false, $field['name'], $field['value'] ?? null, $fields );
				
				if ( $omit_field ) {
					continue;
				}
				
				if ( \preg_match( '/\[([^\]]*)\]/', $field['name'], $matches ) || $level > 0 ) {
					$values = self::get_matching_post_field_values( $post_fields, $field );
					
					if ( \is_array( $values ) ) {
						/**
						 * Filter the field value in the output.
						 * 
						 * @since	1.0.3
						 * @since	1.5.0	Replaced 3th parameter from form data to fields data
						 * @since	1.5.0	Added 4th parameter $level
						 * 
						 * @param	mixed	$values Field values
						 * @param	string	$name Field name
						 * @param	array	$fields Fields data
						 * @param	int		$level Current indentation level
						 */
						$values = \apply_filters( 'form_block_output_field_value', $values, $field['name'], $fields, $level );
						
						if ( ! empty( $matches[0] ) && $matches[0] === '[]' && \is_array( $values ) ) {
							$values = self::get_list_values( $values );
						}
						
						$current_output .= self::format_output( $values, $field['label'], $field, $level, $format_type );
					}
					else if ( \is_string( $values ) ) {
						$current_output .= self::format_output( $values, $field['label'], $field, $level, $format_type );
					}
					else if ( $values !== false ) {
						\wp_send_json_error( [
							'message' => \sprintf(
								/* translators: the field name */
								\esc_html__( 'Wrong item format in field %s.', 'form-block' ),
								\esc_html( self::get_title_by_name( $field['name'], $fields ) )
							),
						] );
					}
				}
				else {
					$value = self::get_matching_post_field_values( $post_fields, $field );
					
					if (
						(
							(
								( \is_string( $value ) && \strlen( $value ) === 0 )
								|| ( ! \is_string( $value ) && empty( $value ) )
							)
							&& empty( $field['fields'] )
						) || (
							\is_array( $value )
							&& isset( $field['type'] )
							&& $field['type'] !== 'date-custom'
							&& $field['type'] !== 'datetime-local-custom'
							&& $field['type'] !== 'month-custom'
							&& $field['type'] !== 'time-custom'
							&& $field['type'] !== 'week-custom'
						)
					) {
						continue;
					}
					
					/**
					 * This filter is documented in inc/form-data/class-field.php
					 */
					$value = \apply_filters( 'form_block_output_field_value', $value, $field['name'], $fields, $level );
					
					$current_output .= self::format_output( $value, $field['label'], $field, $level, $format_type );
				}
				
				if ( ! empty( $field['fields'] ) ) {
					$subfields_output = $this->get_output( $field['fields'], $post_fields, $level + 1, $format_type );
					
					if ( \trim( $subfields_output ) ) {
						if ( $format_type === 'html' ) {
							$current_output .= '<dd>';
						}
						
						$current_output .= $subfields_output;
						
						if ( $format_type === 'html' ) {
							$current_output .= '</dd>' . \PHP_EOL;
						}
					}
				}
				
				/**
				 * Filter the field output.
				 * 
				 * @since	1.1.0
				 * @since	1.5.0	Replaced 4th parameter from form data to fields data
				 * @since	1.5.0	Added parameter $level
				 * @since	1.6.0	Added parameter $format_type
				 * 
				 * @param	string	$current_output Field output
				 * @param	string	$name Field name
				 * @param	mixed	$value Field value
				 * @param	array	$fields Fields data
				 * @param	int		$level Current output level
				 * @param	string	$format_type 'plain' text or 'html'
				 */
				$current_output = (string) \apply_filters( 'form_block_output_field_output', $current_output, $field['name'], $field['value'] ?? null, $fields, $level, $format_type );
			}
			else if ( ! empty( $field['legend']['textContent'] ) ) {
				/**
				 * Filter the fieldset legend text.
				 * 
				 * @since	1.5.0
				 * 
				 * @param	string		$legend Current legend text
				 * @param	mixed[]		$field Form field data
				 * @param	string[]	$post_fields POST fields
				 */
				$legend = (string) \apply_filters( 'form_block_output_fieldset_legend', $field['legend']['textContent'], $field, $post_fields );
				
				/**
				 * This filter is documented in inc/form-data/class-field.php
				 */
				$omit_field = \apply_filters( 'form_block_output_field_omit', false, $legend, null, $fields );
				
				if ( $omit_field ) {
					continue;
				}
				
				$subfields_output = $this->get_output( $field['fields'], $post_fields, $level + 1, $format_type === 'plain' ? 'plain' : 'escape' );
				
				if ( \trim( $subfields_output ) ) {
					if ( $format_type === 'html' ) {
						$current_output .= '<dt>' . \esc_html( $legend ) . ':</dt>' . \PHP_EOL;
						$current_output .= '<dd>';
					}
					else {
						$current_output .= ( $format_type === 'plain' ? $legend : \esc_html( $legend ) ) . ':' . \PHP_EOL;
					}
					
					$current_output .= $subfields_output;
					
					if ( $format_type === 'html' ) {
						$current_output .= '</dd>' . \PHP_EOL;
					}
				}
				
				/**
				 * This filter is documented in inc/form-data/class-field.php
				 */
				$current_output = \apply_filters( 'form_block_output_field_output', $current_output, $legend, null, $fields, $level, $format_type );
			}
			
			$output .= $current_output;
		}
		
		return $output;
	}
	
	/**
	 * Set static output value for checkboxes and radio buttons.
	 * 
	 * @deprecated	1.6.0
	 * 
	 * @param	string	$output The field output
	 * @param	string	$name The field name
	 * @param	mixed	$value The field value
	 * @param	array	$fields Field data
	 * @param	int		$level Current indentation level
	 * @param	string	$format_type 'plain' text or 'html'
	 * @return	string The updated field output
	 */
	public static function get_static_value_output( string $output, string $name, mixed $value, array $fields, int $level, string $format_type ): string {
		\_doing_it_wrong(
			__METHOD__,
			\esc_html__( 'This method is outdated and will be removed in the future.', 'form-block' ),
			'1.6.0'
		);
		
		$clear_output = false;
		$fields_data = self::get_by_name( $name, $fields, 'all' );
		
		foreach ( $fields_data as $field_data ) {
			if (
				empty( $field_data['type'] )
				|| (
					$field_data['type'] !== 'checkbox'
					&& $field_data['type'] !== 'radio'
				)
				|| ! $output
			) {
				continue;
			}
			
			$label = self::get_title_by_field( $field_data, $fields );
			$field_keys = self::parse_field_name( $name );
			
			if ( $field_data['type'] === 'checkbox' ) {
				if ( $format_type === 'html' ) {
					$output = \wp_strip_all_tags( $output );
				}
				
				if ( $format_type === 'html' ) {
					$return_value = '<dt>' . \__( 'Checked:', 'form-block' ) . '</dt>';
					$return_value .= '<dd>' . \esc_html( $label ) . '</dd>';
				}
				else {
					/* translators: form field title */
					$return_value = \sprintf( \__( 'Checked: %s', 'form-block' ), $label );
				}
			}
			else {
				if ( $format_type === 'html' ) {
					$output = \wp_strip_all_tags( $output );
				}
				
				list( $output_label, $output_value ) = \array_map( 'trim', \explode( ':', $output ) );
				$clear_output = true;
				$output_label = \trim( \mb_substr( $output_label, 0, \mb_strpos( $output_label, ':' ) ?: \mb_strlen( $output_label ) ) );
				$output_label = \preg_replace( '/^- /', '', $output_label );
				
				if ( $output_label !== $label || ( $value !== null && $output_value !== $value ) ) {
					continue;
				}
				
				$clear_output = false;
				
				if (
					! \is_array( $value ) // @phpstan-ignore function.impossibleType
					&& $value !== null
					&& $value !== 'on'
				) {
					if ( $format_type === 'html' && $level === 0 ) {
						$return_value = '<dt>' . \esc_html__( 'Selected:', 'form-block' ) . '</dt>';
						$return_value .= '<dd>' . \esc_html( $value ) . '</dd>';
					}
					else {
						/* translators: form field title or value */
						$return_value = \sprintf( \__( 'Selected: %s', 'form-block' ), \esc_html( $value ) );
					}
				}
				else if ( $format_type === 'html' && $level === 0 ) {
					$return_value = '<dt>' . \esc_html__( 'Selected:', 'form-block' ) . '</dt>';
					$return_value .= '<dd>' . \esc_html( $label ) . '</dd>';
				}
				else {
					/* translators: form field title or value */
					$return_value = \sprintf( \esc_html__( 'Selected: %s', 'form-block' ), $format_type === 'html' ? \esc_html( $label ) : $label );
				}
			}
			
			if ( \count( $field_keys ) > 1 ) {
				$last_key = \end( $field_keys );
				
				if ( $last_key === '[]' ) {
					$last_key = '1';
				}
				
				if ( \str_contains( $return_value, \PHP_EOL ) ) {
					$return_value = \str_replace( \PHP_EOL, \PHP_EOL . \str_repeat( ' ', \count( $field_keys ) * 2 ), $return_value );
				}
				
				$return_value = \preg_replace(
					'/- ' . \preg_quote( $last_key . ': ', '/' ) . '(.*)(\r\n|\r|\n)?/',
					"- {$return_value}",
					$output
				);
				
				if ( $format_type === 'html' ) {
					$return_value = '<dt></dt><dd>' . $return_value . '</dd>';
				}
			}
			else if ( \str_starts_with( $output, '- ' ) ) {
				if ( $format_type === 'html' ) {
					$return_value = '<dt></dt><dd>' . \str_repeat( ' ', $level * 2 ) . $return_value . '</dd>';
				}
				else {
					$return_value = \str_repeat( ' ', $level * 2 ) . $return_value;
				}
			}
			
			return $return_value . \PHP_EOL;
		}
		
		if ( $clear_output ) {
			return '';
		}
		
		return $output;
	}
	
	/**
	 * Get field title of a list of fields by its data.
	 * 
	 * @param	array	$field Field data
	 * @param	array	$fields List of fields
	 * @return	string Field title
	 */
	public static function get_title_by_field( array $field, array $fields ): string {
		foreach ( $fields as $current_field ) {
			if ( $current_field === $field ) {
				return $field['label'] ?? \__( 'Unknown', 'form-block' );
			}
			
			if ( ! empty( $field['fields'] ) ) {
				$field_title = self::get_title_by_field( $field, $field['fields'] );
				
				if ( ! empty( $field_title ) ) {
					return $field_title;
				}
			}
		}
		
		return '';
	}
	
	/**
	 * Get the field title of a list of fields by its name.
	 * 
	 * @since	1.9.0 Deprecated third parameter
	 * 
	 * @param	string	$name The name to search for
	 * @param	array	$fields The fields to search in
	 * @param	bool	$reset_name_attributes Deprecated parameter
	 * @return	string The field title or the field name, if title cannot be found
	 */
	public static function get_title_by_name( string $name, array $fields, bool $reset_name_attributes = true ): string {
		if ( $reset_name_attributes !== true ) {
			\_deprecated_argument( __METHOD__, '1.9.0' );
		}
		
		foreach ( $fields as $field ) {
			$field_name = Form_Block::get_instance()->get_block_name_attribute( $field );
			
			if ( $field_name === $name || \preg_match( '/' . \preg_quote( $field_name, '/' ) . '-\d+/', $name ) ) {
				return $field['label'] ?? $name;
			}
			
			if ( ! empty( $field['fields'] ) ) {
				$field_title = self::get_title_by_name( $name, $field['fields'] );
				
				if ( $field_title !== $name ) {
					// the label is just the one of a single option
					if ( ( $field['block_type'] ?? '' ) === 'radio-group' ) {
						return $field['legend']['textContent'] ?? $field_title;
					}
					
					return $field_title;
				}
			}
		}
		
		return $name;
	}
	
	/**
	 * Check whether a (nested) list of fields has the structure of given keys.
	 * 
	 * @param	array	$fields List of fields
	 * @param	array	$keys Desired array keys
	 * @return	bool Whether a list of fields has desired structure
	 */
	private static function has_matching_value( array $fields, array $keys ): bool {
		$current = $fields;
		
		foreach ( $keys as $index => $key ) {
			if ( isset( $current[ $key ] ) ) {
				$current = $current[ $key ];
			}
			else if ( $key === '[]' && \is_array( $current ) ) {
				$current = \reset( $current );
			}
			else if ( ! \is_array( $current ) ) {
				return \count( $keys ) === $index + 1;
			}
			else {
				return false;
			}
		}
		
		return true;
	}
	
	/**
	 * Match a field value with its type.
	 * 
	 * Basically, makes checkbox and radio button output human-friendly.
	 * 
	 * @param	string	$value Current field value
	 * @param	array	$field_data Field data
	 * @param	string	$label Field label
	 * @return	string Human-friendly field value
	 */
	private static function match_value_with_field_type( string $value, array $field_data, string $label ): string {
		$return_value = $value;
		
		if (
			! empty( $field_data['type'] )
			&& (
				$field_data['type'] === 'checkbox'
				|| $field_data['type'] === 'radio'
			)
		) {
			if ( $field_data['type'] === 'checkbox' ) {
				/* translators: form field title */
				$return_value = \sprintf( \__( 'Checked: %s', 'form-block' ), $label );
			}
			else {
				/* translators: form field title or value */
				$return_value = \sprintf( \__( 'Selected: %s', 'form-block' ), $label );
			}
			
			// by default, the label is displayed as value
			// for fields with custom labels, add the actual value as well
			if ( ! empty( $field_data['value'] ) && $field_data['value'] !== $label ) {
				/* translators: defined field value */
				$return_value .= ' ' . \sprintf( \__( '(Value: %s)', 'form-block' ), \wp_strip_all_tags( $field_data['value'] ) );
			}
		}
		
		return $return_value;
	}
	
	/**
	 * Parse a field name into its keys.
	 * 
	 * @param	string	$field_name Field name to parse
	 * @return	array<int, string> Parsed keys as an array of strings
	 */
	private static function parse_field_name( string $field_name ): array {
		\preg_match_all( '/([^\[\]]+)|\[\]/', $field_name, $matches );
		
		return $matches[0] ?? []; // @phpstan-ignore nullCoalesce.offset
	}
	
	/**
	 * Strip special characters from a string.
	 * 
	 * @since	1.7.2
	 * 
	 * @param	string	$value Original string
	 * @return	string Stripped string
	 */
	public static function strip_special_characters( string $value ): string {
		$replacements = [
			' ' => '-',
			'ß' => 'ss',
			'ä' => 'ae',
			'ö' => 'oe',
			'ü' => 'ue',
		];
		$value = \str_replace( \array_keys( $replacements ), \array_values( $replacements ), \mb_strtolower( $value ) );
		$value = \preg_replace( '/<[^>]*>/', '', $value );
		$value = \preg_replace( '/[^a-z0-9\-_\.\[\]]/', '', $value );
		
		return $value;
	}
}
