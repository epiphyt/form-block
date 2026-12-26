<?php
namespace epiphyt\Form_Block\Tests\form_data;

use epiphyt\Form_Block\form_data\Field;
use epiphyt\Form_Block\Form_Block;
use epiphyt\Form_Block\Tests\TestCase;
use epiphyt\Form_Block\util\Array_Operations;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;

#[CoversClass( Field::class )]
#[UsesClass( Array_Operations::class )]
#[UsesClass( Form_Block::class )]
final class FieldTest extends TestCase {
	public function test_get_instance_returns_singleton(): void {
		$this->assertSame( Field::get_instance(), Field::get_instance() );
	}

	public function test_strip_special_characters_replaces_umlauts_and_spaces(): void {
		$this->assertSame( 'muelheim-an-der-ruhr', Field::strip_special_characters( 'Mülheim an der Ruhr' ) );
	}

	public function test_strip_special_characters_handles_sharp_s(): void {
		$this->assertSame( 'strasse', Field::strip_special_characters( 'Straße' ) );
	}

	public function test_strip_special_characters_removes_html_tags(): void {
		$this->assertSame( 'bold', Field::strip_special_characters( '<b>Bold</b>' ) );
	}

	public function test_strip_special_characters_keeps_allowed_characters(): void {
		$this->assertSame( 'field_name-1[0].test', Field::strip_special_characters( 'field_name-1[0].test' ) );
	}

	public function test_strip_special_characters_strips_disallowed_characters(): void {
		$this->assertSame( 'abc', Field::strip_special_characters( 'a!b@c#' ) );
	}

	public function test_get_name_by_label_generates_valid_name(): void {
		$this->assertSame( 'first-name', Field::get_name_by_label( 'First Name', true ) );
	}

	public function test_get_by_name_returns_matching_field(): void {
		$fields = [
			[ 'name' => 'email', 'label' => 'Email' ],
			[ 'name' => 'message', 'label' => 'Message' ],
		];

		$this->assertSame( $fields[1], Field::get_by_name( 'message', $fields ) );
	}

	public function test_get_by_name_returns_empty_array_when_not_found(): void {
		$fields = [
			[ 'name' => 'email', 'label' => 'Email' ],
		];

		$this->assertSame( [], Field::get_by_name( 'missing', $fields ) );
	}

	public function test_get_by_name_skips_non_array_fields(): void {
		$fields = [
			'not-an-array',
			[ 'name' => 'email', 'label' => 'Email' ],
		];

		$this->assertSame( $fields[1], Field::get_by_name( 'email', $fields ) );
	}

	public function test_get_by_name_all_mode_returns_list(): void {
		$fields = [
			[ 'name' => 'choice', 'label' => 'Choice A' ],
			[ 'name' => 'choice', 'label' => 'Choice B' ],
		];

		$result = Field::get_by_name( 'choice', $fields, 'all' );

		$this->assertCount( 2, $result );
	}

	public function test_get_title_by_name_returns_label(): void {
		$fields = [
			[ 'name' => 'email', 'label' => 'Email address' ],
		];

		$this->assertSame( 'Email address', Field::get_title_by_name( 'email', $fields ) );
	}

	public function test_get_title_by_name_returns_name_when_not_found(): void {
		$fields = [
			[ 'name' => 'email', 'label' => 'Email address' ],
		];

		$this->assertSame( 'missing', Field::get_title_by_name( 'missing', $fields ) );
	}

	public function test_get_title_by_name_searches_nested_fields(): void {
		$fields = [
			[
				'name' => 'group',
				'label' => 'Group',
				'fields' => [
					[ 'name' => 'inner', 'label' => 'Inner label' ],
				],
			],
		];

		$this->assertSame( 'Inner label', Field::get_title_by_name( 'inner', $fields ) );
	}

	public function test_get_title_by_field_returns_label_for_matching_field(): void {
		$field = [ 'name' => 'email', 'label' => 'Email' ];
		$fields = [ $field ];

		$this->assertSame( 'Email', Field::get_title_by_field( $field, $fields ) );
	}

	public function test_get_title_by_field_returns_empty_when_not_found(): void {
		$field = [ 'name' => 'email', 'label' => 'Email' ];
		$fields = [ [ 'name' => 'other', 'label' => 'Other' ] ];

		$this->assertSame( '', Field::get_title_by_field( $field, $fields ) );
	}

