<?php
namespace epiphyt\Form_Block\Tests\submissions;

use Brain\Monkey\Functions;
use epiphyt\Form_Block\form_data\Data;
use epiphyt\Form_Block\form_data\Field;
use epiphyt\Form_Block\submissions\Submission;
use epiphyt\Form_Block\submissions\Submission_Handler;
use epiphyt\Form_Block\submissions\Submission_List_Table;
use epiphyt\Form_Block\util\Text;
use epiphyt\Form_Block\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;

require_once \dirname( __DIR__, 3 ) . '/vendor/roots/wordpress-no-content/wp-admin/includes/class-wp-list-table.php';

#[CoversClass( Submission_List_Table::class )]
#[UsesClass( Data::class )]
#[UsesClass( Field::class )]
#[UsesClass( Submission::class )]
#[UsesClass( Submission_Handler::class )]
#[UsesClass( Text::class )]
final class SubmissionListTableTest extends TestCase {
	public function test_column_default_escapes_form_id(): void {
		Functions\when( 'get_option' )->justReturn( [ 'fields' => [] ] );
		Functions\when( 'wp_kses_post' )->returnArg();

		// the parent constructor requires a screen
		$table = ( new \ReflectionClass( Submission_List_Table::class ) )->newInstanceWithoutConstructor();
		$output = $table->column_default(
			[
				'data' => [ 'fields' => [ 'a' => 'b' ], 'files' => [ '<dt>File</dt>' ], 'raw' => [ '_POST' => [] ] ],
				'id' => 'x" onmouseover="alert(1)/0',
			],
			'data'
		);

		$this->assertStringContainsString( 'id="x&quot; onmouseover=&quot;alert(1)/0-fields"', $output );
		$this->assertStringNotContainsString( '" onmouseover="', $output );
	}

	public function test_submissions_are_sorted_by_localized_dates(): void {
		$submissions = [];

		foreach ( [ '2026-03-01', '2026-12-24', '2026-10-02' ] as $date ) {
			$submission = ( new \ReflectionClass( Submission::class ) )->newInstanceWithoutConstructor();
			( new \ReflectionProperty( Submission::class, 'date' ) )->setValue( $submission, new \DateTimeImmutable( $date ) );
			$submissions[] = $submission;
		}

		Functions\when( 'get_option' )->alias( static fn( string $name, $default = false ) => [
			'date_format' => 'j. F Y',
			'form_block_form_ids' => [ 'form-1' => [ 1 ] ],
			'form_block_submissions_form-1' => $submissions,
		][ $name ] ?? $default );
		Functions\when( 'wp_date' )->alias( static fn( string $format, int $timestamp ): string => $format === 'U' ? (string) $timestamp : [ 3 => '1. März 2026', 10 => '2. Oktober 2026', 12 => '24. Dezember 2026' ][ (int) \date( 'n', $timestamp ) ] );

		$data = ( new \ReflectionMethod( Submission_List_Table::class, 'get_data' ) )->invoke( null );
		\usort( $data, ( new \ReflectionMethod( Submission_List_Table::class, 'sort_items' ) )->getClosure() );

		$this->assertSame( [ '24. Dezember 2026', '2. Oktober 2026', '1. März 2026' ], \array_column( $data, 'date' ) );
	}

	public function test_column_default_displays_broken_submissions(): void {
		Functions\when( 'get_option' )->justReturn( [ 'fields' => [ [ 'label' => 'A', 'name' => 'a' ] ] ] );
		\Brain\Monkey\Filters\expectApplied( 'form_block_output_field_omit' )->andReturnUsing( static function(): void {
			throw new \TypeError( 'Broken' );
		} );

		$table = ( new \ReflectionClass( Submission_List_Table::class ) )->newInstanceWithoutConstructor();
		$output = $table->column_default(
			[
				'data' => [ 'fields' => [ 'a' => 'b' ], 'raw' => [ '_POST' => [] ] ],
				'id' => 'x/0',
			],
			'data'
		);

		$this->assertStringContainsString( 'The submitted fields cannot be displayed.', $output );
	}
}
