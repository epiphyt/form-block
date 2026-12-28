<?php
namespace epiphyt\Form_Block\Tests\form_data;

use Brain\Monkey\Functions;
use epiphyt\Form_Block\form_data\Data;
use epiphyt\Form_Block\form_data\Field;
use epiphyt\Form_Block\form_data\Validation;
use epiphyt\Form_Block\Form_Block;
use epiphyt\Form_Block\Tests\TestCase;
use epiphyt\Form_Block\util\Array_Operations;
use epiphyt\Form_Block\util\Text;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;

#[CoversClass( Validation::class )]
#[UsesClass( Array_Operations::class )]
#[UsesClass( Data::class )]
#[UsesClass( Field::class )]
#[UsesClass( Form_Block::class )]
#[UsesClass( Text::class )]
final class ValidationTest extends TestCase {
	public function test_get_instance_returns_singleton(): void {
		$this->assertSame( Validation::get_instance(), Validation::get_instance() );
	}

	public function test_get_system_field_names_contains_defaults(): void {
		$names = Validation::get_instance()->get_system_field_names();

		$this->assertContains( '_form_id', $names );
		$this->assertContains( '_wpnonce', $names );
		$this->assertContains( 'action', $names );
		$this->assertContains( '_town', $names );
	}

	public function test_get_errors_returns_empty_without_fields(): void {
		$this->assertSame( [], Validation::get_instance()->get_errors( [ 'x' => 'y' ], [] ) );
	}

	public function test_get_errors_returns_empty_for_valid_value(): void {
		$form_data = [
			'fields' => [
				[ 'name' => 'message', 'label' => 'Message', 'block_type' => 'input' ],
			],
		];

		$this->assertSame(
			[],
			Validation::get_instance()->get_errors( [ 'message' => 'clean value' ], $form_data )
		);
	}

	public function test_get_errors_detects_invalid_sanitized_value(): void {
		$form_data = [
			'fields' => [
				[ 'name' => 'message', 'label' => 'Message', 'block_type' => 'input' ],
			],
		];

		$errors = Validation::get_instance()->get_errors( [ 'message' => '<script>x</script>' ], $form_data );

		$this->assertArrayHasKey( 'message', $errors );
		$this->assertSame( 'Message', $errors['message']['field_title'] );
		$this->assertSame( 'block_type', $errors['message']['errors'][0]['type'] );
	}

	public function test_get_errors_detects_changed_disabled_value(): void {
		$form_data = [
			'fields' => [
				[ 'name' => 'fixed', 'label' => 'Fixed', 'disabled' => true, 'value' => 'expected' ],
			],
		];

		$errors = Validation::get_instance()->get_errors( [ 'fixed' => 'changed' ], $form_data );

		$this->assertArrayHasKey( 'fixed', $errors );
		$this->assertSame( 'disabled', $errors['fixed']['errors'][0]['type'] );
	}

	public static function get_groups(): array {
		return [
			'fieldset' => [ [ 'block_type' => 'fieldset', 'legend' => [ 'textContent' => 'Group' ] ], false ],
			'repeater' => [ [ 'block_type' => 'repeater', 'label' => 'Group' ], true ],
			'section' => [ [ 'block_type' => 'section', 'legend' => [ 'textContent' => 'Group' ] ], false ],
			'section with fieldset' => [
				[ 'block_type' => 'section', 'fields' => [ [ 'block_type' => 'fieldset' ] ] ],
				false,
			],
		];
	}

	#[DataProvider( 'get_groups' )]
	public function test_get_errors_detects_invalid_nested_values( array $group, bool $is_repeated ): void {
		$fields = [
			[ 'block_type' => 'input', 'label' => 'Price', 'name' => 'price', 'readonly' => 'readonly', 'value' => '100' ],
			[ 'block_type' => 'input', 'label' => 'Text', 'name' => '' ],
			[ 'block_type' => 'textarea', 'label' => 'Message', 'name' => 'message' ],
		];

		if ( isset( $group['fields'] ) ) {
			$group['fields'][0]['fields'] = $fields;
		}
		else {
			$group['fields'] = $fields;
		}

		$get_errors = static function( array $values ) use ( $group, $is_repeated ): array {
			if ( $is_repeated ) {
				$valid = [ 'message' => "a\nb", 'price' => '100', 'text' => 'clean' ];

				foreach ( $values as $name => $value ) {
					$values[ $name ] = [ $valid[ $name ], $value ];
				}
			}

			return \array_keys( Validation::get_instance()->get_errors( $values, [ 'fields' => [ $group ] ] ) );
		};

		$this->assertSame( [], $get_errors( [ 'message' => "a\nb", 'price' => '100', 'text' => 'clean' ] ) );
		$this->assertSame(
			[ 'price', 'text', 'message' ],
			$get_errors( [ 'message' => '<b>x</b>', 'price' => '1', 'text' => '<b>x</b>' ] )
		);
	}

