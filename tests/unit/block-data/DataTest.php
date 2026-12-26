<?php
namespace epiphyt\Form_Block\Tests\block_data;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use epiphyt\Form_Block\block_data\Data;
use epiphyt\Form_Block\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

require_once \dirname( __DIR__, 3 ) . '/vendor/roots/wordpress-no-content/wp-includes/class-wp-post.php';

#[CoversClass( Data::class )]
final class DataTest extends TestCase {
	public function test_get_instance_returns_singleton(): void {
		$this->assertSame( Data::get_instance(), Data::get_instance() );
	}

	public function test_get_block_context_strips_prefix(): void {
		$this->assertSame( 'input', Data::get_block_context( [ 'blockName' => 'form-block/input' ] ) );
	}

	public function test_get_block_context_strips_pro_prefix(): void {
		$this->assertSame( 'input', Data::get_block_context( [ 'blockName' => 'form-block-pro/input' ] ) );
	}

	public function test_is_current_context_true_for_matching_block(): void {
		$this->assertTrue( Data::is_current_context( [ 'blockName' => 'form-block/form' ], 'form' ) );
	}

	public function test_is_current_context_false_for_other_block(): void {
		$this->assertFalse( Data::is_current_context( [ 'blockName' => 'form-block/input' ], 'form' ) );
	}

	public function test_get_attributes_extracts_input_attributes_and_label(): void {
		$html = '<label class="form-block__label"><span class="form-block__label-content">My Label</span></label>'
			. '<input class="form-block__input" name="field" type="text" />';

		$attributes = Data::get_instance()->get_attributes( $html, 'input' );

		$this->assertSame( 'field', $attributes['name'] );
		$this->assertSame( 'text', $attributes['type'] );
		$this->assertSame( 'form-block__input', $attributes['class'] );
		$this->assertSame( 'My Label', $attributes['label'] );
	}

	public function test_get_attributes_decodes_label_and_keeps_line_breaks(): void {
		$html = '<input name="field"/><label><span class="form-block__label-content">R&amp;D <strong>&lt;team&gt;</strong><br>next</span><span class="is-required">*</span></label>';

		$attributes = Data::get_instance()->get_attributes( $html, 'input' );

		$this->assertSame( 'R&D <team>' . \PHP_EOL . 'next', $attributes['label'] );
	}

	public function test_get_attributes_uses_libxml_values_for_boolean_attributes(): void {
		$html = '<input name="field" type="checkbox" checked disabled="" required/>';

		$attributes = Data::get_instance()->get_attributes( $html, 'input' );

		$this->assertSame( 'checked', $attributes['checked'] );
		$this->assertSame( '', $attributes['disabled'] );
		$this->assertSame( '', $attributes['required'] );
	}

	public function test_get_attributes_decodes_attribute_values(): void {
		$html = '<input name="field" placeholder="&amp;{&lt;b&gt; :mrgreen: &lt;img src=x onerror=alert(1)&gt;}"/>';

		$attributes = Data::get_instance()->get_attributes( $html, 'input' );

		$this->assertSame( '&{<b> :mrgreen: <img src=x onerror=alert(1)>}', $attributes['placeholder'] );
	}

	public function test_get_attributes_extracts_all_options(): void {
		$html = '<select name="choice" multiple><option label="First">A &amp; a</option><option>B</option><option label="Third" selected>C</option></select>'
			. '<label><span class="form-block__label-content">Choice</span></label>';

		$attributes = Data::get_instance()->get_attributes( $html, 'select' );

		$this->assertSame( 'multiple', $attributes['multiple'] );
		$this->assertSame( 'Choice', $attributes['label'] );
		$this->assertSame(
			[
				[
					'label' => 'First',
					'value' => 'A & a',
				],
				[
					'value' => 'B',
				],
				[
					'label' => 'Third',
					'selected' => 'selected',
					'value' => 'C',
				],
			],
			$attributes['options']
		);
	}

