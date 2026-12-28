<?php
namespace epiphyt\Form_Block\form_data;

use epiphyt\Form_Block\Form_Block;
use epiphyt\Form_Block\util\Array_Operations;
use epiphyt\Form_Block\util\Text;

/**
 * Form data class.
 * 
 * @author	Epiphyt
 * @license	GPL2
 * @package	epiphyt\Form_Block
 */
final class Validation {
	/**
	 * Maximum size of all fields of a submission in bytes.
	 */
	private const MAXIMUM_FIELDS_SIZE = \MB_IN_BYTES;
	
	/**
	 * @var		\epiphyt\Form_Block\form_data\Validation
	 */
	public static ?self $instance = null;
	
	/**
	 * @since	1.0.2
	 * @var		array List of field names used by the system
	 */
	private array $system_field_names = [
		'_form_id',
		'_object_id',
		'_object_type',
		'_town',
		'_wpnonce',
		'action',
	];
	
	/**
	 * Validate form fields by allowed names.
	 * 
	 * @param	string	$name The field name
	 * @param	array	$form_data The form data
	 */
	private function by_allowed_names( string $name, array $form_data ): void {
		$allowed_names = $this->get_allowed_names( $form_data );
		$name = \preg_replace( '/-\d+$/', '', $name );
		
		if ( \in_array( $name, $allowed_names, true ) ) {
			return;
		}
		
		$post_field = $_POST[ $name ] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing
		
		if ( \is_array( $post_field ) ) {
			$name_regex = \preg_quote( $name, '/' );
			$name_regex .= self::get_allowed_subfield_name_regex( $post_field );
			
			if ( ! empty( \preg_grep( '/' . $name_regex . '/', $allowed_names ) ) ) {
				return;
			}
		}
		
		self::reject_field( $name, $form_data );
	}
	
	/**
	 * Validate form fields by field data.
	 * 
	 * @param	string	$form_id The form ID
	 * @param	array	$fields Field data from request
	 * @return	array List of validation errors
	 */
	private function by_field_data( string $form_id, array $fields ): array {
		$form_data = Data::get_instance()->get( $form_id );
		$errors = $this->get_errors( $fields, $form_data );
		
		/**
		 * Filter the field data errors.
		 * 
		 * @param	array	$errors Current detected errors
		 * @param	array	$form_data Current form data to validate
		 * @param	array	$fields Field data from request
		 * @param	string	$form_id Current form ID
		 */
		$errors = \apply_filters( 'form_block_field_data_errors', $errors, $form_data, $fields, $form_id );
		
		return $errors;
	}
	
	/**
	 * Validate a field value by its field attributes.
	 * 
	 * @param	mixed	$value The field value
	 * @param	array	$attributes Form field attributes
	 * @return	array List of validation errors
	 */
	private function by_attributes( $value, array $attributes ): array {
		$errors = [];
		
		foreach ( $attributes as $attribute => $attribute_value ) {
			switch ( $attribute ) {
				case 'block_type':
					$expected = $value;
					
					switch ( $attribute_value ) {
						case 'textarea':
							$validated = Text::sanitize_multiline( $value );
							break;
						default:
							// sanitizing collapses repeated spaces, but they are valid
							$collapse = static fn( $text ) => \is_string( $text ) ? \preg_replace( '/[\t ]+/', ' ', $text ) : $text;
							
							if ( \is_array( $value ) ) {
								$expected = \array_map( $collapse, $value );
								$validated = \array_map( [ Text::class, 'sanitize' ], $value );
							}
							else {
								$expected = $collapse( $value );
								$validated = Text::sanitize( $value );
							}
							break;
					}
					
					if ( $expected !== $validated ) {
						$errors[] = [
							'message' => \__( 'The entered value is invalid.', 'form-block' ),
							'type' => $attribute,
						];
					}
					break;
				case 'disabled':
				case 'readonly':
					if (
						( ! empty( $attributes['value'] ) && $attributes['value'] !== $value )
						|| ( empty( $attributes['value'] ) && ! empty( $value ) )
					) {
						$errors[] = [
							'message' => \__( 'The value must not change.', 'form-block' ),
							'type' => $attribute,
						];
					}
					break;
				case 'options':
					if (
						( $attributes['block_type'] ?? '' ) === 'select'
						&& \is_array( $attribute_value )
						&& ! self::is_one_of( $value, \array_column( $attribute_value, 'value' ) )
					) {
						$errors[] = [
							'message' => \__( 'Please select an option from the list.', 'form-block' ),
							'type' => $attribute,
						];
					}
					break;
			}
		}
		
		/**
		 * Filter the validation by field attributes.
		 * 
		 * @param	array	$errors Current error list
		 * @param	mixed	$value The field value
		 * @param	array	$attributes Form field attributes
		 */
		$errors = \apply_filters( 'form_block_field_attributes_validation', $errors, $value, $attributes );
		
		return $errors;
	}
	