	public function test_get_errors_ignores_disabled_radio_option_that_is_not_selected(): void {
		$form_data = [
			'fields' => [
				[
					'block_type' => 'radio-group',
					'fields' => [
						[ 'block_type' => 'input', 'disabled' => 'disabled', 'label' => 'Red', 'name' => 'color', 'type' => 'radio', 'value' => 'red' ],
						[ 'block_type' => 'input', 'label' => 'Blue', 'name' => 'color', 'type' => 'radio', 'value' => 'blue' ],
					],
				],
			],
		];

		$this->assertSame( [], Validation::get_instance()->get_errors( [ 'color' => 'blue' ], $form_data ) );
	}

	public function test_get_errors_uses_name_without_label(): void {
		$form_data = [ 'fields' => [ [ 'label' => '', 'name' => 'price', 'readonly' => 'readonly', 'value' => '100' ] ] ];
		$errors = Validation::get_instance()->get_errors( [ 'price' => '1' ], $form_data );

		$this->assertSame( 'price', $errors['price']['field_title'] );
	}

	public static function get_file_field_names(): array {
		return [
			'file field' => [ 'upload', true ],
			'file field in fieldset' => [ 'nested', true ],
			'file field with deprecated suffix' => [ 'upload-2', true ],
			'file field with multiple files' => [ 'multiple', true ],
			'system field' => [ 'action', false ],
			'text field' => [ 'message', false ],
			'unknown field' => [ 'unknown', false ],
		];
	}

	#[DataProvider( 'get_file_field_names' )]
	public function test_files_accepts_only_file_fields( string $name, bool $is_allowed ): void {
		Functions\when( 'get_option' )->justReturn( [
			'fields' => [
				[ 'label' => 'Message', 'name' => 'message', 'type' => 'text' ],
				[ 'label' => 'Upload', 'name' => 'upload', 'type' => 'file' ],
				[ 'label' => 'Multiple', 'name' => 'multiple[]', 'type' => 'file' ],
				[
					'fields' => [ [ 'label' => 'Nested', 'name' => 'nested', 'type' => 'file' ] ],
					'legend' => [ 'textContent' => 'Files' ],
				],
			],
		] );
		Functions\when( 'is_multisite' )->justReturn( false );
		Functions\when( 'wp_check_filetype_and_ext' )->justReturn( [ 'ext' => 'txt', 'type' => 'text/plain' ] );
		Functions\when( 'wp_convert_hr_to_bytes' )->justReturn( 1000 );
		Functions\when( 'wp_get_mime_types' )->justReturn( [ 'txt' => 'text/plain' ] );
		Functions\when( 'wp_max_upload_size' )->justReturn( 1000 );
		Functions\when( 'wp_send_json_error' )->alias( static function( array $data ): void {
			throw new \RuntimeException( $data['message'] );
		} );

		$_FILES = [
			$name => [
				'error' => 0,
				'name' => 'a.txt',
				'size' => 1,
				'tmp_name' => '/tmp/a',
				'type' => 'text/plain',
			],
		];

		if ( ! $is_allowed ) {
			$this->expectException( \RuntimeException::class );
			$this->expectExceptionMessage( 'The following field is not allowed' );
		}

		$this->assertSame( $name, Validation::get_instance()->files()[0]['field_name'] );
	}

	public static function get_field_sizes(): array {
		return [
			'long text' => [ [ 'message' => \str_repeat( 'a', 500000 ) ], true ],
			'too long text' => [ [ 'message' => \str_repeat( 'a', \MB_IN_BYTES ) ], false ],
			'too many values' => [ [ 'message' => \array_fill( 0, 200000, 'abcdef' ) ], false ],
		];
	}

