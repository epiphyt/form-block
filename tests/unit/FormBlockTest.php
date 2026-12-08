<?php
namespace epiphyt\Form_Block\Tests;

use Brain\Monkey\Functions;
use epiphyt\Form_Block\form_data\Field;
use epiphyt\Form_Block\Form_Block;
use epiphyt\Form_Block\util\HTML_Tag_Processor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;

#[CoversClass( Form_Block::class )]
#[UsesClass( Field::class )]
#[UsesClass( HTML_Tag_Processor::class )]
final class FormBlockTest extends TestCase {
	public function test_get_instance_returns_singleton(): void {
		$this->assertSame( Form_Block::get_instance(), Form_Block::get_instance() );
	}

	public function test_get_unique_block_name_attribute_returns_name_first_time(): void {
		$block = Form_Block::get_instance();
		$block->reset_block_name_attributes();

		$this->assertSame( 'email', $block->get_unique_block_name_attribute( 'email' ) );
	}

	public function test_get_unique_block_name_attribute_appends_suffix_on_collision(): void {
		$block = Form_Block::get_instance();
		$block->reset_block_name_attributes();

		$block->get_unique_block_name_attribute( 'email' );

		$this->assertSame( 'email-2', $block->get_unique_block_name_attribute( 'email' ) );
	}

	public function test_get_unique_block_name_attribute_non_unique_mode_keeps_name(): void {
		$block = Form_Block::get_instance();
		$block->reset_block_name_attributes();

		$block->get_unique_block_name_attribute( 'email', 'non-unique' );

		$this->assertSame( 'email', $block->get_unique_block_name_attribute( 'email', 'non-unique' ) );
	}

	public function test_reset_block_name_attributes_clears_collisions(): void {
		$block = Form_Block::get_instance();
		$block->reset_block_name_attributes();
		$block->get_unique_block_name_attribute( 'email' );
		$block->reset_block_name_attributes();

		$this->assertSame( 'email', $block->get_unique_block_name_attribute( 'email' ) );
	}

	public function test_get_block_name_attribute_uses_name(): void {
		$block = Form_Block::get_instance();
		$block->reset_block_name_attributes();

		$this->assertSame( 'field', $block->get_block_name_attribute( [ 'attrs' => [ 'name' => 'field' ] ] ) );
	}

	public function test_get_block_name_attribute_falls_back_to_label(): void {
		$block = Form_Block::get_instance();
		$block->reset_block_name_attributes();

		$this->assertSame( 'my-label', $block->get_block_name_attribute( [ 'attrs' => [ 'label' => 'My Label' ] ] ) );
	}

	public function test_get_block_name_attribute_defaults_to_unknown(): void {
		$block = Form_Block::get_instance();
		$block->reset_block_name_attributes();

		$this->assertSame( 'unknown', $block->get_block_name_attribute( [ 'attrs' => [] ] ) );
	}