	/**
	 * Get all allowed field names of a field and its sub fields.
	 * 
	 * @param	mixed[]	$field Field data
	 * @return	string[] List of allowed field names
	 */
	private static function get_allowed_field_names( array $field ): array {
		$field_name = Form_Block::get_instance()->get_block_name_attribute( $field );
		$allowed_names[] = \preg_replace( '/-\d+$/', '', $field_name );
		$allowed_names[] = \preg_replace( '/\[([^\]]*)\]/', '', $field_name );
		
		if ( ! empty( $field['fields'] ) ) {
			foreach ( $field['fields'] as $sub_field ) {
				$allowed_names = \array_merge( $allowed_names, self::get_allowed_field_names( $sub_field ) );
			}
		}
		
		return $allowed_names;
	}
	
	/**
	 * Get the accepted file types of a file field.
	 * 
	 * @since	1.9.1
	 * 
	 * @param	string	$name Submitted field name
	 * @param	array	$fields Fields data
	 * @return	string|null Comma-separated list of accepted file types, or null if there is no such field
	 */
	private static function get_accept( string $name, array $fields ): ?string {
		foreach ( $fields as $field ) {
			if ( ! \is_array( $field ) ) {
				continue;
			}
			
			if (
				\strtolower( (string) ( $field['type'] ?? '' ) ) === 'file'
				&& \in_array( $name, self::get_allowed_field_names( [ 'fields' => [] ] + $field ), true )
			) {
				return (string) ( $field['accept'] ?? '' );
			}
			
			if ( empty( $field['fields'] ) ) {
				continue;
			}
			
			$accept = self::get_accept( $name, $field['fields'] );
			
			if ( $accept !== null ) {
				return $accept;
			}
		}
		
		return null;
	}
	
	/**
	 * Get all allowed name attributes without their unique -\d+ part.
	 * 
	 * @param	array	$form_data Current form data to validate
	 * @return	array List of allowed name attributes
	 */
	private function get_allowed_names( array $form_data ): array {
		$allowed_names = $this->get_system_field_names();
		$fields = $form_data['fields'];
		
		foreach ( $fields as $field ) {
			$allowed_names = \array_merge( $allowed_names, self::get_allowed_field_names( $field ) );
		}
		
		return \array_unique( $allowed_names );
	}
	
	/**
	 * Get the list of field names used by the system.
	 * 
	 * @since	1.8.0
	 * 
	 * @return	string[] List of field names used by the system
	 */
	public function get_system_field_names(): array {
		/**
		 * Filter the list of field names used by the system.
		 * 
		 * System field names are ignored during validation and removed from
		 * the validated data. Use this filter to register additional internal
		 * field names (e.g. added by honeypot modules).
		 * 
		 * @since	1.8.0
		 * 
		 * @param	string[]	$system_field_names List of field names used by the system
		 */
		return (array) \apply_filters( 'form_block_system_field_names', $this->system_field_names );
	}
	
	/**
	 * Get all allowed field names of file fields.
	 * 
	 * @since	1.9.0
	 * 
	 * @param	array	$fields Fields data
	 * @return	string[] List of allowed field names
	 */
	private static function get_allowed_file_field_names( array $fields ): array {
		$allowed_names = [];
		
		foreach ( $fields as $field ) {
			if ( ! \is_array( $field ) ) {
				continue;
			}
			
			if ( \strtolower( (string) ( $field['type'] ?? '' ) ) === 'file' ) {
				$allowed_names = \array_merge( $allowed_names, self::get_allowed_field_names( $field ) );
			}
			
			if ( ! empty( $field['fields'] ) ) {
				$allowed_names = \array_merge( $allowed_names, self::get_allowed_file_field_names( $field['fields'] ) );
			}
		}
		
		return $allowed_names;
	}
	