	public function test_get_attributes_closes_unclosed_options(): void {
		$html = '<select name="choice"><option label="a">A<option label="b">B</select>after';

		$attributes = Data::get_instance()->get_attributes( $html, 'select' );

		$this->assertSame( [ 'A', 'B' ], \array_column( $attributes['options'], 'value' ) );
	}

	public function test_get_attributes_extracts_legend_of_fieldset(): void {
		$html = '<fieldset class="wp-block-form-block-fieldset"><legend class="legend">Personal <em>data</em></legend></fieldset>';

		$attributes = Data::get_instance()->get_attributes( $html, 'fieldset' );

		$this->assertSame( 'wp-block-form-block-fieldset', $attributes['class'] );
		$this->assertSame(
			[
				'class' => 'legend',
				'textContent' => 'Personal data',
			],
			$attributes['legend']
		);
	}

	public function test_get_attributes_collects_text_of_nested_matching_elements(): void {
		$html = '<fieldset><legend class="outer">Outer <legend class="inner">inner</legend> end</legend></fieldset>';

		$attributes = Data::get_instance()->get_attributes( $html, 'fieldset' );

		$this->assertSame(
			[
				'class' => 'outer',
				'textContent' => 'Outer inner end',
			],
			$attributes['legend']
		);
	}

	public function test_get_attributes_keeps_text_resembling_tags(): void {
		$html = '<input name="field"/><label><span class="form-block__label-content">Use &lt;b&gt; for bold</span></label>';

		$attributes = Data::get_instance()->get_attributes( $html, 'input' );

		$this->assertSame( 'Use <b> for bold', $attributes['label'] );
	}

	public function test_get_attributes_extracts_legend_without_attributes(): void {
		$html = '<fieldset><legend>Personal &amp; data</legend></fieldset>';

		$attributes = Data::get_instance()->get_attributes( $html, 'fieldset' );

		$this->assertSame( [ 'textContent' => 'Personal & data' ], $attributes['legend'] );
	}

	public function test_get_attributes_uses_first_element(): void {
		$html = '<input name="first"/><input name="second"/><label><span class="form-block__label-content">One</span></label><label><span class="form-block__label-content">Two</span></label>';

		$attributes = Data::get_instance()->get_attributes( $html, 'input' );

		$this->assertSame( 'first', $attributes['name'] );
		$this->assertSame( 'One', $attributes['label'] );
	}

	public function test_upgrade_data_decodes_legacy_text(): void {
		$options = [
			'form_block_data_form-1' => [
				'block_type' => 'form',
				'fields' => [
					[
						'label' => 'R&amp;D &lt;team&gt; &amp;lt;',
						'name' => 'rd',
					],
					[
						'block_type' => 'fieldset',
						'fields' => [
							[
								'label' => 'A &amp; B',
								'options' => [
									[
										'label' => 'X &amp; Y',
										'value' => 'x &amp; y',
									],
								],
							],
						],
						'legend' => [
							'textContent' => 'Me &amp; you',
						],
					],
				],
				'label' => 'Contact &amp; more',
			],
			'form_block_form_ids' => [
				'form-1' => [ 1 ],
			],
		];
		$updated = [];
		Functions\when( 'get_option' )->alias( static fn( string $name, $default = false ) => $options[ $name ] ?? $default );
		Functions\when( 'update_option' )->alias( static function( string $name, $value ) use ( &$updated ): bool {
			$updated[ $name ] = $value;

			return true;
		} );

		Data::upgrade_data();

		$fields = $updated['form_block_data_form-1']['fields'];

		$this->assertSame( 2, $updated['form_block_data_version'] );
		$this->assertSame( 'R&D <team> &lt;', $fields[0]['label'] );
		$this->assertSame( 'A & B', $fields[1]['fields'][0]['label'] );
		$this->assertSame( 'X &amp; Y', $fields[1]['fields'][0]['options'][0]['label'] );
		$this->assertSame( 'x & y', $fields[1]['fields'][0]['options'][0]['value'] );
		$this->assertSame( 'Me & you', $fields[1]['legend']['textContent'] );
		$this->assertSame( 'Contact &amp; more', $updated['form_block_data_form-1']['label'] );
	}

