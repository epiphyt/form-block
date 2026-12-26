<?php
namespace epiphyt\Form_Block\Tests\submissions;

use Brain\Monkey\Functions;
use epiphyt\Form_Block\form_data\Data;
use epiphyt\Form_Block\form_data\Field;
use epiphyt\Form_Block\submissions\Submission_List_Table;
use epiphyt\Form_Block\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;

require_once \dirname( __DIR__, 3 ) . '/vendor/roots/wordpress-no-content/wp-admin/includes/class-wp-list-table.php';

#[CoversClass( Submission_List_Table::class )]
#[UsesClass( Data::class )]
#[UsesClass( Field::class )]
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
