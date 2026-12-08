<?php
namespace epiphyt\Form_Block\modules;

use epiphyt\Form_Block\form_data\Field;
use epiphyt\Form_Block\util\HTML_Tag_Processor;

/**
 * Custom date module.
 * 
 * @author	Epiphyt
 * @license	GPL2
 * @package	epiphyt\Form_Block
 */
final class Custom_Date {
	/**
	 * @var		array Supported custom date field types
	 */
	public static array $field_types = [
		'date-custom',
		'datetime-local-custom',
		'month-custom',
		'time-custom',
		'week-custom',
	];
	
	/**
	 * Initialize the class.
	 */
	public function init(): void {
		\add_action( 'enqueue_block_editor_assets', [ self::class, 'enqueue_editor_assets' ] );
		\add_filter( 'form_block_field_attributes_validation', [ self::class, 'validate_completeness' ], 10, 3 );
		\add_filter( 'form_block_output_field_value', [ self::class, 'set_output_format' ], 10, 3 );
		\add_filter( 'render_block_form-block/input', [ self::class, 'set_markup' ], 15, 2 );
	}
	
	/**
	 * Enqueue editor assets.
	 */
	public static function enqueue_editor_assets(): void {
		\wp_localize_script( 'form-block-input-editor-script', 'formBlockInputCustomDate', self::get_field_data() );
	}
	
	/**
	 * Get an attribute string with escaped values.
	 * 
	 * @since	1.8.3
	 * 
	 * @param	array<string, bool|int|string>	$attributes Attributes, true for boolean attributes
	 * @return	string Attribute string
	 */
	private static function get_attributes_markup( array $attributes ): string {
		$markup = '';
		
		foreach ( $attributes as $name => $value ) {
			$markup .= $value === true ? ' ' . $name : ' ' . $name . '="' . \esc_attr( (string) $value ) . '"';
		}
		
		return $markup;
	}
	
	/**
	 * Get the markup of single date fields.
	 * 
	 * @since	1.8.3 Replaces add_date_fields()
	 * 
	 * @param	array	$fields Fields to add
	 * @param	array	$field_data Data of the input field
	 * @param	array	$block_data Data of the block
	 * @return	string Date fields markup
	 */
	private static function get_date_fields_markup( array $fields, array $field_data, array $block_data ): string {
		$markup = '';
		
		foreach ( $fields as $type => $field ) {
			$input_attributes = [
				'class' => $field_data['class'],
				'data-max-length' => $field['validation']['max-length'],
				'data-type' => $type,
				'data-validate-length-range' => $field['validation']['min-length'] . ',' . $field['validation']['max-length'],
				'data-validate-minmax' => $field['validation']['min'] . ',' . $field['validation']['max'],
				'id' => $field_data['id'] . '-' . $type,
				'max' => $field['validation']['max'],
				'min' => $field['validation']['min'],
				'name' => $field_data['name'] . '[' . $type . ']',
				'style' => $field_data['style'],
				'type' => 'number',
				'value' => $block_data['value'][ $type ] ?? '',
			];
			$label_classes = 'form-block__label is-input-label';
			$separators = [];
			
			if ( $field_data['is_required'] ) {
				$input_attributes['required'] = true;
			}
			
			if ( $block_data['showPlaceholder'] ) {
				$input_attributes['placeholder'] = $field['placeholder'];
			}
			
			if ( empty( $block_data['showLabel'] ) ) {
				$label_classes .= ' screen-reader-text';
			}
			
			foreach ( [ 'before', 'after' ] as $position ) {
				$separators[ $position ] = '';
				
				if ( ! empty( $field['separator'][ $position ] ) ) {
					// each sub-field has its own label, so a separator is purely decorative
					$separators[ $position ] = '<span aria-hidden="true" class="form-block__date-custom--separator is-' . $position . '">' . \esc_html( $field['separator'][ $position ] ) . '</span>';
				}
			}
			
			$markup .= '<div class="form-block__element is-sub-element is-type-text is-sub-type-' . \esc_attr( $type ) . '">';
			$markup .= '<div class="form-block__input-container">';
			$markup .= $separators['before'];
			$markup .= '<input' . self::get_attributes_markup( $input_attributes ) . '>';
			$markup .= $separators['after'];
			$markup .= '</div>';
			$markup .= '<label' . self::get_attributes_markup( [
				'class' => $label_classes,
				'for' => $field_data['id'] . '-' . $type,
			] ) . '>';
			$markup .= '<span class="form-block__label-content">' . \esc_html( $field['label'] ) . '</span>';
			$markup .= '</label>';
			$markup .= '</div>';
		}
		
		return $markup;
	}
	
