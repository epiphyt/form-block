<?php
namespace epiphyt\Form_Block\Tests\modules;

use Brain\Monkey\Functions;
use epiphyt\Form_Block\form_data\Field;
use epiphyt\Form_Block\Form_Block;
use epiphyt\Form_Block\modules\Custom_Date;
use epiphyt\Form_Block\Tests\TestCase;
use epiphyt\Form_Block\util\HTML_Tag_Processor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;

#[CoversClass( Custom_Date::class )]
#[UsesClass( Field::class )]
#[UsesClass( Form_Block::class )]
#[UsesClass( HTML_Tag_Processor::class )]
final class CustomDateTest extends TestCase {
	protected function setUp(): void {
		parent::setUp();

		$this->set_current_date( '2026-03-05' );
	}

	public function test_get_field_data_returns_all_fields(): void {
		$fields = Custom_Date::get_field_data();

		$this->assertSame(
			[ 'day', 'hour', 'minute', 'month', 'week', 'year' ],
			\array_keys( $fields )
		);
		$this->assertSame( 31, $fields['day']['validation']['max'] );
	}

	public function test_get_field_data_uses_current_date_and_fixed_time_as_placeholder(): void {
		$this->assertSame(
			[
				'day' => '05',
				'hour' => '12',
				'minute' => '30',
				'month' => '03',
				'week' => '10',
				'year' => '2026',
			],
			\array_map( static fn( array $field ): string => $field['placeholder'], Custom_Date::get_field_data() )
		);
	}

	public function test_get_field_data_uses_year_of_week_as_placeholder(): void {
		$this->set_current_date( '2027-01-01' );

		$week_fields = Custom_Date::get_field_data( [ 'week', 'year' ] );
		$date_fields = Custom_Date::get_field_data( [ 'month', 'day', 'year' ] );

		$this->assertSame( '53', $week_fields['week']['placeholder'] );
		$this->assertSame( '2026', $week_fields['year']['placeholder'] );
		$this->assertSame( '2027', $date_fields['year']['placeholder'] );
	}

	public function test_get_field_data_reorders_by_given_order(): void {
		$fields = Custom_Date::get_field_data( [ 'year', 'month', 'day' ] );

		$this->assertSame( [ 'year', 'month', 'day' ], \array_slice( \array_keys( $fields ), 0, 3 ) );
	}

	public function test_get_field_order_for_date_custom(): void {
		$this->assertSame( [ 'month', 'day', 'year' ], Custom_Date::get_field_order( 'date-custom' ) );
	}

	public function test_get_field_order_for_time_custom(): void {
		$this->assertSame( [ 'hour', 'minute' ], Custom_Date::get_field_order( 'time-custom' ) );
	}

	public function test_get_field_order_unknown_type_returns_empty(): void {
		$this->assertSame( [], Custom_Date::get_field_order( 'unknown' ) );
	}

	public function test_set_output_format_returns_value_for_non_custom_field(): void {
		$fields = [ [ 'name' => 'plain', 'label' => 'Plain', 'type' => 'text' ] ];

		$this->assertSame( 'unchanged', Custom_Date::set_output_format( 'unchanged', 'plain', $fields ) );
	}

	public function test_set_output_format_joins_date_parts(): void {
		$fields = [ [ 'name' => 'birthday', 'label' => 'Birthday', 'type' => 'date-custom' ] ];
		$value = [ 'month' => '12', 'day' => '31', 'year' => '2020' ];

		$this->assertSame( '12/31/2020', Custom_Date::set_output_format( $value, 'birthday', $fields ) );
	}

	public function test_set_output_format_spaces_date_and_time_separator(): void {
		$fields = [ [ 'name' => 'appointment', 'label' => 'Appointment', 'type' => 'datetime-local-custom' ] ];
		$value = [ 'month' => '11', 'day' => '27', 'year' => '2026', 'hour' => '10', 'minute' => '30' ];

		$this->assertSame( '11/27/2026 at 10:30', Custom_Date::set_output_format( $value, 'appointment', $fields ) );
	}

