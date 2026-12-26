<?php
namespace epiphyt\Form_Block\Tests\submissions;

use Brain\Monkey\Functions;
use epiphyt\Form_Block\form_data\Data;
use epiphyt\Form_Block\form_data\File;
use epiphyt\Form_Block\submissions\Submission;
use epiphyt\Form_Block\submissions\Submission_Handler;
use epiphyt\Form_Block\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;

#[CoversClass( Submission_Handler::class )]
#[UsesClass( Data::class )]
#[UsesClass( File::class )]
#[UsesClass( Submission::class )]
final class SubmissionHandlerTest extends TestCase {
	private function make_submission(): Submission {
		Functions\when( 'wp_timezone' )->justReturn( new \DateTimeZone( 'UTC' ) );

		return new Submission( 'form-1', [ 'fields' => [], 'files' => [], 'files_local' => [] ] );
	}

	private function stub_options( array $form_ids, array $submissions ): void {
		Functions\when( 'get_option' )->alias( static function( $key, $default = false ) use ( $form_ids, $submissions ) {
			if ( $key === 'form_block_form_ids' ) {
				return $form_ids;
			}

			if ( \str_starts_with( $key, Submission_Handler::OPTION_KEY_PREFIX . '_' ) ) {
				$form_id = \substr( $key, \strlen( Submission_Handler::OPTION_KEY_PREFIX . '_' ) );

				return $submissions[ $form_id ] ?? [];
			}

			return $default;
		} );
	}

	public function test_get_submissions_returns_form_submissions(): void {
		$first = $this->make_submission();
		$second = $this->make_submission();
		$this->stub_options(
			[ 'form-1' => [ 1 ] ],
			[ 'form-1' => [ $first, $second ] ]
		);

		$this->assertSame( [ $first, $second ], Submission_Handler::get_submissions( 'form-1' ) );
	}

	public function test_get_submissions_returns_empty_for_form_without_data(): void {
		$this->stub_options( [ 'form-1' => [ 1 ] ], [] );

		$this->assertSame( [], Submission_Handler::get_submissions( 'form-1' ) );
	}

	public function test_get_submission_returns_single_entry(): void {
		$first = $this->make_submission();
		$second = $this->make_submission();
		$this->stub_options(
			[ 'form-1' => [ 1 ] ],
			[ 'form-1' => [ $first, $second ] ]
		);

		$this->assertSame( $second, Submission_Handler::get_submission( 'form-1', 1 ) );
	}

	private function stub_stored_options( array $options ): \ArrayObject {
		$stored = new \ArrayObject( $options );

		Functions\when( 'get_option' )->alias( static fn( string $name, $default = false ) => $stored[ $name ] ?? $default );
		Functions\when( 'delete_option' )->alias( static function( string $name ) use ( $stored ): bool {
			unset( $stored[ $name ] );

			return true;
		} );
		Functions\when( 'update_option' )->alias( static function( string $name, $value ) use ( $stored ): bool {
			$stored[ $name ] = $value;

			return true;
		} );

		return $stored;
	}

	public function test_cleanup_deletes_files_of_expired_submissions(): void {
		Functions\when( 'wp_timezone' )->justReturn( new \DateTimeZone( 'UTC' ) );

		$submissions = [];

		foreach ( [ 'expired' => '-31 days', 'recent' => '-29 days' ] as $hash => $date ) {
			$submission = new Submission( 'form-1', [
				'fields' => [],
				'files' => [],
				'files_local' => [ [ 'hash' => $hash, 'path' => '/' . $hash . '.bin' ] ],
			] );
			( new \ReflectionProperty( Submission::class, 'date' ) )->setValue( $submission, new \DateTimeImmutable( $date ) );
			$submissions[] = $submission;
		}

		$stored = $this->stub_stored_options( [
			'form_block_form_ids' => [ 'form-1' => [ 1 ] ],
			'form_block_local_file_map' => [ 'expired' => [], 'recent' => [] ],
			'form_block_submissions_form-1' => $submissions,
		] );
		$GLOBALS['wp_filesystem'] = new class() {
			public array $deleted = [];

			public function delete( string $path ): bool {
				$this->deleted[] = $path;

				return true;
			}
		};

		Submission_Handler::cleanup();

		$deleted = $GLOBALS['wp_filesystem']->deleted;
		unset( $GLOBALS['wp_filesystem'] );

		$this->assertSame( [ '/expired.bin' ], $deleted );
		$this->assertSame( [ 'recent' => [] ], $stored['form_block_local_file_map'] );
		$this->assertSame( [ $submissions[1] ], \array_values( $stored['form_block_submissions_form-1'] ) );
	}

	public function test_delete_submission_keeps_keys_of_remaining_submissions(): void {
		$submissions = [ $this->make_submission(), $this->make_submission(), $this->make_submission() ];
		$stored = $this->stub_stored_options( [
			'form_block_form_ids' => [ 'form-1' => [ 1 ] ],
			'form_block_submissions_form-1' => $submissions,
		] );

		$this->assertTrue( Submission_Handler::delete_submission( 'form-1', 0 ) );
		$this->assertTrue( Submission_Handler::delete_submission( 'form-1', 1 ) );
		$this->assertSame( [ 2 => $submissions[2] ], $stored['form_block_submissions_form-1'] );
	}

	public static function get_memory_limits(): array {
		return [
			'enough memory' => [ 1024 ** 3, true ],
			'too many stored submissions' => [ 200 * 1024 ** 2, false ],
			'unlimited' => [ -1, true ],
		];
	}

	#[DataProvider( 'get_memory_limits' )]
	public function test_create_submission_does_not_exceed_memory_limit( int $memory_limit, bool $is_stored ): void {
		$stored = $this->stub_stored_options( [
			'form_block_form_ids' => [ 'form-1' => [ 1 ] ],
		] );
		Functions\when( 'wp_convert_hr_to_bytes' )->justReturn( $memory_limit );
		Functions\when( 'wp_timezone' )->justReturn( new \DateTimeZone( 'UTC' ) );
		$GLOBALS['wpdb'] = new class() {
			public string $options = 'wp_options';

			public function get_var(): string {
				return (string) ( 30 * 1024 ** 2 );
			}

			public function prepare( string $query ): string {
				return $query;
			}
		};

		if ( ! $is_stored ) {
			Functions\expect( 'set_transient' )->once()->with( Submission_Handler::STORAGE_FULL_TRANSIENT, true, \WEEK_IN_SECONDS );
			\Brain\Monkey\Actions\expectDone( 'form_block_submission_storage_full' )->once();
		}

		$success = Submission_Handler::create_submission( 'form-1', [ 'a' => 'b' ], [ 'local' => [], 'validated' => [] ] );
		unset( $GLOBALS['wpdb'] );

		$this->assertSame( $is_stored, $success );
		$this->assertSame( $is_stored, isset( $stored['form_block_submissions_form-1'] ) );
	}
}