	/**
	 * Get field data.
	 * 
	 * @param	array	$order Field data order
	 * @return	array Field data
	 */
	public static function get_field_data( array $order = [] ): array {
		$fields = [
			'day' => [
				'label' => \__( 'Day', 'form-block' ),
				'placeholder' => \_x( 'DD', 'date field placeholder', 'form-block' ),
				'separator' => [
					'after' => \_x( '/', 'date separator', 'form-block' ),
					'before' => '',
				],
				'validation' => [
					'max' => 31,
					'max-length' => 2,
					'min' => 1,
					'min-length' => 2,
					'type' => 'numeric',
				],
			],
			'hour' => [
				'label' => \__( 'Hours', 'form-block' ),
				'placeholder' => \_x( 'HH', 'date field placeholder', 'form-block' ),
				'separator' => [
					'after' => \_x( ':', 'time separator', 'form-block' ),
					'before' => \_x( 'at', 'date and time separator', 'form-block' ),
				],
				'validation' => [
					'max' => 24,
					'max-length' => 2,
					'min' => 0,
					'min-length' => 2,
					'type' => 'numeric',
				],
			],
			'minute' => [
				'label' => \__( 'Minutes', 'form-block' ),
				'placeholder' => \_x( 'MM', 'date field placeholder', 'form-block' ),
				'separator' => [
					'after' => '',
					'before' => '',
				],
				'validation' => [
					'max' => 59,
					'max-length' => 2,
					'min' => 0,
					'min-length' => 2,
					'type' => 'numeric',
				],
			],
			'month' => [
				'label' => \__( 'Month', 'form-block' ),
				'placeholder' => \_x( 'MM', 'date field placeholder', 'form-block' ),
				'separator' => [
					'after' => \_x( '/', 'date separator', 'form-block' ),
					'before' => '',
				],
				'validation' => [
					'max' => 12,
					'max-length' => 2,
					'min' => 1,
					'min-length' => 2,
					'type' => 'numeric',
				],
			],
			'week' => [
				'label' => \__( 'Week', 'form-block' ),
				'placeholder' => \_x( 'WK', 'date field placeholder', 'form-block' ),
				'separator' => [
					'after' => \_x( '/', 'date separator', 'form-block' ),
					'before' => '',
				],
				'validation' => [
					'max' => 53,
					'max-length' => 2,
					'min' => 1,
					'min-length' => 2,
					'type' => 'numeric',
				],
			],
			'year' => [
				'label' => \__( 'Year', 'form-block' ),
				'placeholder' => \_x( 'YYYY', 'date field placeholder', 'form-block' ),
				'separator' => [
					'after' => '',
					'before' => '',
				],
				'validation' => [
					'max' => 99999,
					'max-length' => 4,
					'min' => 0,
					'min-length' => 4,
					'type' => 'numeric',
				],
			],
		];
		
		if ( empty( $order ) ) {
			return $fields;
		}
		
		return \array_merge( \array_flip( $order ), $fields );
	}
	
	/**
	 * Get the field order.
	 * 
	 * @param	string	$type Field type
	 * @return	array Field order
	 */
	public static function get_field_order( string $type ): array {
		switch ( $type ) {
			case 'date-custom':
				$order = \explode( ', ', \_x( 'month, day, year', 'date order in lowercase', 'form-block' ) );
				break;
			case 'datetime-local-custom':
				$order = \explode( ', ', \_x( 'month, day, year, hour, minute', 'date order in lowercase', 'form-block' ) );
				break;
			case 'month-custom':
				$order = \explode( ', ', \_x( 'month, year', 'date order in lowercase', 'form-block' ) );
				break;
			case 'time-custom':
				$order = \explode( ', ', \_x( 'hour, minute', 'date order in lowercase', 'form-block' ) );
				break;
			case 'week-custom':
				$order = \explode( ', ', \_x( 'week, year', 'date order in lowercase', 'form-block' ) );
				break;
			default:
				$order = [];
				break;
		}
		
		return $order;
	}
	
