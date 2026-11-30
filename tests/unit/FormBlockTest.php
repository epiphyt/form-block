<?php
namespace epiphyt\Form_Block\Tests;

use Brain\Monkey\Functions;
use epiphyt\Form_Block\form_data\Field;
use epiphyt\Form_Block\Form_Block;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;

#[CoversClass( Form_Block::class )]
#[UsesClass( Field::class )]
final class FormBlockTest extends TestCase {
	public function test_get_instance_returns_singleton(): void {
		$this->assertSame( Form_Block::get_instance(), Form_Block::get_instance() );
	}

	public function test_get_unique_block_name_attribute_is_deprecated(): void {
		Functions\expect( '_doing_it_wrong' )->twice();
		$block = Form_Block::get_instance();
		$block->reset_block_name_attributes();

		$this->assertSame( 'email', $block->get_unique_block_name_attribute( 'email' ) );
	}

	public function test_get_unique_block_name_attribute_appends_suffix_on_collision(): void {
		Functions\when( '_doing_it_wrong' )->justReturn();
		$block = Form_Block::get_instance();
		$block->reset_block_name_attributes();

		$block->get_unique_block_name_attribute( 'email' );

		$this->assertSame( 'email-2', $block->get_unique_block_name_attribute( 'email' ) );
	}

	public function test_get_unique_block_name_attribute_non_unique_mode_keeps_name(): void {
		Functions\when( '_doing_it_wrong' )->justReturn();
		$block = Form_Block::get_instance();
		$block->reset_block_name_attributes();

		$block->get_unique_block_name_attribute( 'email', 'non-unique' );

		$this->assertSame( 'email', $block->get_unique_block_name_attribute( 'email', 'non-unique' ) );
	}

	public function test_reset_block_name_attributes_clears_collisions(): void {
		Functions\when( '_doing_it_wrong' )->justReturn();
		$block = Form_Block::get_instance();
		$block->reset_block_name_attributes();
		$block->get_unique_block_name_attribute( 'email' );
		$block->reset_block_name_attributes();

		$this->assertSame( 'email', $block->get_unique_block_name_attribute( 'email' ) );
	}

	public function test_get_block_name_attribute_uses_name(): void {
		$this->assertSame( 'field', Form_Block::get_instance()->get_block_name_attribute( [ 'attrs' => [ 'name' => 'field' ] ] ) );
	}

	public function test_get_block_name_attribute_falls_back_to_label(): void {
		$this->assertSame( 'my-label', Form_Block::get_instance()->get_block_name_attribute( [ 'attrs' => [ 'label' => 'My Label' ] ] ) );
	}

	public function test_get_block_name_attribute_defaults_to_unknown(): void {
		$this->assertSame( 'unknown', Form_Block::get_instance()->get_block_name_attribute( [ 'attrs' => [] ] ) );
	}

	public function test_get_block_name_attribute_wraps_field_only_data(): void {
		$this->assertSame( 'field', Form_Block::get_instance()->get_block_name_attribute( [ 'name' => 'field' ] ) );
	}

	public function test_get_block_name_attribute_keeps_duplicate_names(): void {
		$block = Form_Block::get_instance();
		$block->get_block_name_attribute( [ 'name' => 'email' ] );

		$this->assertSame( 'email', $block->get_block_name_attribute( [ 'name' => 'email' ] ) );
	}

	public function test_get_block_name_attribute_uniqueness_argument_is_deprecated(): void {
		Functions\expect( '_deprecated_argument' )->twice();
		Functions\when( '_doing_it_wrong' )->justReturn();
		$block = Form_Block::get_instance();
		$block->reset_block_name_attributes();
		$block->get_block_name_attribute( [ 'name' => 'email' ], 'unique' );

		$this->assertSame( 'email-2', $block->get_block_name_attribute( [ 'name' => 'email' ], 'unique' ) );
	}