	#[DataProvider( 'get_field_sizes' )]
	public function test_validate_fields_size_rejects_too_much_data( array $data, bool $is_allowed ): void {
		Functions\when( 'wp_send_json_error' )->alias( static function( array $data ): void {
			throw new \RuntimeException( $data['message'] );
		} );
		$_POST = $data;

		if ( ! $is_allowed ) {
			$this->expectException( \RuntimeException::class );
			$this->expectExceptionMessage( 'The submitted data is too big.' );
		}

		Validation::validate_fields_size();

		$this->assertSame( $data, $_POST );
	}

	public static function get_option_values(): array {
		$select = [
			'block_type' => 'select',
			'label' => 'Topic',
			'name' => 'topic',
			'options' => [ [ 'value' => 'Q&A  first' ], [ 'label' => 'Second', 'value' => '2' ] ],
		];
		$multiple = [ 'name' => 'topic[]' ] + $select;
		$radio = [ 'block_type' => 'input', 'label' => 'Yes', 'name' => 'topic', 'type' => 'radio', 'value' => 'yes' ];
		$radio_without_value = [ 'block_type' => 'input', 'label' => 'No', 'name' => 'topic', 'type' => 'radio' ];
		$group = [ 'block_type' => 'radio-group', 'fields' => [ $radio, $radio_without_value ], 'legend' => [ 'textContent' => 'Choice' ] ];

		return [
			'multiple select with all options' => [ $multiple, [ 'Q&A first', '2' ], true ],
			'multiple select with unknown option' => [ $multiple, [ '2', 'x' ], false ],
			'radio group' => [ $group, 'yes', true ],
			'radio group in fieldset' => [ [ 'block_type' => 'fieldset', 'fields' => [ $group ] ], 'x', false ],
			'radio group with list' => [ $group, [ [ 'yes' ] ], false ],
			'radio group with unknown option' => [ $group, 'x', false ],
			'radio group with percent-encoded suffix' => [ $group, 'yes%41', false ],
			'radio group without value' => [ $group, 'on', true ],
			'select' => [ $select, '2', true ],
			'select in repeater' => [ [ 'block_type' => 'repeater', 'fields' => [ $select ] ], [ '2', 'Q&A first' ], true ],
			'select in repeater with unknown option' => [ [ 'block_type' => 'repeater', 'fields' => [ $select ] ], [ '2', 'x' ], false ],
			'select with collapsed whitespace' => [ $select, 'Q&A first', true ],
			'select with label of option' => [ $select, 'Second', false ],
			'select with unknown option' => [ $select, 'x', false ],
			'select without known options' => [ [ 'block_type' => 'select', 'label' => 'Topic', 'name' => 'topic' ], 'x', true ],
		];
	}

	#[DataProvider( 'get_option_values' )]
	public function test_get_errors_detects_unknown_options( array $field, array|string $value, bool $is_valid ): void {
		$errors = Validation::get_instance()->get_errors( [ 'topic' => $value ], [ 'fields' => [ $field ] ] );

		$this->assertSame( $is_valid ? [] : [ 'topic' ], \array_keys( $errors ) );
	}

	public static function get_whitespace_values(): array {
		return [
			'line break' => [ "Jane\nDoe", false ],
			'list with repeated spaces' => [ [ 'Jane  Doe', 'x' ], true ],
			'list with tag' => [ [ 'Jane  Doe', '<b>x</b>' ], false ],
			'nested list' => [ [ [ 'Jane  Doe' ] ], false ],
			'repeated spaces' => [ 'Jane  Doe', true ],
			'repeated spaces with tag' => [ 'Jane  <b>Doe</b>', false ],
			'tab' => [ "Jane\tDoe", true ],
		];
	}

	#[DataProvider( 'get_whitespace_values' )]
	public function test_get_errors_accepts_repeated_spaces( array|string $value, bool $is_valid ): void {
		$form_data = [ 'fields' => [ [ 'block_type' => 'input', 'label' => 'Name', 'name' => 'name' ] ] ];

		$this->assertSame( $is_valid ? [] : [ 'name' ], \array_keys( Validation::get_instance()->get_errors( [ 'name' => $value ], $form_data ) ) );
	}