	/**
	 * Get allowed field name regular expression including subfields.
	 * 
	 * @param	mixed[]	$field Current post field
	 * @return	string Regular expression for current field
	 */
	private static function get_allowed_subfield_name_regex( array $field ): string {
		$name = '';
		
		foreach ( $field as $key => $field_value ) {
			$name = '\[(' . \preg_quote( (string) $key, '/' ) . '*)\]';
			
			if ( \is_array( $field_value ) ) {
				foreach ( $field_value as $subfield_key => $subfield_value ) {
					$name .= self::get_allowed_subfield_name_regex( [ $subfield_key => $subfield_value ] );
				}
			}
		}
		
		return $name;
	}
	
	/**
	 * Recursively sanitize array values.
	 * 
	 * @param	array	$array Array to sanitize
	 * @param	array	$form_data Form field data
	 * @return	array Sanitized array
	 */
	private static function sanitize_array_values( array $array, array $form_data ): array {
		foreach ( $array as $key => $value ) {
			if ( \is_array( $value ) ) {
				$value = self::sanitize_array_values( $value, $form_data );
			}
			else if ( \is_string( $value ) ) {
				$value = Text::sanitize_multiline( \wp_unslash( $value ) );
			}
			else {
				// unknown format, ignore
				\wp_send_json_error( [
					'message' => \sprintf(
						/* translators: the field name */
						\esc_html__( 'Wrong item format in field %s.', 'form-block' ),
						\esc_html( Field::get_title_by_name( $key, $form_data['fields'] ) )
					),
				] );
			}
			
			$sanitized_key = \sanitize_key( $key );
			$array[ $sanitized_key ] = $value;
			
			// numeric keys are integers
			if ( $sanitized_key !== (string) $key ) {
				unset( $array[ $key ] );
			}
		}
		
		return $array;
	}
	
	/**
	 * Get the size of all POST fields including their names.
	 * 
	 * @since	1.9.1
	 * 
	 * @param	mixed[]	$fields Fields to get the size of
	 * @return	int Size in bytes
	 */
	private static function get_fields_size( array $fields ): int {
		$size = 0;
		
		foreach ( $fields as $key => $value ) {
			$size += \strlen( (string) $key );
			$size += \is_array( $value ) ? self::get_fields_size( $value ) : \strlen( (string) $value );
		}
		
		return $size;
	}
	