	public function test_set_output_format_formats_native_datetime_local(): void {
		$fields = [ [ 'name' => 'appointment', 'label' => 'Appointment', 'type' => 'datetime-local' ] ];

		$this->assertSame( '11/30/2026 at 16:44', Custom_Date::set_output_format( '2026-11-30T16:44', 'appointment', $fields ) );
	}

	public function test_set_output_format_formats_native_date(): void {
		$fields = [ [ 'name' => 'birthday', 'label' => 'Birthday', 'type' => 'date' ] ];

		$this->assertSame( '11/30/2026', Custom_Date::set_output_format( '2026-11-30', 'birthday', $fields ) );
	}

	public function test_set_output_format_keeps_invalid_native_value(): void {
		$fields = [ [ 'name' => 'birthday', 'label' => 'Birthday', 'type' => 'date' ] ];

		$this->assertSame( 'tomorrow', Custom_Date::set_output_format( 'tomorrow', 'birthday', $fields ) );
	}

	public function test_validate_completeness_ignores_non_custom_field(): void {
		$errors = Custom_Date::validate_completeness( [], [ 'value' => 'x' ], [ 'type' => 'text' ] );

		$this->assertSame( [], $errors );
	}

	public function test_validate_completeness_ignores_empty_field(): void {
		$attributes = [ 'type' => 'date-custom' ];
		$value = [ 'month' => '', 'day' => '', 'year' => '' ];

		$this->assertSame( [], Custom_Date::validate_completeness( [], $value, $attributes ) );
	}

	public function test_validate_completeness_reports_partial_field(): void {
		$attributes = [ 'type' => 'date-custom' ];
		$value = [ 'month' => '12', 'day' => '', 'year' => '' ];

		$errors = Custom_Date::validate_completeness( [], $value, $attributes );

		$this->assertCount( 1, $errors );
		$this->assertSame( 'custom-date', $errors[0]['type'] );
	}

	public function test_validate_completeness_accepts_complete_field(): void {
		$attributes = [ 'type' => 'date-custom' ];
		$value = [ 'month' => '12', 'day' => '31', 'year' => '2020' ];

		$this->assertSame( [], Custom_Date::validate_completeness( [], $value, $attributes ) );
	}

	public function test_set_markup_adds_date_picker_after_last_date_field(): void {
		Functions\expect( 'wp_enqueue_script' )->once()->with( 'form-block-multi-field' );
		Functions\expect( 'wp_enqueue_script' )->once()->with( 'form-block-date-picker' );
		Functions\expect( 'wp_enqueue_style' )->once()->with( 'form-block-date-picker' );
		Functions\expect( 'render_block' )
			->once()
			->with( \Mockery::on( static fn( array $block ): bool => $block['blockName'] === 'core/button' && $block['attrs']['tagName'] === 'button' ) )
			->andReturnUsing( static fn( array $block ): string => $block['innerHTML'] );

		$markup = Custom_Date::set_markup(
			$this->get_block_content( 'datetime-local-custom' ),
			[ 'attrs' => [ 'customDate' => [ 'showDatePicker' => true ] ] ]
		);
		$xpath = $this->get_xpath( $markup );
		$picker = $xpath->query( '//div[@class="form-block__date-picker"]' );

		$this->assertSame( 1, $picker->length );
		$this->assertStringContainsString( 'is-sub-type-year', $picker->item( 0 )->previousSibling->getAttribute( 'class' ) );
		$this->assertStringContainsString( 'is-sub-type-hour', $picker->item( 0 )->nextSibling->getAttribute( 'class' ) );
		$this->assertSame( 1, $xpath->query( '//div[@class="form-block__date-picker"]/div[@class="wp-block-button"]/button[@id="birthday-date-picker"][@type="button"][@aria-haspopup="dialog"][@aria-label="Choose date"][contains(@class, "wp-block-button__link")][contains(@class, "form-block__date-picker-toggle")]' )->length );
		$this->assertSame( 1, $xpath->query( '//input[@type="hidden"][@class="form-block__date-picker-value"][not(@name)]' )->length );
		$this->assertSame( 1, $xpath->query( '//div[@class="form-block__date-picker"]/div[@class="form-block__date-picker--container"][@hidden][not(node())]' )->length );
	}