	public function test_get_block_name_attribute_wraps_field_only_data(): void {
		$block = Form_Block::get_instance();
		$block->reset_block_name_attributes();

		$this->assertSame( 'field', $block->get_block_name_attribute( [ 'name' => 'field' ] ) );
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

	/**
	 * @return	array<string, array{0: string, 1: string}> Block name and markup
	 */
	public static function provide_entity_encoded_attribute_markup(): array {
		$payload = '&amp;{&lt;b&gt; :mrgreen: &lt;img src=x onerror=alert(1)&gt;}';

		return [
			'input placeholder' => [
				'form-block/input',
				'<div class="wp-block-form-block-input"><input type="text" name="field" placeholder="' . $payload . '"/><label><span class="form-block__label-content">Field</span></label></div>',
			],
			'select title' => [
				'form-block/select',
				'<div class="wp-block-form-block-select"><select name="field" title="' . $payload . '"><option title="' . $payload . '">A</option></select><label><span class="form-block__label-content">Field</span></label></div>',
			],
			'textarea placeholder' => [
				'form-block/textarea',
				'<div class="wp-block-form-block-textarea"><textarea name="field" placeholder="' . $payload . '"></textarea><label><span class="form-block__label-content">Field</span></label></div>',
			],
		];
	}

	#[DataProvider( 'provide_entity_encoded_attribute_markup' )]
	public function test_add_attributes_keeps_entity_encoded_attributes_encoded( string $block_name, string $content ): void {
		Form_Block::get_instance()->reset_block_name_attributes();

		$output = Form_Block::get_instance()->add_attributes( $content, [
			'attrs' => [],
			'blockName' => $block_name,
		] );

		$this->assertStringNotContainsString( '<img', $output );
		$this->assertStringNotContainsString( '&{', $output );
		$this->assertStringContainsString( '="&amp;{&lt;b&gt; :mrgreen: &lt;img src=x onerror=alert(1)&gt;}"', $output );
	}

	public function test_add_attributes_sets_name_id_and_classes(): void {
		Form_Block::get_instance()->reset_block_name_attributes();
		$content = '<div class="wp-block-form-block-input"><input type="email" name="email" class="custom"/><label class="form-block__label"><span class="form-block__label-content">Email</span></label></div>';

		$output = Form_Block::get_instance()->add_attributes( $content, [
			'attrs' => [],
			'blockName' => 'form-block/input',
		] );

		$this->assertSame(
			'<div class="wp-block-form-block-input"><input id="id-email-2" type="email" name="email" class="custom form-block__source optional"/><label for="id-email-2" class="form-block__label"><span class="form-block__label-content">Email</span></label></div>',
			$output
		);
	}

	public function test_add_attributes_makes_id_unique(): void {
		Form_Block::get_instance()->reset_block_name_attributes();
		$content = '<div><input type="text" name="field"/><label><span class="form-block__label-content">Field</span></label></div>';
		$block = [
			'attrs' => [],
			'blockName' => 'form-block/input',
		];
		Form_Block::get_instance()->add_attributes( $content, $block );

		$output = Form_Block::get_instance()->add_attributes( $content, $block );

		$this->assertStringContainsString( 'id="id-field-3"', $output );
		$this->assertStringContainsString( 'for="id-field-3"', $output );
	}

	public function test_add_attributes_appends_brackets_for_multiple_values(): void {
		Form_Block::get_instance()->reset_block_name_attributes();

		$output = Form_Block::get_instance()->add_attributes(
			'<div><input type="file" name="files" multiple/></div>',
			[
				'attrs' => [],
				'blockName' => 'form-block/input',
			]
		);

		$this->assertStringContainsString( 'name="files[]"', $output );
	}

	public function test_add_attributes_keeps_name_for_multiple_emails(): void {
		Form_Block::get_instance()->reset_block_name_attributes();

		$output = Form_Block::get_instance()->add_attributes(
			'<div><input type="email" name="emails" multiple/></div>',
			[
				'attrs' => [],
				'blockName' => 'form-block/input',
			]
		);

		$this->assertStringContainsString( 'name="emails"', $output );
	}

	public function test_add_attributes_adds_missing_name(): void {
		Form_Block::get_instance()->reset_block_name_attributes();

		$output = Form_Block::get_instance()->add_attributes(
			'<div><select><option>A</option></select></div>',
			[
				'attrs' => [],
				'blockName' => 'form-block/select',
			]
		);

		$this->assertSame( '<div><select class="form-block__source optional" id="id-unknown-2" name="unknown"><option>A</option></select></div>', $output );
	}

	public function test_add_attributes_removes_label_of_hidden_field(): void {
		Form_Block::get_instance()->reset_block_name_attributes();

		$output = Form_Block::get_instance()->add_attributes(
			'<div class="wp-block-form-block-input"><input type="hidden" name="secret" value="1"/><label class="form-block__label"><span class="form-block__label-content">Secret <strong>field</strong></span></label></div>',
			[
				'attrs' => [],
				'blockName' => 'form-block/input',
			]
		);

		$this->assertSame( '<div class="wp-block-form-block-input"><input class="form-block__source optional" id="id-secret-2" type="hidden" name="secret" value="1"/></div>', $output );
	}

	public function test_add_attributes_skips_optional_class_for_required_field(): void {
		Form_Block::get_instance()->reset_block_name_attributes();

		$output = Form_Block::get_instance()->add_attributes(
			'<div><input type="text" name="field" required/></div>',
			[
				'attrs' => [],
				'blockName' => 'form-block/input',
			]
		);

		$this->assertStringContainsString( 'class="form-block__source"', $output );
	}

	public function test_add_attributes_sets_validation_attributes(): void {
		Form_Block::get_instance()->reset_block_name_attributes();

		$output = Form_Block::get_instance()->add_attributes(
			'<div><input type="number" name="field" min="1" max="10" minlength="" maxlength="5" pattern=" [0-9]+ " capture=""/></div>',
			[
				'attrs' => [],
				'blockName' => 'form-block/input',
			]
		);

		$this->assertStringContainsString( 'pattern="/[0-9]+/"', $output );
		$this->assertStringContainsString( 'data-validate-minmax="1,10"', $output );
		$this->assertStringContainsString( 'data-validate-length-range=",5"', $output );
		$this->assertStringNotContainsString( 'minlength=', $output );
		$this->assertStringNotContainsString( 'capture', $output );
	}

	public function test_add_attributes_prefixes_autocomplete_section(): void {
		Form_Block::get_instance()->reset_block_name_attributes();

		$output = Form_Block::get_instance()->add_attributes(
			'<div><input type="text" name="field" autocomplete="email"/></div>',
			[
				'attrs' => [
					'autoCompleteSection' => 'section-"billing"',
				],
				'blockName' => 'form-block/input',
			]
		);

		$this->assertStringContainsString( 'autocomplete="section-&quot;billing&quot; email"', $output );
	}
}