	/**
	 * Validate all POST fields.
	 * 
	 * @return	array<string, mixed> The validated fields
	 */
	public function fields(): array {
		$form_data = \get_option( 'form_block_data_' . Data::get_instance()->get_form_id(), [] );
		$validated = [];
		
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		foreach ( $_POST as $key => $value ) {
			// sanitize_key() but with support for uppercase
			$key = \preg_replace( '/[^A-Za-z0-9_\-]/', '', \wp_unslash( $key ) );
			
			$this->by_allowed_names( $key, $form_data );
			
			if ( \is_array( $value ) ) {
				$value = Array_Operations::filter_recursive( $value );
				$value = self::sanitize_array_values( $value, $form_data );
			}
			else {
				// if it's not a string, die with an error message
				if ( ! \is_string( $value ) ) {
					\wp_send_json_error( [
						'message' => \sprintf(
							/* translators: the field name */
							\esc_html__( 'Wrong item format in field %s.', 'form-block' ),
							\esc_html( Field::get_title_by_name( $key, $form_data['fields'] ) )
						),
					] );
				}
				
				$value = Text::sanitize_multiline( \wp_unslash( $value ) );
			}
			
			$validated[ $key ] = $value;
		}
		// phpcs:enable
		
		foreach ( $this->get_system_field_names() as $name ) {
			unset( $validated[ $name ] );
		}
		
		// remove empty fields
		$validated = \array_filter( $validated, static function( $value ): bool {
			if ( \is_array( $value ) ) {
				return ! empty( $value );
			}
			
			return (bool) \strlen( (string) $value );
		} );
		
		/**
		 * Filter the validated fields.
		 * 
		 * @param	array	$validated The validated fields
		 * @param	string	$form_id The form ID
		 * @param	array	$form_data The form data
		 */
		$validated = (array) \apply_filters( 'form_block_validated_fields', $validated, Data::get_instance()->get_form_id(), $form_data );
		
		$required_fields = Data::get_instance()->get_required_fields( Data::get_instance()->get_form_id(), $validated );
		
		// check all required fields
		$missing_fields = [];
		
		// iterate through all required
		foreach ( $required_fields as $field_name ) {
			// check if a field with this identifier is empty
			// and if it's not a file upload
			// phpcs:disable WordPress.Security.NonceVerification.Missing
			if (
				(
					empty( $_FILES[ $field_name ]['tmp_name'] )
					|| ( \is_array( $_FILES[ $field_name ]['tmp_name'] ) && empty( \array_filter( $_FILES[ $field_name ]['tmp_name'] ) ) ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.ValidatedSanitizedInput.MissingUnslash
				)
				&& ! isset( $validated[ $field_name ] )
			) {
				$missing_fields[ $field_name ] = Field::get_title_by_name( $field_name, $form_data['fields'] );
			}
			// phpcs:enable WordPress.Security.NonceVerification.Missing
		}
		
		/**
		 * Filter missing fields.
		 * 
		 * @since	1.5.2
		 * 
		 * @param	string[]	$missing_fields List of missing field names/titles
		 * @param	mixed[]		$form_data Form data
		 * @param	mixed[]		$validated List of validated field names and values
		 * @param	string[]	$required_fields List of required field names
		 */
		$missing_fields = (array) \apply_filters( 'form_block_missing_fields', $missing_fields, $form_data, $validated, $required_fields );
		
		// output error if there are missing fields
		if ( ! empty( $missing_fields ) ) {
			\wp_send_json_error( [
				'message' => \sprintf(
					/* translators: missing fields */
					\esc_html( \_n( 'The following field is missing: %s', 'The following fields are missing: %s', \count( $missing_fields ), 'form-block' ) ),
					\esc_html( \implode( ', ', $missing_fields ) )
				),
			] );
		}
		
		$field_data_errors = $this->by_field_data( Data::get_instance()->get_form_id(), $validated );
		
		if ( ! empty( $field_data_errors ) ) {
			$message = '';
			
			foreach ( $field_data_errors as $field_errors ) {
				$message .= \esc_html( $field_errors['field_title'] ) . ': ';
				
				foreach ( $field_errors['errors'] as $error ) {
					$message .= \esc_html( $error['message'] );
				}
				
				$message .= \PHP_EOL;
			}
			
			\wp_send_json_error( [
				'message' => $message,
			] );
		}
		
		return $validated;
	}
	
	/**
	 * Validate all files.
	 * 
	 * @return	array{array{field_name: string, name: string, path: string, size: int, type: string}}|array{} The validated files
	 */
	public function files(): array {
		$form_data = \get_option( 'form_block_data_' . Data::get_instance()->get_form_id(), [] );
		$validated = [];
		
		if ( empty( $_FILES ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return $validated;
		}
		
		$filesize = 0;
		$maximum_file_size = \wp_convert_hr_to_bytes( \ini_get( 'upload_max_filesize' ) );
		$maximum_post_size = \wp_convert_hr_to_bytes( \ini_get( 'post_max_size' ) );
		$maximum_upload_size = \min( $maximum_file_size, $maximum_post_size );
		
		if ( isset( $_SERVER['CONTENT_LENGTH'] ) || isset( $_SERVER['HTTP_CONTENT_LENGTH'] ) ) {
			$content_length = (int) \sanitize_text_field( \wp_unslash( $_SERVER['CONTENT_LENGTH'] ?? $_SERVER['HTTP_CONTENT_LENGTH'] ?? $maximum_upload_size ) );
			
			if ( $content_length >= $maximum_upload_size ) {
				\wp_send_json_error( [
					'message' => \esc_html__( 'The uploaded file(s) are too big.', 'form-block' ),
				] );
			}
		}
		
		/** @var string $field_name */
		foreach ( $_FILES as $field_name => $files ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( ! \in_array( \preg_replace( '/-\d+$/', '', $field_name ), self::get_allowed_file_field_names( $form_data['fields'] ), true ) ) {
				self::reject_field( $field_name, $form_data );
			}
			
			$accept = self::get_accept( $field_name, $form_data['fields'] ) ?? self::get_accept( \preg_replace( '/-\d+$/', '', $field_name ), $form_data['fields'] ) ?? '';
			
			if ( \is_array( $files['name'] ) ) {
				// if multiple files, resort
				$files = Data::get_instance()->unify_files_array( $files );
				
				/** @var array{error: int, full_path: string, name: string, size: int, tmp_name: string, type: string} $file */
				foreach ( $files as $file ) {
					if ( empty( $file['tmp_name'] ) ) {
						continue;
					}
					
					self::validate_file_type( $file, $accept );
					
					$filesize += $file['size'];
					$validated[] = [
						'field_name' => $field_name,
						'name' => $file['name'],
						'path' => $file['tmp_name'],
						'size' => $file['size'],
						'type' => $file['type'],
					];
				}
			}
			else if ( ! empty( $files['tmp_name'] ) ) {
				/** @var array{error: int, full_path: string, name: string, size: int, tmp_name: string, type: string} $files */
				self::validate_file_type( $files, $accept );
				
				$filesize += $files['size'];
				$validated[] = [
					'field_name' => $field_name,
					'name' => $files['name'],
					'path' => $files['tmp_name'],
					'size' => $files['size'],
					'type' => $files['type'],
				];
			}
		}
		
		if ( $filesize > \wp_max_upload_size() ) {
			\wp_send_json_error( [
				'message' => \esc_html__( 'The uploaded file(s) are too big.', 'form-block' ),
			] );
		}
		
		/**
		 * Filter validated files.
		 * 
		 * @since	1.0.3
		 * 
		 * @param	array	$validated Validated files data
		 * @param	array	$form_data Current form data
		 * @param	array	$_FILES PHP files array
		 */
		$validated = (array) \apply_filters( 'form_block_files_validation', $validated, $form_data, $_FILES ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		
		return $validated;
	}
	
	/**
	 * Get validation errors by field data attributes.
	 * 
	 * @param	array	$fields Given fields from request
	 * @param	array	$form_data Form data
	 * @return	array A list of errors
	 */
	public function get_errors( array $fields, array $form_data ): array {
		if ( empty( $form_data['fields'] ) ) {
			return [];
		}
		
		return \array_replace(
			$this->get_field_errors( $form_data['fields'], $fields, $form_data ),
			self::get_radio_errors( $form_data['fields'], $fields )
		);
	}
	
	/**
	 * Get validation errors of radio buttons without a matching option.
	 * 
	 * All options of a radio group are separate fields sharing the same name.
	 * 
	 * @since	1.9.1
	 * 
	 * @param	array	$form_fields List of fields to validate
	 * @param	array	$fields Given fields from request
	 * @return	array A list of errors
	 */
	private static function get_radio_errors( array $form_fields, array $fields ): array {
		$errors = [];
		
		foreach ( self::get_radio_options( $form_fields ) as $name => $options ) {
			if ( ! isset( $fields[ $name ] ) || self::is_one_of( $fields[ $name ], $options ) ) {
				continue;
			}
			
			$errors[ $name ] = [
				'errors' => [
					[
						'message' => \__( 'Please select an option from the list.', 'form-block' ),
						'type' => 'options',
					],
				],
				'field_title' => Field::get_title_by_name( (string) $name, $form_fields ),
			];
		}
		
		return $errors;
	}
	
	/**
	 * Get the values of all radio buttons by their name.
	 * 
	 * @since	1.9.1
	 * 
	 * @param	array	$form_fields List of fields
	 * @return	array<string, string[]> List of values by name
	 */
	private static function get_radio_options( array $form_fields ): array {
		$options = [];
		
		foreach ( $form_fields as $field ) {
			// a repeater submits a list of values per field
			if ( ! \is_array( $field ) || ( $field['block_type'] ?? '' ) === 'repeater' ) {
				continue;
			}
			
			if ( ! empty( $field['fields'] ) && \is_array( $field['fields'] ) ) {
				foreach ( self::get_radio_options( $field['fields'] ) as $name => $values ) {
					$options[ $name ] = \array_merge( $options[ $name ] ?? [], $values );
				}
			}
			
			if ( ( $field['type'] ?? '' ) !== 'radio' ) {
				continue;
			}
			
			// browsers use 'on' without a value
			$options[ Form_Block::get_instance()->get_block_name_attribute( $field ) ][] = (string) ( $field['value'] ?? 'on' );
		}
		
		return $options;
	}
	
	/**
	 * Check whether every submitted value is one of the available options.
	 * 
	 * @since	1.9.1
	 * 
	 * @param	mixed		$value Submitted value or list of values
	 * @param	string[]	$options Available options
	 * @return	bool Whether every submitted value is available
	 */
	private static function is_one_of( $value, array $options ): bool {
		// browsers collapse any whitespace, and the submitted value is already sanitized
		$normalize = static fn( $text ): string => \trim( (string) \preg_replace( '/\s+/u', ' ', Text::sanitize_multiline( $text ) ) );
		$options = \array_map( $normalize, $options );
		
		foreach ( (array) $value as $single_value ) {
			if ( ! \is_scalar( $single_value ) || ! \in_array( $normalize( $single_value ), $options, true ) ) {
				return false;
			}
		}
		
		return true;
	}
	
	/**
	 * Get validation errors of a list of fields, including the ones inside of groups.
	 * 
	 * @since	1.9.0
	 * 
	 * @param	array	$form_fields List of fields to validate
	 * @param	array	$fields Given fields from request
	 * @param	array	$form_data Form data
	 * @param	bool	$is_repeated Whether the fields are part of a repeater
	 * @return	array A list of errors
	 */
	private function get_field_errors( array $form_fields, array $fields, array $form_data, bool $is_repeated = false ): array {
		$errors = [];
		
		foreach ( $form_fields as $field ) {
			if ( ! \is_array( $field ) ) {
				continue;
			}
			
			if ( ! empty( $field['fields'] ) ) {
				$errors = \array_replace(
					$errors,
					$this->get_field_errors(
						$field['fields'],
						$fields,
						$form_data,
						$is_repeated || ( $field['block_type'] ?? '' ) === 'repeater'
					)
				);
				
				continue;
			}
			
			foreach ( $fields as $name => $value ) {
				if ( empty( $field['name'] ) ) {
					$field_title = Field::get_title_by_name( $name, $form_data['fields'] );
					
					if ( empty( $field['label'] ) || $field_title !== $field['label'] ) {
						continue;
					}
				}
				else if (
					$field['name'] === $name
					|| ( ( $field['block_type'] ?? '' ) === 'select' && $field['name'] === $name . '[]' )
				) {
					$field_title = ! empty( $field['label'] ) ? $field['label'] : $name;
				}
				else {
					continue;
				}
				
				// a repeater submits a list of values per field
				$values = $is_repeated && \is_array( $value ) ? $value : [ $value ];
				
				foreach ( $values as $single_value ) {
					// all options of a radio group share the same name, so ignore the ones not selected
					if (
						( $field['type'] ?? '' ) === 'radio'
						&& isset( $field['value'] )
						&& $field['value'] !== $single_value
					) {
						continue;
					}
					
					$field_errors = $this->by_attributes( $single_value, $field );
					
					if ( ! empty( $field_errors ) ) {
						$errors[ $name ] = [
							'errors' => $field_errors,
							'field_title' => $field_title,
						];
						
						break;
					}
				}
			}
		}
		
		return $errors;
	}
	
	/**
	 * Get a unique instance of the class.
	 * 
	 * @return	\epiphyt\Form_Block\form_data\Validation The single instance of this class
	 */
	public static function get_instance(): self {
		if ( self::$instance === null ) {
			self::$instance = new self();
		}
		
		return self::$instance;
	}
	
	/**
	 * Check whether a file matches the accepted file types of its field.
	 * 
	 * @since	1.9.1
	 * 
	 * @param	string	$name File name
	 * @param	string	$type Mime type
	 * @param	string	$accept Comma-separated list of accepted file types
	 * @return	bool Whether the file is accepted
	 */
	private static function is_accepted_file( string $name, string $type, string $accept ): bool {
		$accepted_types = \array_filter( \array_map( 'trim', \explode( ',', \strtolower( $accept ) ) ) );
		
		if ( empty( $accepted_types ) ) {
			return true;
		}
		
		foreach ( $accepted_types as $accepted_type ) {
			if ( \str_starts_with( $accepted_type, '.' ) ) {
				// browsers also accept other extensions of the same type, e.g. .jpeg for .jpg
				if (
					\str_ends_with( \strtolower( $name ), $accepted_type )
					|| \wp_check_filetype( 'file' . $accepted_type, \wp_get_mime_types() )['type'] === $type
				) {
					return true;
				}
			}
			else if (
				$accepted_type === $type
				|| $accepted_type === '*/*'
				|| ( \str_ends_with( $accepted_type, '/*' ) && \str_starts_with( $type, \substr( $accepted_type, 0, -1 ) ) )
			) {
				return true;
			}
		}
		
		return false;
	}
	
	/**
	 * Reject a request containing a field that is not allowed.
	 * 
	 * @since	1.9.0
	 * 
	 * @param	string	$name The field name
	 * @param	array	$form_data The form data
	 */
	private static function reject_field( string $name, array $form_data ): void {
		\wp_send_json_error( [
			'message' => \sprintf(
				/* translators: field title */
				\esc_html__( 'The following field is not allowed: %s', 'form-block' ),
				\esc_html( Field::get_title_by_name( $name, $form_data['fields'] ) )
			),
		] );
	}
	
	/**
	 * Validate the size of all POST fields.
	 * Either exits with a JSON error code or allows further processing.
	 * 
	 * @since	1.9.1
	 */
	public static function validate_fields_size(): void {
		/**
		 * Filter the maximum size of all fields of a submission without files.
		 * 
		 * @since	1.9.1
		 * 
		 * @param	int		$maximum_size Maximum size in bytes
		 */
		$maximum_size = (int) \apply_filters( 'form_block_maximum_fields_size', self::MAXIMUM_FIELDS_SIZE );
		
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( self::get_fields_size( $_POST ) > $maximum_size ) {
			\wp_send_json_error( [
				'message' => \esc_html__( 'The submitted data is too big.', 'form-block' ),
			], 413 );
		}
	}
	
	/**
	 * Validate a given file type with the actual file.
	 * Either exits with a JSON error code or allows further processing.
	 * 
	 * @param	array{error: int, full_path: string, name: string, size: int, tmp_name: string, type: string}	$file File to validate
	 * @param	string	$accept Comma-separated list of file types accepted by the field
	 */
	private static function validate_file_type( array $file, string $accept = '' ): void {
		if ( $file['size'] > \wp_max_upload_size() ) {
			\wp_send_json_error( [
				'message' => \esc_html__( 'The uploaded file is too big.', 'form-block' ),
			], 413 );
		}
		
		// allow all known mime types
		if ( \is_multisite() ) {
			\remove_filter( 'upload_mimes', 'check_upload_mimes' );
		}
		
		$allowed_mime_types = \wp_get_mime_types();
		
		if ( \is_multisite() ) {
			\add_filter( 'upload_mimes', 'check_upload_mimes' );
		}
		
		/**
		 * Filter allowed mime types to upload.
		 * 
		 * @since	1.5.6
		 * 
		 * @param	string[]	$allowed_mime_types List of allowed mime types
		 * @param	array{error: int, full_path: string, name: string, size: int, tmp_name: string, type: string}	$file Current file to validate
		 */
		$allowed_mime_types = (array) \apply_filters( 'form_block_validate_file_type_mime_types', $allowed_mime_types, $file );
		
		$wp_filetype = \wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], $allowed_mime_types );
		
		if ( $wp_filetype['ext'] === false || $wp_filetype['type'] === false ) {
			\wp_send_json_error( [
				'message' => \esc_html__( 'The uploaded file type is not supported.', 'form-block' ),
			], 415 );
		}
		
		if ( $wp_filetype['type'] !== $file['type'] ) {
			\wp_send_json_error( [
				'message' => \esc_html__( 'The uploaded file has an invalid type.', 'form-block' ),
			], 415 );
		}
		
		if ( ! self::is_accepted_file( $file['name'], $file['type'], $accept ) ) {
			\wp_send_json_error( [
				'message' => \esc_html__( 'The uploaded file type is not supported.', 'form-block' ),
			], 415 );
		}
	}
}
