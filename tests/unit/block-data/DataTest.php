<?php
namespace epiphyt\Form_Block\Tests\block_data;

use Brain\Monkey\Functions;
use epiphyt\Form_Block\block_data\Data;
use epiphyt\Form_Block\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass( Data::class )]
final class DataTest extends TestCase {
	public function test_get_instance_returns_singleton(): void {
		$this->assertSame( Data::get_instance(), Data::get_instance() );
	}

	public function test_get_block_context_strips_prefix(): void {
		$this->assertSame( 'input', Data::get_block_context( [ 'blockName' => 'form-block/input' ] ) );
	}

	public function test_get_block_context_strips_pro_prefix(): void {
		$this->assertSame( 'input', Data::get_block_context( [ 'blockName' => 'form-block-pro/input' ] ) );
	}

	public function test_is_current_context_true_for_matching_block(): void {
		$this->assertTrue( Data::is_current_context( [ 'blockName' => 'form-block/form' ], 'form' ) );
	}

	public function test_is_current_context_false_for_other_block(): void {
		$this->assertFalse( Data::is_current_context( [ 'blockName' => 'form-block/input' ], 'form' ) );
	}

	public function test_get_attributes_extracts_input_attributes_and_label(): void {
		Functions\when( 'wp_strip_all_tags' )->alias( static function( $value ) {
			return \trim( \strip_tags( (string) $value ) );
		} );

		$html = '<label class="form-block__label"><span class="form-block__label-content">My Label</span></label>'
			. '<input class="form-block__input" name="field" type="text" />';

		$attributes = Data::get_instance()->get_attributes( $html, 'input' );

		$this->assertSame( 'field', $attributes['name'] );
		$this->assertSame( 'text', $attributes['type'] );
		$this->assertSame( 'form-block__input', $attributes['class'] );
		$this->assertSame( 'My Label', $attributes['label'] );
	}

	public function test_get_attributes_keeps_label_encoding_and_line_breaks(): void {
		$this->stub_strip_all_tags();
		$html = '<input name="field"/><label><span class="form-block__label-content">R&amp;D <strong>&lt;team&gt;</strong><br>next</span><span class="is-required">*</span></label>';

		$attributes = Data::get_instance()->get_attributes( $html, 'input' );

		$this->assertSame( 'R&amp;D &lt;team&gt;' . \PHP_EOL . 'next', $attributes['label'] );
	}

	public function test_get_attributes_uses_libxml_values_for_boolean_attributes(): void {
		$this->stub_strip_all_tags();
		$html = '<input name="field" type="checkbox" checked disabled="" required/>';

		$attributes = Data::get_instance()->get_attributes( $html, 'input' );

		$this->assertSame( 'checked', $attributes['checked'] );
		$this->assertSame( '', $attributes['disabled'] );
		$this->assertSame( '', $attributes['required'] );
	}

	public function test_get_attributes_decodes_attribute_values(): void {
		$this->stub_strip_all_tags();
		$html = '<input name="field" placeholder="&amp;{&lt;b&gt; :mrgreen: &lt;img src=x onerror=alert(1)&gt;}"/>';

		$attributes = Data::get_instance()->get_attributes( $html, 'input' );

		$this->assertSame( '&{<b> :mrgreen: <img src=x onerror=alert(1)>}', $attributes['placeholder'] );
	}

	public function test_get_attributes_extracts_options_with_attributes(): void {
		$this->stub_strip_all_tags();
		$html = '<select name="choice" multiple><option label="First">A &amp; a</option><option>B</option><option label="Third" selected>C</option></select>'
			. '<label><span class="form-block__label-content">Choice</span></label>';

		$attributes = Data::get_instance()->get_attributes( $html, 'select' );

		$this->assertSame( 'multiple', $attributes['multiple'] );
		$this->assertSame( 'Choice', $attributes['label'] );
		$this->assertSame(
			[
				[
					'label' => 'First',
					'value' => 'A &amp; a',
				],
				[
					'label' => 'Third',
					'selected' => 'selected',
					'value' => 'C',
				],
			],
			$attributes['options']
		);
	}

	public function test_get_attributes_closes_unclosed_options(): void {
		$this->stub_strip_all_tags();
		$html = '<select name="choice"><option label="a">A<option label="b">B</select>after';

		$attributes = Data::get_instance()->get_attributes( $html, 'select' );

		$this->assertSame( [ 'A', 'B' ], \array_column( $attributes['options'], 'value' ) );
	}

	public function test_get_attributes_extracts_legend_of_fieldset(): void {
		$this->stub_strip_all_tags();
		$html = '<fieldset class="wp-block-form-block-fieldset"><legend class="legend">Personal <em>data</em></legend></fieldset>';

		$attributes = Data::get_instance()->get_attributes( $html, 'fieldset' );

		$this->assertSame( 'wp-block-form-block-fieldset', $attributes['class'] );
		$this->assertSame(
			[
				'class' => 'legend',
				'textContent' => 'Personal data',
			],
			$attributes['legend']
		);
	}

	public function test_get_attributes_collects_text_of_nested_matching_elements(): void {
		$this->stub_strip_all_tags();
		$html = '<fieldset><legend class="outer">Outer <legend class="inner">inner</legend> end</legend></fieldset>';

		$attributes = Data::get_instance()->get_attributes( $html, 'fieldset' );

		$this->assertSame(
			[
				[
					'class' => 'outer',
					'textContent' => 'Outer inner end',
				],
				[
					'class' => 'inner',
					'textContent' => 'inner',
				],
			],
			$attributes['legend']
		);
	}

	/**
	 * Stub wp_strip_all_tags() like WordPress does for the used values.
	 */
	private function stub_strip_all_tags(): void {
		Functions\when( 'wp_strip_all_tags' )->alias( static function( $value ) {
			return \trim( \strip_tags( (string) $value ) );
		} );
	}
}
