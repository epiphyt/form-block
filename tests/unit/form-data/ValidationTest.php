<?php
namespace epiphyt\Form_Block\Tests\form_data;

use Brain\Monkey\Functions;
use epiphyt\Form_Block\form_data\Data;
use epiphyt\Form_Block\form_data\Field;
use epiphyt\Form_Block\form_data\Validation;
use epiphyt\Form_Block\Form_Block;
use epiphyt\Form_Block\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;

#[CoversClass( Validation::class )]
#[UsesClass( Data::class )]
#[UsesClass( Field::class )]
#[UsesClass( Form_Block::class )]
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
	public function test_fields_rejects_too_much_data( array $data, bool $is_allowed ): void {
		Functions\when( 'get_option' )->justReturn( [ 'fields' => [ [ 'label' => 'Message', 'name' => 'message' ] ] ] );
		Functions\when( 'wp_send_json_error' )->alias( static function( array $data ): void {
			throw new \RuntimeException( $data['message'] );
		} );
		$_POST = $data;

		if ( ! $is_allowed ) {
			$this->expectException( \RuntimeException::class );
			$this->expectExceptionMessage( 'The submitted data is too big.' );
		}

		$this->assertSame( $data, Validation::get_instance()->fields() );
	}
}