	public function test_upgrade_data_runs_only_once(): void {
		Functions\when( 'get_option' )->alias( static fn( string $name, $default = false ) => $name === 'form_block_data_version' ? '2' : $default );
		Functions\expect( 'update_option' )->never();

		Data::upgrade_data();

		$this->addToAssertionCount( 1 );
	}

	private function get_radio_group( string $legend = 'Size' ): array {
		$options = [];

		foreach ( [ 'small' => 'Small', 'large' => 'Large' ] as $value => $label ) {
			$options[] = [
				'attrs' => [],
				'blockName' => 'form-block/input',
				'innerBlocks' => [],
				'innerHTML' => '<div><input name="size" type="radio" value="' . $value . '"/><label><span class="form-block__label-content">' . $label . '</span></label></div>',
			];
		}

		return [
			'attrs' => [ 'groupName' => 'size', 'isRequired' => true ],
			'blockName' => 'form-block/radio-group',
			'innerBlocks' => $options,
			'innerHTML' => '<fieldset><legend class="form-block__legend"><span class="form-block__legend-content">' . $legend . '</span><span class="is-required">*</span></legend></fieldset>',
		];
	}

	private function get_form_fields( array $blocks ): array {
		Functions\when( '__' )->returnArg();

		$data_instance = Data::get_instance();

		Filters\expectApplied( 'form_block_get_data' )->andReturnUsing( [ $data_instance, 'set_contextual_block_data' ] );

		$data = $data_instance->get( [
			[
				'attrs' => [ 'formId' => 'form-1' ],
				'blockName' => 'form-block/form',
				'innerBlocks' => $blocks,
				'innerHTML' => '',
			],
		] );

		return $data['form-1']['fields'];
	}

	public function test_get_groups_options_of_radio_group(): void {
		$fields = $this->get_form_fields( [ $this->get_radio_group() ] );

		$this->assertCount( 1, $fields );
		$this->assertSame( 'radio-group', $fields[0]['block_type'] );
		$this->assertSame( 'Size', $fields[0]['legend']['textContent'] );
		$this->assertArrayNotHasKey( 'name', $fields[0] );
		$this->assertArrayNotHasKey( 'required', $fields[0] );
		$this->assertSame( [ 'Small', 'Large' ], \array_column( $fields[0]['fields'], 'label' ) );
		$this->assertSame( [ 'size', 'size' ], \array_column( $fields[0]['fields'], 'name' ) );
	}

	public function test_get_uses_fallback_legend_of_radio_group(): void {
		$fields = $this->get_form_fields( [ $this->get_radio_group( '' ) ] );

		$this->assertSame( 'Radio group', $fields[0]['legend']['textContent'] );
	}

	public function test_get_groups_options_of_radio_group_in_fieldset(): void {
		$fields = $this->get_form_fields( [
			[
				'attrs' => [],
				'blockName' => 'form-block/fieldset',
				'innerBlocks' => [ $this->get_radio_group() ],
				'innerHTML' => '<fieldset><legend>Product</legend></fieldset>',
			],
		] );

		$this->assertCount( 1, $fields );
		$this->assertSame( 'radio-group', $fields[0]['fields'][0]['block_type'] );
		$this->assertCount( 2, $fields[0]['fields'][0]['fields'] );
	}

	private function stub_stored_options( array $options = [] ): \ArrayObject {
		$stored = new \ArrayObject( $options );

		Functions\when( 'get_option' )->alias( static fn( string $name, $default = false ) => $stored[ $name ] ?? $default );
		Functions\when( 'update_option' )->alias( static function( string $name, $value ) use ( $stored ): bool {
			$stored[ $name ] = $value;

			return true;
		} );

		return $stored;
	}