	public function test_set_markup_omits_date_picker_by_default(): void {
		Functions\expect( 'wp_enqueue_style' )->never();
		Functions\when( 'wp_enqueue_script' )->justReturn();

		$markup = Custom_Date::set_markup( $this->get_block_content( 'date-custom' ), [ 'attrs' => [] ] );

		$this->assertSame( 0, $this->get_xpath( $markup )->query( '//div[@class="form-block__date-picker"]' )->length );
	}

	public function test_set_markup_omits_date_picker_for_unsupported_type(): void {
		Functions\expect( 'wp_enqueue_style' )->never();
		Functions\when( 'wp_enqueue_script' )->justReturn();

		$markup = Custom_Date::set_markup(
			$this->get_block_content( 'time-custom' ),
			[ 'attrs' => [ 'customDate' => [ 'showDatePicker' => true ] ] ]
		);

		$this->assertSame( 0, $this->get_xpath( $markup )->query( '//div[@class="form-block__date-picker"]' )->length );
	}

	public function test_set_markup_keeps_non_custom_field_untouched(): void {
		Functions\expect( 'wp_enqueue_script' )->never();
		$content = '<div class="wp-block-form-block-input"><input type="text" id="id-field" name="field" placeholder="&amp;{&lt;img src=x onerror=alert(1)&gt;}"/><label for="id-field"><span class="form-block__label-content">Field</span></label></div>';

		$this->assertSame( $content, Custom_Date::set_markup( $content, [ 'attrs' => [] ] ) );
	}

	public function test_set_markup_replaces_source_field_with_date_fields(): void {
		Functions\expect( 'wp_enqueue_script' )->once()->with( 'form-block-multi-field' );
		$content = '<div class="wp-block-form-block-input form-block__element"><input type="time-custom" class="form-block__source" id="id-time" name="time" style="color:red" required/><label class="form-block__label" for="id-time"><span class="form-block__label-content">Time &amp; date</span><span class="is-required" aria-hidden="true">*</span></label></div>';

		$output = Custom_Date::set_markup( $content, [ 'attrs' => [ 'customDate' => [ 'showLabel' => true ] ] ] );

		$this->assertSame(
			'<div class="wp-block-form-block-input form-block__element has-sub-elements">'
			. '<fieldset class="form-block__input-group"><legend><span class="form-block__label-content">Time &amp; date</span><span class="is-required" aria-hidden="true">*</span></legend>'
			. '<div class="form-block__element is-sub-element is-type-text is-sub-type-hour"><div class="form-block__input-container"><span aria-hidden="true" class="form-block__date-custom--separator is-before">at</span><input class="form-block__source" data-max-length="2" data-type="hour" data-validate-length-range="2,2" data-validate-minmax="0,24" id="id-time-hour" max="24" min="0" name="time[hour]" style="color:red" type="number" value="" required placeholder="12"><span aria-hidden="true" class="form-block__date-custom--separator is-after">:</span></div><label class="form-block__label is-input-label" for="id-time-hour"><span class="form-block__label-content">Hours</span></label></div>'
			. '<div class="form-block__element is-sub-element is-type-text is-sub-type-minute"><div class="form-block__input-container"><input class="form-block__source" data-max-length="2" data-type="minute" data-validate-length-range="2,2" data-validate-minmax="0,59" id="id-time-minute" max="59" min="0" name="time[minute]" style="color:red" type="number" value="" required placeholder="30"></div><label class="form-block__label is-input-label" for="id-time-minute"><span class="form-block__label-content">Minutes</span></label></div>'
			. '</fieldset></div>',
			$output
		);
	}