	/**
	 * Set markup for a custom date field.
	 * 
	 * @param	string	$block_content The block content
	 * @param	array	$block Block attributes
	 * @return	string Updated block content
	 */
	public static function set_markup( string $block_content, array $block ): string {
		$processor = new HTML_Tag_Processor( $block_content );
		
		if (
			! $processor->next_tag( [
				'class_name' => 'wp-block-form-block-input',
				'tag_name' => 'div',
			] )
			|| ! $processor->next_tag( [ 'tag_name' => 'input' ] )
		) {
			return $block_content;
		}
		
		$field_data = [
			'class' => (string) $processor->get_attribute( 'class' ),
			'id' => (string) $processor->get_attribute( 'id' ),
			'is_required' => $processor->get_attribute( 'required' ) !== null,
			'name' => (string) $processor->get_attribute( 'name' ),
			'style' => (string) $processor->get_attribute( 'style' ),
			'type' => (string) $processor->get_attribute( 'type' ),
		];
		
		if ( ! \str_ends_with( $field_data['type'], '-custom' ) ) {
			return $block_content;
		}
		
		$order = self::get_field_order( $field_data['type'] );
		
		if ( empty( $order ) ) {
			return $block_content;
		}
		
		$label = '';
		
		while ( $processor->next_tag( [ 'tag_name' => 'span' ] ) ) {
			if ( $processor->has_class( 'form-block__label-content' ) ) {
				$label = $processor->get_text_content();
				break;
			}
		}
		
		\wp_enqueue_script( 'form-block-multi-field' );
		
		$fields = \array_intersect_key( self::get_field_data( $order ), \array_flip( $order ) );
		$block_data = \wp_parse_args(
			$block['attrs']['customDate'] ?? [],
			[
				'showLabel' => false,
				'showPlaceholder' => true,
				'value' => [],
			]
		);
		$fieldset = '<fieldset class="form-block__input-group">';
		$fieldset .= '<legend>';
		$fieldset .= '<span class="form-block__label-content">' . \esc_html( $label ) . '</span>';
		
		if ( $field_data['is_required'] ) {
			$fieldset .= '<span class="is-required" aria-hidden="true">*</span>';
		}
		
		$fieldset .= '</legend>';
		$fieldset .= self::get_date_fields_markup( $fields, $field_data, $block_data );
		$fieldset .= '</fieldset>';
		
		// only replace the source input and label to keep the remaining markup untouched
		$processor = new HTML_Tag_Processor( $block_content );
		$processor->next_tag( [
			'class_name' => 'wp-block-form-block-input',
			'tag_name' => 'div',
		] );
		$processor->add_class( 'has-sub-elements' );
		$processor->next_tag( [ 'tag_name' => 'input' ] );
		$processor->replace_element( $fieldset );
		
		if ( $processor->next_tag( [ 'tag_name' => 'label' ] ) ) {
			$processor->replace_element();
		}
		
		return $processor->get_updated_html();
	}
	
	/**
	 * Set the output format.
	 * 
	 * @param	mixed	$value Post value
	 * @param	string	$name Field name
	 * @param	array	$form_fields Form fields
	 * @return	mixed Output in proper format
	 */
	public static function set_output_format( mixed $value, string $name, array $form_fields ) { // phpcs:ignore SlevomatCodingStandard.TypeHints.ReturnTypeHint.MissingNativeTypeHint
		$field = Field::get_by_name( $name, $form_fields );
		
		if ( ! isset( $field['type'] ) || ! \in_array( $field['type'], self::$field_types, true ) ) {
			return $value;
		}
		
		$field_order = self::get_field_order( $field['type'] );
		$format_data = \array_intersect_key( self::get_field_data( $field_order ), \array_flip( $field_order ) );
		$output = '';
		
		foreach ( $format_data as $format_type => $field_format ) {
			// don't start with a separator
			if ( ! empty( $output ) ) {
				$output .= $field_format['separator']['before'] ?? '';
			}
			
			if ( ! empty( $value[ $format_type ] ) && \is_string( $value[ $format_type ] ) ) {
				$output .= $value[ $format_type ];
				$output .= $field_format['separator']['after'] ?? '';
			}
		}
		
		return $output;
	}
	
	/**
	 * Validate that a custom date field is either empty or completely filled.
	 * 
	 * @param	array	$errors Current error list
	 * @param	mixed	$value The field value
	 * @param	array	$attributes Form field attributes
	 * @return	array Updated error list
	 */
	public static function validate_completeness( array $errors, mixed $value, array $attributes ): array {
		if (
			empty( $attributes['type'] )
			|| ! \in_array( $attributes['type'], self::$field_types, true )
			|| ! \is_array( $value )
		) {
			return $errors;
		}
		
		$filled = [];
		
		foreach ( $value as $sub_type => $sub_value ) {
			if ( $sub_value !== '' && $sub_value !== null && $sub_value !== [] ) {
				$filled[] = $sub_type;
			}
		}
		
		// an empty field is only invalid when required, which is checked elsewhere
		if ( empty( $filled ) ) {
			return $errors;
		}
		
		if ( ! empty( \array_diff( self::get_field_order( $attributes['type'] ), $filled ) ) ) {
			$errors[] = [
				'message' => \__( 'Please fill in all date fields.', 'form-block' ),
				'type' => 'custom-date',
			];
		}
		
		return $errors;
	}
}
