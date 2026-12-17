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
}
