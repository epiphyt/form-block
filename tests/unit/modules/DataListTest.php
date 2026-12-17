<?php
namespace epiphyt\Form_Block\Tests\modules;

use epiphyt\Form_Block\modules\Data_List;
use epiphyt\Form_Block\Tests\TestCase;
use epiphyt\Form_Block\util\HTML_Tag_Processor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;

#[CoversClass( Data_List::class )]
#[UsesClass( HTML_Tag_Processor::class )]
final class DataListTest extends TestCase {
	public function test_get_options_splits_lines_and_skips_empty_and_duplicate_ones(): void {
		$this->assertSame(
			[ '69181 Leimen', 'Ålesund', '0', 'Nußloch' ],
			Data_List::get_options( " 69181 Leimen \r\n\r\nÅlesund\n0\rNußloch\n69181 Leimen\n" )
		);
	}

	public function test_get_options_ignores_invalid_data(): void {
		$this->assertSame( [], Data_List::get_options( null ) );
		$this->assertSame( [], Data_List::get_options( [ 'a' ] ) );
	}

	public function test_set_markup_adds_data_list_after_input(): void {
		$this->assertSame(
			'<div class="wp-block-form-block-input"><input list="id-city-1-list" id="id-city-1" type="text" name="city"/><datalist id="id-city-1-list"><option value="Leimen"></option><option value="Nußloch"></option></datalist><label><span class="form-block__label-content">City</span></label></div>',
			Data_List::set_markup( self::get_input( 'text' ), self::get_block( "Leimen\nNußloch" ) )
		);
	}

	public function test_set_markup_escapes_options(): void {
		$output = Data_List::set_markup( self::get_input( 'text' ), self::get_block( '"><script>alert(1)</script>' ) );

		$this->assertStringContainsString( '<option value="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;"></option>', $output );
		$this->assertStringNotContainsString( '<script>', $output );
	}

	public function test_set_markup_ignores_empty_data_list(): void {
		$content = self::get_input( 'text' );

		$this->assertSame( $content, Data_List::set_markup( $content, [ 'attrs' => [] ] ) );
		$this->assertSame( $content, Data_List::set_markup( $content, self::get_block( " \n " ) ) );
	}

	/**
	 * @return	array<string, array{0: string}> Unsupported input types
	 */
	public static function provide_unsupported_types(): array {
		return [
			'checkbox' => [ 'checkbox' ],
			'custom date' => [ 'date-custom' ],
			'hidden' => [ 'hidden' ],
			'password' => [ 'password' ],
		];
	}

	#[DataProvider( 'provide_unsupported_types' )]
	public function test_set_markup_ignores_unsupported_types( string $type ): void {
		$content = self::get_input( $type );

		$this->assertSame( $content, Data_List::set_markup( $content, self::get_block( 'Leimen' ) ) );
	}

	/**
	 * Get a parsed block with a data list.
	 *
	 * @param	string	$data_list Data list
	 * @return	array{attrs: array{dataList: string}} Parsed block
	 */
	private static function get_block( string $data_list ): array {
		return [ 'attrs' => [ 'dataList' => $data_list ] ];
	}

	/**
	 * Get the markup of an input block.
	 *
	 * @param	string	$type Input type
	 * @return	string Block markup
	 */
	private static function get_input( string $type ): string {
		return '<div class="wp-block-form-block-input"><input id="id-city-1" type="' . $type . '" name="city"/><label><span class="form-block__label-content">City</span></label></div>';
	}
}
