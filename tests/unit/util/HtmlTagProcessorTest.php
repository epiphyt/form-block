<?php
namespace epiphyt\Form_Block\Tests\util;

use epiphyt\Form_Block\Tests\TestCase;
use epiphyt\Form_Block\util\HTML_Tag_Processor;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass( HTML_Tag_Processor::class )]
final class HtmlTagProcessorTest extends TestCase {
	public function test_get_text_content_returns_decoded_text_of_nested_elements(): void {
		$processor = new HTML_Tag_Processor( '<span class="a">One &amp; <span>two</span> <b>three</b></span><span>four</span>' );
		$processor->next_tag( 'span' );

		$this->assertSame( 'One & two three', $processor->get_text_content() );
	}

	public function test_get_text_content_returns_empty_string_for_void_element(): void {
		$processor = new HTML_Tag_Processor( '<input/>text' );
		$processor->next_tag();

		$this->assertSame( '', $processor->get_text_content() );
	}

	public function test_replace_element_replaces_element_with_nested_elements(): void {
		$processor = new HTML_Tag_Processor( '<div><label>A <label>B</label></label><span>C</span></div>' );
		$processor->next_tag( 'label' );

		$this->assertTrue( $processor->replace_element( '<b>new</b>' ) );
		$this->assertSame( '<div><b>new</b><span>C</span></div>', $processor->get_updated_html() );
	}

	public function test_replace_element_replaces_void_element(): void {
		$processor = new HTML_Tag_Processor( '<div><input type="text"><label>A</label></div>' );
		$processor->next_tag( 'input' );
		$processor->replace_element( '<fieldset></fieldset>' );
		$processor->next_tag( 'label' );
		$processor->replace_element();

		$this->assertSame( '<div><fieldset></fieldset></div>', $processor->get_updated_html() );
	}

	public function test_replace_element_keeps_unclosed_element(): void {
		$html = '<div><label>A</div>';
		$processor = new HTML_Tag_Processor( $html );
		$processor->next_tag( 'label' );

		$this->assertFalse( $processor->replace_element() );
		$this->assertSame( $html, $processor->get_updated_html() );
	}

	public function test_insert_after_tag_inserts_html(): void {
		$processor = new HTML_Tag_Processor( '<p><input><b>A</b></p>' );
		$processor->next_tag( 'input' );
		$processor->set_attribute( 'id', 'a' );

		$this->assertTrue( $processor->insert_after_tag( '<i>B</i>' ) );
		$this->assertSame( '<p><input id="a"><i>B</i><b>A</b></p>', $processor->get_updated_html() );
	}

	public function test_insert_after_tag_requires_matched_tag(): void {
		$processor = new HTML_Tag_Processor( '<p></p>' );

		$this->assertFalse( $processor->insert_after_tag( '<i>B</i>' ) );
	}
}