	public function test_get_title_by_name_uses_legend_of_radio_group(): void {
		$fields = [
			[
				'block_type' => 'radio-group',
				'fields' => [
					[ 'label' => 'Small', 'name' => 'size' ],
					[ 'label' => 'Large', 'name' => 'size' ],
				],
				'legend' => [ 'textContent' => 'Size' ],
			],
		];

		$this->assertSame( 'Size', Field::get_title_by_name( 'size', $fields ) );
	}

	public static function get_fields_with_html(): array {
		$html = '<img src=x onerror=alert(1)>';
		$input = [ 'block_type' => 'input', 'label' => $html, 'name' => 'a', 'type' => 'text' ];
		$textarea = [ 'block_type' => 'textarea', 'label' => $html, 'name' => 'a' ];
		$radio = [ 'block_type' => 'input', 'label' => $html, 'name' => 'a', 'type' => 'radio' ];
		$radio_group = [ 'block_type' => 'radio-group', 'fields' => [ $radio ], 'legend' => [ 'textContent' => $html ] ];
		$fieldset = [ 'block_type' => 'fieldset', 'legend' => [ 'textContent' => $html ] ];

		return [
			'fieldset' => [ $fieldset + [ 'fields' => [ $input ] ], $html ],
			'fieldset with array value' => [ $fieldset + [ 'fields' => [ $textarea ] ], [ 'k' => $html ] ],
			'fieldset with multiline value' => [ $fieldset + [ 'fields' => [ $textarea ] ], $html . \PHP_EOL . $html ],
			'input' => [ $input, $html ],
			'multiline value' => [ $textarea, $html . \PHP_EOL . $html ],
			'named fieldset with array value' => [ $fieldset + [ 'fields' => [ $textarea ], 'label' => $html, 'name' => 'n' ], [ 'k' => $html ] ],
			'radio group' => [ $radio_group, 'on' ],
			'radio group in fieldset' => [ $fieldset + [ 'fields' => [ $radio_group ] ], 'on' ],
		];
	}

	#[DataProvider( 'get_fields_with_html' )]
	public function test_get_output_escapes_html( array $field, array|string $value ): void {
		$output = Field::get_instance()->get_output( [ $field ], [ 'a' => $value ], 0, 'html' );

		$this->assertStringContainsString( '&lt;img', $output );
		$this->assertStringNotContainsString( '<img', $output );
	}

	public function test_get_output_does_not_escape_plain_text(): void {
		$field = [
			'block_type' => 'fieldset',
			'fields' => [
				[ 'block_type' => 'textarea', 'label' => 'Q&A', 'name' => 'a' ],
			],
			'legend' => [ 'textContent' => 'R&D' ],
		];

		$this->assertSame(
			// values are indented with non-breaking spaces
			"R&D:\n- Q&A:\n\u{00A0}\u{00A0}a & b\n\u{00A0}\u{00A0}c\n",
			Field::get_instance()->get_output( [ $field ], [ 'a' => 'a & b' . \PHP_EOL . 'c' ] )
		);
	}

	public static function get_changed_field_names(): array {
		return [
			'list to text' => [ 'foo', [ 'foo' => [ 'bar' ] ] ],
			'list to text list' => [ 'foo[][bar]', [ 'foo' => [ 'text' ] ] ],
			'text to list' => [ 'foo[]', [ 'foo' => 'text' ] ],
			'text to named key' => [ 'foo[bar]', [ 'foo' => 'text' ] ],
			'text to nested key' => [ 'foo[bar][baz]', [ 'foo' => [ 'bar' => 'text' ] ] ],
			'text to numeric key' => [ 'foo[0]', [ 'foo' => 'text' ] ],
			'text to numeric nested key' => [ 'foo[0][bar]', [ 'foo' => [ 'text' ] ] ],
			'text to repeated key' => [ 'foo[bar]', [ 'foo' => [ 'text' ] ] ],
		];
	}

	#[DataProvider( 'get_changed_field_names' )]
	public function test_get_output_ignores_values_of_another_structure( string $name, array $data ): void {
		$field = [ 'block_type' => 'input', 'label' => 'Foo', 'name' => $name, 'type' => 'text' ];

		foreach ( [ 'html', 'plain' ] as $format_type ) {
			$this->assertIsString( Field::get_instance()->get_output( [ $field ], $data, 0, $format_type ) );
		}
	}
}
