<?php
namespace epiphyt\Form_Block\modules;

use epiphyt\Form_Block\Assets;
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
	 * @since	1.9.0
	 * @var		string[] Custom date field types supporting a date picker
	 */
	public static array $date_picker_types = [
		'date-custom',
		'datetime-local-custom',
	];
	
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
	 * @var		array<string, string> Native date field types mapped to their custom counterpart
	 */
	private static array $native_field_types = [
		'date' => 'date-custom',
		'datetime-local' => 'datetime-local-custom',
	];
	
	/**
	 * Initialize the class.
	 */
	public function init(): void {
		\add_action( 'enqueue_block_editor_assets', [ self::class, 'enqueue_editor_assets' ] );
		\add_action( 'init', [ self::class, 'register_assets' ] );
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
	 * Get the color classes of a class attribute.
	 * 
	 * @since	1.9.0
	 * 
	 * @param	string	$class_name Class attribute value
	 * @return	string Space-separated color classes
	 */
	private static function get_color_classes( string $class_name ): string {
		\preg_match_all( '/(?<!\S)has-\S+-color(?!\S)/', $class_name, $matches );
		
		return \implode( ' ', $matches[0] );
	}
	
	/**
	 * Get the markup of single date fields.
	 * 
	 * @since	1.8.3 Replaces add_date_fields()
	 * 
	 * @param	array	$fields Fields to add
	 * @param	array	$field_data Data of the input field
	 * @param	array	$block_data Data of the block
	 * @param	string	$date_picker Date picker markup to add after the last date field
	 * @return	string Date fields markup
	 */
	private static function get_date_fields_markup( array $fields, array $field_data, array $block_data, string $date_picker = '' ): string {
		$date_fields = \array_intersect( \array_keys( $fields ), [ 'day', 'month', 'year' ] );
		$last_date_field = \end( $date_fields );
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
			$label_classes = \trim( 'form-block__label is-input-label ' . $field_data['label_class'] );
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
			$markup .= '<label' . self::get_attributes_markup( \array_filter( [
				'class' => $label_classes,
				'for' => $field_data['id'] . '-' . $type,
				'style' => $field_data['label_style'],
			] ) ) . '>';
			$markup .= '<span class="form-block__label-content">' . \esc_html( $field['label'] ) . '</span>';
			$markup .= '</label>';
			$markup .= '</div>';
			
			if ( $type === $last_date_field ) {
				$markup .= $date_picker;
			}
		}
		
		return $markup;
	}
	
	/**
	 * Get the date picker markup.
	 * 
	 * @since	1.9.0
	 * 
	 * @param	string	$id Field ID
	 * @return	string Date picker markup
	 */
	private static function get_date_picker_markup( string $id ): string {
		$markup = '<div class="form-block__date-picker">';
		$markup .= self::get_date_picker_toggle( $id . '-date-picker' );
		// unnamed, thus not submitted; only holds the date the picker opens with
		$markup .= '<input class="form-block__date-picker-value" type="hidden">';
		$markup .= '<div class="form-block__date-picker--container" hidden></div>';
		$markup .= '</div>';
		
		return $markup;
	}
	
	/**
	 * Get the date picker settings.
	 * 
	 * @since	1.9.0
	 * 
	 * @return	array Date picker settings
	 */
	public static function get_date_picker_settings(): array {
		global $wp_locale;
		
		$days = [];
		$months = [];
		
		for ( $day = 0; $day < 7; $day++ ) {
			$weekday = $wp_locale->get_weekday( $day );
			$days[] = [
				'l' => $weekday,
				's' => $wp_locale->get_weekday_initial( $weekday ),
			];
		}
		
		for ( $month = 1; $month <= 12; $month++ ) {
			$months[] = $wp_locale->get_month( $month );
		}
		
		$settings = [
			/* translators: date format for screen readers: dddd = weekday, D = day, MMMM = month name, YYYY = year */
			'audibleDateFormat' => \_x( 'dddd D MMMM YYYY', 'date picker format', 'form-block' ),
			'days' => $days,
			'disabledTxt' => \__( 'Disabled', 'form-block' ),
			'forceSelect' => true,
			'helpText' => \__( 'Press the arrow keys to navigate by day, PageUp and PageDown to navigate by month, Alt+PageUp and Alt+PageDown to navigate by year, or Escape to cancel.', 'form-block' ),
			'helpTextShort' => \__( 'Press F1 for help.', 'form-block' ),
			'markedTxt' => \__( 'Selected', 'form-block' ),
			'months' => $months,
			'monthSelect' => true,
			'monthTxt' => \__( 'Month', 'form-block' ),
			/* translators: prefix of "Month" and "Year" for the navigation buttons */
			'nextTxt' => \_x( 'Next', 'date picker', 'form-block' ),
			/* translators: prefix of "Month" and "Year" for the navigation buttons */
			'prevTxt' => \_x( 'Previous', 'date picker', 'form-block' ),
			'role' => \__( 'Calendar', 'form-block' ),
			'tooltipTxt' => \__( 'Press Escape to cancel', 'form-block' ),
			'wdOffset' => (int) \get_option( 'start_of_week', 0 ),
			'yearSelect' => true,
			'yearSelectMax' => (int) \wp_date( 'Y' ) + 10,
			'yearSelectMin' => 1900,
			'yearTxt' => \__( 'Year', 'form-block' ),
		];
		
		/**
		 * Filter the date picker settings.
		 * 
		 * @see		https://whatsock.com/Templates/Datepickers/index.htm
		 * @since	1.9.0
		 * 
		 * @param	array	$settings Apex 4X date picker settings
		 */
		return (array) \apply_filters( 'form_block_date_picker_settings', $settings );
	}
	
	/**
	 * Get the date picker toggle as rendered button block.
	 * 
	 * @since	1.9.0
	 * 
	 * @param	string	$id Toggle ID
	 * @return	string Toggle markup
	 */
	public static function get_date_picker_toggle( string $id ): string {
		$markup = \sprintf(
			'<div class="wp-block-button"><button type="button" class="wp-block-button__link wp-element-button form-block__date-picker-toggle" id="%1$s" aria-haspopup="dialog" aria-label="%2$s"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm.5 16c0 .3-.2.5-.5.5H5c-.3 0-.5-.2-.5-.5V7h15v12zM9 10H7v2h2v-2zm0 4H7v2h2v-2zm4-4h-2v2h2v-2zm4 0h-2v2h2v-2zm-4 4h-2v2h2v-2zm4 0h-2v2h2v-2z"></path></svg></button></div>',
			\esc_attr( $id ),
			\esc_attr__( 'Choose date', 'form-block' )
		);
		
		return \render_block( [
			'attrs' => [
				'tagName' => 'button',
			],
			'blockName' => 'core/button',
			'innerBlocks' => [],
			'innerContent' => [ $markup ],
			'innerHTML' => $markup,
		] );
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
	 * Get the parts of a native date or datetime-local value.
	 * 
	 * @param	mixed	$value Value in Y-m-d or Y-m-d\TH:i format
	 * @return	array<string, string>|null Value parts or null if the value is invalid
	 */
	private static function get_native_value_parts( mixed $value ): ?array {
		if (
			! \is_string( $value )
			|| ! \preg_match( '/^(\d{4,})-(\d{2})-(\d{2})(?:T(\d{2}):(\d{2}))?/', $value, $matches )
		) {
			return null;
		}
		
		return [
			'day' => $matches[3],
			'hour' => $matches[4] ?? '',
			'minute' => $matches[5] ?? '',
			'month' => $matches[2],
			'year' => $matches[1],
		];
	}
	
	/**
	 * Register frontend assets.
	 * 
	 * @since	1.9.0
	 */
	public static function register_assets(): void {
		$suffix = Assets::is_debug() ? '' : '.min';
		$js_dir = Assets::is_debug() ? 'assets/js/' : 'assets/js/build/';
		// only available minified
		$asset = Assets::get_asset( 'assets/js/vendor/apex-4x.min.js' );
		
		\wp_register_script( 'form-block-apex-4x', $asset['url'], [], $asset['version'], true );
		
		$asset = Assets::get_asset( 'assets/js/vendor/apex-4x-datepicker' . $suffix . '.js' );
		
		\wp_register_script( 'form-block-apex-4x-datepicker', $asset['url'], [ 'form-block-apex-4x' ], $asset['version'], true );
		
		$asset = Assets::get_asset( $js_dir . 'date-picker' . $suffix . '.js' );
		
		\wp_register_script( 'form-block-date-picker', $asset['url'], [ 'form-block-apex-4x-datepicker' ], $asset['version'], true );
		// nested, since wp_localize_script() casts top-level values to strings
		\wp_localize_script( 'form-block-date-picker', 'formBlockDatePicker', [
			'settings' => self::get_date_picker_settings(),
		] );
		
		$asset = Assets::get_asset( 'assets/style/build/date-picker' . $suffix . '.css' );
		
		\wp_register_style( 'form-block-date-picker', $asset['url'], [], $asset['version'] );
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
		
		$field_data['label_class'] = '';
		$field_data['label_style'] = '';
		$label = '';
		
		while ( $processor->next_tag() ) {
			if ( $processor->get_tag() === 'LABEL' ) {
				$field_data['label_class'] = self::get_color_classes( (string) $processor->get_attribute( 'class' ) );
				$field_data['label_style'] = (string) $processor->get_attribute( 'style' );
			}
			else if ( $processor->get_tag() === 'SPAN' && $processor->has_class( 'form-block__label-content' ) ) {
				$label = $processor->get_text_content();
				break;
			}
		}
		
		\wp_enqueue_script( 'form-block-multi-field' );
		
		$fields = \array_intersect_key( self::get_field_data( $order ), \array_flip( $order ) );
		$block_data = \wp_parse_args(
			$block['attrs']['customDate'] ?? [],
			[
				'showDatePicker' => false,
				'showLabel' => false,
				'showPlaceholder' => true,
				'value' => [],
			]
		);
		$fieldset = '<fieldset class="form-block__input-group">';
		$fieldset .= '<legend' . self::get_attributes_markup( \array_filter( [
			'class' => $field_data['label_class'],
			'style' => $field_data['label_style'],
		] ) ) . '>';
		$fieldset .= '<span class="form-block__label-content">' . \esc_html( $label ) . '</span>';
		
		if ( $field_data['is_required'] ) {
			$fieldset .= '<span class="is-required" aria-hidden="true">*</span>';
		}
		
		$fieldset .= '</legend>';
		$has_date_picker = $block_data['showDatePicker'] && \in_array( $field_data['type'], self::$date_picker_types, true );
		
		if ( $has_date_picker ) {
			$fieldset .= self::get_date_fields_markup( $fields, $field_data, $block_data, self::get_date_picker_markup( $field_data['id'] ) );
			\wp_enqueue_script( 'form-block-date-picker' );
			\wp_enqueue_style( 'form-block-date-picker' );
		}
		else {
			$fieldset .= self::get_date_fields_markup( $fields, $field_data, $block_data );
		}
		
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
		
		if ( ! isset( $field['type'] ) ) {
			return $value;
		}
		
		$type = $field['type'];
		
		if ( isset( self::$native_field_types[ $type ] ) ) {
			$parts = self::get_native_value_parts( $value );
			
			if ( $parts === null ) {
				return $value;
			}
			
			$type = self::$native_field_types[ $type ];
			$value = $parts;
		}
		
		if ( ! \in_array( $type, self::$field_types, true ) ) {
			return $value;
		}
		
		$field_order = self::get_field_order( $type );
		$format_data = \array_intersect_key( self::get_field_data( $field_order ), \array_flip( $field_order ) );
		$output = '';
		
		foreach ( $format_data as $format_type => $field_format ) {
			// don't start with a separator
			if ( ! empty( $output ) && ! empty( $field_format['separator']['before'] ) ) {
				// a leading separator is a word like "at", thus needs spacing
				$output .= ' ' . $field_format['separator']['before'] . ' ';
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
