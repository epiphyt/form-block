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
	public function test_get_field_data_returns_all_fields(): void {
		$fields = Custom_Date::get_field_data();

		$this->assertSame(
			[ 'day', 'hour', 'minute', 'month', 'week', 'year' ],
			\array_keys( $fields )
		);
		$this->assertSame( 31, $fields['day']['validation']['max'] );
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
			. '<div class="form-block__element is-sub-element is-type-text is-sub-type-hour"><div class="form-block__input-container"><span aria-hidden="true" class="form-block__date-custom--separator is-before">at</span><input class="form-block__source" data-max-length="2" data-type="hour" data-validate-length-range="2,2" data-validate-minmax="0,24" id="id-time-hour" max="24" min="0" name="time[hour]" style="color:red" type="number" value="" required placeholder="HH"><span aria-hidden="true" class="form-block__date-custom--separator is-after">:</span></div><label class="form-block__label is-input-label" for="id-time-hour"><span class="form-block__label-content">Hours</span></label></div>'
			. '<div class="form-block__element is-sub-element is-type-text is-sub-type-minute"><div class="form-block__input-container"><input class="form-block__source" data-max-length="2" data-type="minute" data-validate-length-range="2,2" data-validate-minmax="0,59" id="id-time-minute" max="59" min="0" name="time[minute]" style="color:red" type="number" value="" required placeholder="MM"></div><label class="form-block__label is-input-label" for="id-time-minute"><span class="form-block__label-content">Minutes</span></label></div>'
			. '</fieldset></div>',
			$output
		);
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
}