	public function test_set_form_block_data_ignores_invalid_form_id(): void {
		$stored = $this->stub_stored_options();

		Data::get_instance()->set_form_block_data(
			[
				'11111111-1111-4111-8111-111111111111' => [ 'fields' => [] ],
				'contact_form' => [ 'fields' => [] ],
				'x" onmouseover="alert(1)' => [ 'fields' => [] ],
			],
			1
		);

		$this->assertSame(
			[ '11111111-1111-4111-8111-111111111111', 'contact_form' ],
			\array_keys( $stored['form_block_form_ids'] )
		);
		$this->assertCount( 3, $stored );
	}

	public static function get_form_owners(): array {
		return [
			'deleted post' => [ [ 404 ], true ],
			'foreign post' => [ [ 10 ], false ],
			'foreign post with own post already registered' => [ [ 10, 99 ], false ],
			'own post' => [ [ 99 ], true ],
			'own posts' => [ [ 20, 99 ], true ],
			'widget' => [ [ 'widget-3' ], false ],
		];
	}

	#[DataProvider( 'get_form_owners' )]
	public function test_set_form_block_data_does_not_overwrite_foreign_form( array $object_ids, bool $is_updated ): void {
		$stored = $this->stub_stored_options( [
			'form_block_data_form-1' => [ 'subject' => 'Original' ],
			'form_block_form_ids' => [ 'form-1' => $object_ids ],
		] );

		Functions\when( 'current_user_can' )->alias( static fn( string $capability, int $id = 0 ) => $capability === 'edit_post' && $id === 20 );
		Functions\when( 'get_post' )->alias( static fn( int $id ) => $id === 404 ? null : (object) [ 'ID' => $id ] );

		Data::get_instance()->set_form_block_data( [ 'form-1' => [ 'subject' => 'Changed' ] ], 99 );

		$this->assertSame( $is_updated ? 'Changed' : 'Original', $stored['form_block_data_form-1']['subject'] );
		$this->assertSame( $is_updated || \in_array( 99, $object_ids, true ), \in_array( 99, $stored['form_block_form_ids']['form-1'], true ) );
	}

	private function stub_posts( array $contents ): void {
		Functions\when( 'delete_option' )->alias( function( string $name ): bool {
			unset( $this->stored[ $name ] );

			return true;
		} );
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\when( 'get_post' )->justReturn( null );
		Functions\when( 'has_block' )->alias( static fn( string $name, $id ): bool => \str_contains( $contents[ $id ] ?? (string) $id, '<!-- wp:' . $name . ' ' ) );
		// every form is represented by its ID
		Functions\when( 'parse_blocks' )->alias( static function( string $content ): array {
			\preg_match_all( '/<!-- wp:form-block\/form (\S+) -->/', $content, $matches );

			return \array_map( static fn( string $form_id ): array => [
				'attrs' => [ 'formId' => $form_id ],
				'blockName' => 'form-block/form',
				'innerBlocks' => [],
				'innerHTML' => '',
			], $matches[1] );
		} );
	}

	private ?\ArrayObject $stored = null;

	private function get_wp_post( int $id, string $content, string $status = 'publish' ): \WP_Post {
		$post = ( new \ReflectionClass( \WP_Post::class ) )->newInstanceWithoutConstructor();
		$post->ID = $id;
		$post->post_content = $content;
		$post->post_status = $status;
		$post->post_type = 'post';

		return $post;
	}

	public static function get_removed_forms(): array {
		$form = '<!-- wp:form-block/form form-1 -->';

		return [
			'other form' => [ '<!-- wp:form-block/form form-2 -->', 'publish', [ 'form-2' => [ 5 ] ] ],
			'no form' => [ 'Text', 'publish', [] ],
			'same form' => [ $form, 'publish', [ 'form-1' => [ 5 ] ] ],
			'trashed post' => [ $form, 'trash', [] ],
		];
	}

