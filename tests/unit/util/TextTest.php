<?php
namespace epiphyt\Form_Block\Tests\util;

use epiphyt\Form_Block\Tests\TestCase;
use epiphyt\Form_Block\util\Text;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass( Text::class )]
final class TextTest extends TestCase {
	public function test_sanitize_keeps_percent_encoded_characters(): void {
		$this->assertSame( 'https://example.com/m%C3%BCnchen 100%', Text::sanitize( " https://example.com/m%C3%BCnchen\n100% " ) );
	}

	public function test_sanitize_multiline_keeps_percent_encoded_characters_and_newlines(): void {
		$this->assertSame( "a\nm%C3%BCnchen", Text::sanitize_multiline( "a\nm%C3%BCnchen" ) );
	}

	public function test_sanitize_removes_tags(): void {
		$this->assertSame( 'a%3Cb%3E', Text::sanitize( '<b>a</b>%3Cb%3E' ) );
	}

	public function test_sanitize_returns_empty_string_for_lists(): void {
		$this->assertSame( '', Text::sanitize( [ 'a' ] ) );
		$this->assertSame( '', Text::sanitize_multiline( [ 'a' ] ) );
	}
}