	public function test_set_markup_applies_label_color(): void {
		Functions\when( 'wp_enqueue_script' )->justReturn();
		$content = \str_replace(
			'is-input-label"',
			'is-input-label has-text-color has-accent-1-color" style="color:#123456"',
			$this->get_block_content( 'date-custom' )
		);

		$xpath = $this->get_xpath( Custom_Date::set_markup( $content, [ 'attrs' => [] ] ) );

		$this->assertSame( 1, $xpath->query( '//legend[@class="has-text-color has-accent-1-color"][@style="color:#123456"]' )->length );
		$this->assertSame( 3, $xpath->query( '//label[contains(@class, "form-block__label is-input-label has-text-color has-accent-1-color")][@style="color:#123456"]' )->length );
		$this->assertSame( 0, $xpath->query( '//input[@style="color:#123456"]' )->length );
	}

	public function test_set_markup_keeps_entity_encoded_attributes_encoded(): void {
		Functions\when( 'wp_enqueue_script' )->justReturn();
		$payload = '&amp;{&lt;b&gt; :mrgreen: &lt;img src=x onerror=alert(1)&gt;}';
		$content = '<div class="wp-block-form-block-input" title="' . $payload . '"><input type="date-custom" class="' . $payload . '" id="' . $payload . '" name="' . $payload . '" style="' . $payload . '"/><label><span class="form-block__label-content">&lt;img src=x onerror=alert(1)&gt;</span></label></div>';

		$output = Custom_Date::set_markup( $content, [ 'attrs' => [ 'customDate' => [ 'value' => [ 'day' => '"><img src=x onerror=alert(1)>' ] ] ] ] );

		$this->assertStringContainsString( 'title="' . $payload . '"', $output );
		$this->assertStringContainsString( 'is-sub-type-day', $output );
		$this->assertStringNotContainsString( '<img', $output );
		$this->assertStringNotContainsString( '&{', $output );
	}

	public function test_get_date_picker_settings_uses_start_of_week(): void {
		$GLOBALS['wp_locale'] = new class() {
			public function get_month( int $month ): string {
				return 'Month ' . $month;
			}

			public function get_weekday( int $day ): string {
				return 'Day ' . $day;
			}

			public function get_weekday_initial( string $weekday ): string {
				return \substr( $weekday, -1 );
			}
		};
		Functions\when( 'get_option' )->justReturn( '1' );
		Functions\when( 'wp_date' )->justReturn( '2026' );

		$settings = Custom_Date::get_date_picker_settings();

		$this->assertSame( 1, $settings['wdOffset'] );
		$this->assertSame( 2036, $settings['yearSelectMax'] );
		$this->assertSame( [ 'l' => 'Day 6', 's' => '6' ], $settings['days'][6] );
		$this->assertSame( 'Month 12', $settings['months'][11] );

		unset( $GLOBALS['wp_locale'] );
	}

	/**
	 * Get the rendered markup of an input block.
	 *
	 * @param	string	$type Input type
	 * @return	string Block markup
	 */
	private function get_block_content( string $type ): string {
		return '<div class="wp-block-form-block-input form-block__element is-type-' . $type . '"><input class="form-block__source" id="birthday" name="birthday" type="' . $type . '"/><label class="form-block__label is-input-label" for="birthday"><span class="form-block__label-content">Birthday</span></label></div>';
	}

	/**
	 * Get an XPath object of markup.
	 *
	 * @param	string	$markup HTML markup
	 * @return	\DOMXPath XPath object
	 */
	private function get_xpath( string $markup ): \DOMXPath {
		$dom = new \DOMDocument();
		$dom->loadHTML( '<html><meta charset="UTF-8">' . $markup . '</html>', \LIBXML_HTML_NOIMPLIED | \LIBXML_HTML_NODEFDTD );

		return new \DOMXPath( $dom );
	}

	/**
	 * Set the current date returned by wp_date().
	 *
	 * @param	string	$date Date in Y-m-d format
	 */
	private function set_current_date( string $date ): void {
		Functions\when( 'wp_date' )->alias( static fn( string $format ): string => ( new \DateTimeImmutable( $date ) )->format( $format ) );
	}
}