	#[DataProvider( 'get_removed_forms' )]
	public function test_set_removes_unused_forms( string $content, string $status, array $form_ids ): void {
		$this->stored = $this->stub_stored_options( [
			'form_block_data_form-1' => [ 'fields' => [ [ 'name' => 'a' ] ] ],
			'form_block_form_ids' => [ 'form-1' => [ 5 ] ],
		] );
		$this->stub_posts( [ 5 => $content ] );

		Data::get_instance()->set( 5, $this->get_wp_post( 5, $content, $status ) );

		$this->assertSame( $form_ids, $this->stored['form_block_form_ids'] );
		$this->assertSame( isset( $form_ids['form-1'] ), isset( $this->stored['form_block_data_form-1'] ) );
	}

	public function test_set_keeps_forms_used_by_other_posts(): void {
		$this->stored = $this->stub_stored_options( [
			'form_block_data_form-1' => [ 'fields' => [ [ 'name' => 'a' ] ] ],
			'form_block_form_ids' => [ 'form-1' => [ 5, 6, 'widget-2' ] ],
		] );
		$this->stub_posts( [ 5 => 'Text' ] );

		Data::get_instance()->set( 5, $this->get_wp_post( 5, 'Text' ) );

		$this->assertSame( [ 'form-1' => [ 6, 'widget-2' ] ], $this->stored['form_block_form_ids'] );
		$this->assertArrayHasKey( 'form_block_data_form-1', $this->stored );
	}

	public function test_remove_post_keeps_data_until_there_are_no_submissions(): void {
		$this->stored = $this->stub_stored_options( [
			'form_block_data_form-1' => [ 'fields' => [ [ 'name' => 'a' ] ] ],
			'form_block_form_ids' => [ 'form-1' => [ 5 ] ],
			'form_block_submissions_form-1' => [ 'submission' ],
		] );
		$this->stub_posts( [] );

		Data::get_instance()->remove_post( 5 );

		$this->assertSame( [ 'form-1' => [] ], $this->stored['form_block_form_ids'] );
		$this->assertArrayHasKey( 'form_block_data_form-1', $this->stored );

		unset( $this->stored['form_block_submissions_form-1'] );
		Data::delete_unused( 'form-1' );

		$this->assertSame( [], $this->stored['form_block_form_ids'] );
		$this->assertArrayNotHasKey( 'form_block_data_form-1', $this->stored );
	}

	public function test_get_supports_patterns_containing_themselves(): void {
		$form = [ 'attrs' => [ 'formId' => 'form-1' ], 'blockName' => 'form-block/form', 'innerBlocks' => [], 'innerHTML' => '' ];
		$pattern = [ 'attrs' => [ 'ref' => 5 ], 'blockName' => 'core/block', 'innerBlocks' => [], 'innerHTML' => '' ];

		Functions\when( 'get_post' )->justReturn( $this->get_wp_post( 5, '' ) );
		Functions\when( 'parse_blocks' )->justReturn( [ $form, $pattern ] );

		// the same pattern can be used more than once
		$this->assertSame( [ 'form-1' ], \array_keys( Data::get_instance()->get( [ $pattern, $pattern ] ) ) );
	}

	public function test_set_for_widget_removes_forms_of_deleted_widgets(): void {
		$this->stored = $this->stub_stored_options( [
			'form_block_data_form-1' => [ 'fields' => [ [ 'name' => 'a' ] ] ],
			'form_block_data_form-2' => [ 'fields' => [ [ 'name' => 'a' ] ] ],
			'form_block_form_ids' => [ 'form-1' => [ 'widget-2' ], 'form-2' => [ 'widget-3' ], 'form-3' => [ 'widget-4' ] ],
			'widget_block' => [ 3 => [ 'content' => '' ], 4 => [ 'content' => '<!-- wp:form-block/form form-3 -->' ], '_multiwidget' => 1 ],
		] );
		$this->stub_posts( [] );

		Data::get_instance()->set_for_widget( [ 2 => [], 3 => [], 4 => [], '_multiwidget' => 1 ], $this->stored['widget_block'] );

		$this->assertSame( [ 'form-3' => [ 'widget-4' ] ], $this->stored['form_block_form_ids'] );
	}
}