	public function test_add_attributes_uses_unique_prefixed_id(): void {
		Functions\expect( 'wp_unique_prefixed_id' )->once()->with( 'id-email-' )->andReturn( 'id-email-1' );
		$content = '<div class="wp-block-form-block-input"><label><span class="form-block__label-content">Email</span></label><input type="email" name="email" /></div>';

		$output = Form_Block::get_instance()->add_attributes( $content, [
			'attrs' => [],
			'blockName' => 'form-block/input',
		] );

		$this->assertStringContainsString( 'id="id-email-1"', $output );
		$this->assertStringContainsString( 'for="id-email-1"', $output );
		$this->assertStringContainsString( 'name="email"', $output );
	}

	public function test_set_allow_tags_ignores_non_post_context(): void {
		$tags = [ 'existing' => true ];

		$this->assertSame( $tags, Form_Block::get_instance()->set_allow_tags( $tags, 'comment' ) );
	}

	public function test_set_allow_tags_adds_form_tags_for_post_context(): void {
		$tags = Form_Block::get_instance()->set_allow_tags( [], 'post' );

		$this->assertArrayHasKey( 'form', $tags );
		$this->assertArrayHasKey( 'input', $tags );
		$this->assertArrayHasKey( 'select', $tags );
		$this->assertArrayHasKey( 'textarea', $tags );
	}

	public function test_set_allow_tags_allows_aria_attributes(): void {
		$tags = Form_Block::get_instance()->set_allow_tags( [], 'post' );

		foreach ( [ 'form', 'input', 'label', 'option', 'select', 'span', 'textarea' ] as $tag ) {
			$this->assertArrayHasKey( 'aria-describedby', $tags[ $tag ], $tag );
			$this->assertArrayHasKey( 'aria-hidden', $tags[ $tag ], $tag );
			$this->assertArrayHasKey( 'aria-invalid', $tags[ $tag ], $tag );
			$this->assertArrayHasKey( 'aria-label', $tags[ $tag ], $tag );
			$this->assertArrayHasKey( 'aria-labelledby', $tags[ $tag ], $tag );
			$this->assertArrayHasKey( 'aria-required', $tags[ $tag ], $tag );
			$this->assertArrayHasKey( 'role', $tags[ $tag ], $tag );
		}
	}

	public function test_set_allow_tags_keeps_element_specific_attributes(): void {
		$tags = Form_Block::get_instance()->set_allow_tags( [], 'post' );

		$this->assertArrayHasKey( 'enctype', $tags['form'] );
		$this->assertArrayHasKey( 'required', $tags['input'] );
		$this->assertArrayHasKey( 'for', $tags['label'] );
		// the select block uses the label attribute for custom option labels
		$this->assertArrayHasKey( 'label', $tags['option'] );
		$this->assertArrayHasKey( 'multiple', $tags['select'] );
		$this->assertArrayHasKey( 'rows', $tags['textarea'] );
	}

	public function test_set_allow_tags_keeps_global_attributes_of_other_tags(): void {
		$tags = Form_Block::get_instance()->set_allow_tags( [ 'p' => [ 'class' => true ] ], 'post' );

		$this->assertSame( [ 'class' => true ], $tags['p'] );
	}

	public function test_get_maximum_upload_size_returns_server_limit_when_unset(): void {
		Functions\when( 'get_option' )->justReturn( Form_Block::MAX_INT );
		Functions\when( 'wp_max_upload_size' )->justReturn( 1000 );

		$this->assertSame( 1000, Form_Block::get_instance()->get_maximum_upload_size() );
	}

	public function test_get_maximum_upload_size_converts_mib_to_bytes(): void {
		Functions\when( 'get_option' )->justReturn( '5' );
		Functions\when( 'wp_max_upload_size' )->justReturn( 100 * 1024 * 1024 );

		$this->assertSame( 5 * 1024 * 1024, Form_Block::get_instance()->get_maximum_upload_size() );
	}

	public function test_get_current_request_url_builds_from_request_uri(): void {
		$_SERVER['REQUEST_URI'] = '/contact';
		Functions\when( 'home_url' )->alias( static function( $path = '', $scheme = null ) {
			return $scheme === 'relative' ? '' : 'https://example.org' . $path;
		} );

		$this->assertSame( 'https://example.org/contact', Form_Block::get_instance()->get_current_request_url() );

		unset( $_SERVER['REQUEST_URI'] );
	}
}