	public function test_fields_keeps_percent_encoded_characters(): void {
		$url = 'https://example.com/m%C3%BCnchen/plan.pdf';
		$_POST = [ 'list' => [ $url ], 'message' => "a\n" . $url, 'website' => $url ];

		Functions\when( 'get_option' )->justReturn( [
			'fields' => [
				[ 'block_type' => 'input', 'label' => 'List', 'name' => 'list[]' ],
				[ 'block_type' => 'textarea', 'label' => 'Message', 'name' => 'message' ],
				[ 'block_type' => 'input', 'label' => 'Website', 'name' => 'website', 'type' => 'url' ],
			],
		] );

		$this->assertSame( $_POST, Validation::get_instance()->fields() );
	}

	public function test_fields_keeps_values_with_numeric_keys(): void {
		$_POST = [ 'custom' => [ 1 => [ 'name' => 'Jane' ] ], 'list' => [ 'a', 'b' ] ];

		Functions\when( 'get_option' )->justReturn( [
			'fields' => [
				[ 'block_type' => 'input', 'label' => 'Name', 'name' => 'custom[1][name]' ],
				[ 'block_type' => 'input', 'label' => 'List', 'name' => 'list[]' ],
			],
		] );

		$this->assertSame( $_POST, Validation::get_instance()->fields() );
	}

	public static function get_accepted_files(): array {
		return [
			'different extension of same type' => [ '.jpg', 'a.jpeg', 'image/jpeg', 'upload', true ],
			'extension' => [ '.pdf, .JPG', 'a.jpg', 'image/jpeg', 'upload', true ],
			'mime type' => [ 'application/pdf', 'a.pdf', 'application/pdf', 'upload', true ],
			'no restriction' => [ '', 'a.txt', 'text/plain', 'upload', true ],
			'other extension' => [ '.pdf,.jpg', 'a.txt', 'text/plain', 'upload', false ],
			'other mime type' => [ 'application/pdf', 'a.txt', 'text/plain', 'upload', false ],
			'other mime type with deprecated suffix' => [ 'application/pdf', 'a.txt', 'text/plain', 'upload-2', false ],
			'other wildcard' => [ 'image/*', 'a.txt', 'text/plain', 'upload', false ],
			'wildcard' => [ 'image/*', 'a.jpg', 'image/jpeg', 'upload', true ],
		];
	}

	#[DataProvider( 'get_accepted_files' )]
	public function test_files_validates_accepted_types( string $accept, string $filename, string $type, string $name, bool $is_accepted ): void {
		Functions\when( 'get_option' )->justReturn( [
			'fields' => [
				[
					'fields' => [ [ 'accept' => $accept, 'label' => 'Upload', 'name' => 'upload[]', 'type' => 'file' ] ],
					'legend' => [ 'textContent' => 'Files' ],
				],
			],
		] );
		Functions\when( 'is_multisite' )->justReturn( false );
		Functions\when( 'wp_check_filetype' )->alias( static fn( string $filename ): array => [
			'type' => [ 'jpg' => 'image/jpeg', 'pdf' => 'application/pdf' ][ \pathinfo( $filename, \PATHINFO_EXTENSION ) ] ?? false,
		] );
		Functions\when( 'wp_check_filetype_and_ext' )->justReturn( [ 'ext' => 'x', 'type' => $type ] );
		Functions\when( 'wp_convert_hr_to_bytes' )->justReturn( 1000 );
		Functions\when( 'wp_get_mime_types' )->justReturn( [] );
		Functions\when( 'wp_max_upload_size' )->justReturn( 1000 );
		Functions\when( 'wp_send_json_error' )->alias( static function( array $data ): void {
			throw new \RuntimeException( $data['message'] );
		} );

		$_FILES = [
			$name => [
				'error' => [ 0 ],
				'name' => [ $filename ],
				'size' => [ 1 ],
				'tmp_name' => [ '/tmp/a' ],
				'type' => [ $type ],
			],
		];

		if ( ! $is_accepted ) {
			$this->expectException( \RuntimeException::class );
			$this->expectExceptionMessage( 'The uploaded file type is not supported.' );
		}

		$this->assertSame( $filename, Validation::get_instance()->files()[0]['name'] );
	}
}
