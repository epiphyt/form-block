<?php
namespace epiphyt\Form_Block\Tests\modules;

use Brain\Monkey\Functions;
use epiphyt\Form_Block\Admin;
use epiphyt\Form_Block\form_data\Validation;
use epiphyt\Form_Block\modules\Disallowed_Keys;
use epiphyt\Form_Block\Tests\TestCase;
use epiphyt\Form_Block\util\Text;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;

#[CoversClass( Disallowed_Keys::class )]
#[UsesClass( Admin::class )]
#[UsesClass( Validation::class )]
#[UsesClass( Text::class )]
final class DisallowedKeysTest extends TestCase {
	protected function setUp(): void {
		parent::setUp();

		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\when( 'wp_strip_all_tags' )->alias( static function( $value ) {
			return \trim( \strip_tags( $value ) );
		} );
		Functions\when( 'wp_send_json_error' )->alias( static function() {
			throw new \RuntimeException( 'rejected' );
		} );
	}

	protected function tearDown(): void {
		unset( $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'] );

		parent::tearDown();
	}

	/**
	 * @param	array<string, string>	$options Option values by name
	 */
	private function set_options( array $options ): void {
		Functions\when( 'get_option' )->alias( static function( $name, $default = false ) use ( $options ) {
			return $options[ $name ] ?? $default;
		} );
	}

	public function test_get_matching_key_returns_empty_without_keys(): void {
		$this->set_options( [ 'disallowed_keys' => " \n " ] );

		$this->assertSame( '', Disallowed_Keys::get_matching_key( [ 'anything' ] ) );
	}

	public function test_get_matching_key_matches_case_insensitive_substring(): void {
		$this->set_options( [ 'disallowed_keys' => "foo\nCasino\n" ] );

		$this->assertSame( 'Casino', Disallowed_Keys::get_matching_key( [ 'hello', 'Visit our CASINOS now' ] ) );
	}

	public function test_get_matching_key_trims_keys_and_skips_empty_lines(): void {
		$this->set_options( [ 'disallowed_keys' => "\n  \n0\n  spam  \r\n" ] );

		$this->assertSame( '', Disallowed_Keys::get_matching_key( [ '1000' ] ) );
		$this->assertSame( 'spam', Disallowed_Keys::get_matching_key( [ 'no spam here' ] ) );
	}

	public function test_get_matching_key_treats_keys_literally(): void {
		$this->set_options( [ 'disallowed_keys' => "a.c\n#x" ] );

		$this->assertSame( '', Disallowed_Keys::get_matching_key( [ 'abc' ] ) );
		$this->assertSame( '#x', Disallowed_Keys::get_matching_key( [ 'tag #x' ] ) );
	}

	public function test_check_does_nothing_when_disabled(): void {
		$this->set_options( [
			'disallowed_keys' => 'spam',
			Disallowed_Keys::OPTION_NAME => '',
		] );

		$_POST = [ 'message' => 'spam' ];

		Disallowed_Keys::check( 'form-1' );

		$this->assertTrue( true, 'a disabled check must not reject a submission' );
	}

	public function test_check_accepts_clean_submission(): void {
		$this->set_options( [
			'disallowed_keys' => 'spam',
			Disallowed_Keys::OPTION_NAME => 'yes',
		] );

		$_POST = [ 'message' => 'Hello there' ];

		Disallowed_Keys::check( 'form-1' );

		$this->assertTrue( true, 'a clean submission must not be rejected' );
	}

	public function test_check_rejects_matching_nested_field_value(): void {
		$this->set_options( [
			'disallowed_keys' => 'spam',
			Disallowed_Keys::OPTION_NAME => 'yes',
		] );
		Functions\expect( 'do_action' )->once()->with( 'form_block_disallowed_keys_triggered', 'form-1', 'spam' );

		$_POST = [ 'options' => [ 'a' => 'ok', 'b' => 'some SPAM' ] ];

		$this->expectException( \RuntimeException::class );

		Disallowed_Keys::check( 'form-1' );
	}

	public function test_check_rejects_key_hidden_by_html(): void {
		$this->set_options( [
			'disallowed_keys' => 'spam',
			Disallowed_Keys::OPTION_NAME => 'yes',
		] );

		$_POST = [ 'message' => 'sp<b></b>am' ];

		$this->expectException( \RuntimeException::class );

		Disallowed_Keys::check( 'form-1' );
	}

	public static function get_encoded_values(): array {
		return [
			'encoded character' => [ 'spam', 'https://sp%61m.com' ],
			'encoded character and invalid UTF-8' => [ 'spam', 'https://sp%61m.com/%FF' ],
			'encoded umlaut' => [ 'münchen', 'https://example.com/m%C3%BCnchen' ],
			'inserted character' => [ 'spam', 'sp%00am' ],
			'replaced percent sign' => [ '100%', "100\u{FDD0}" ],
		];
	}

	#[DataProvider( 'get_encoded_values' )]
	public function test_check_rejects_key_hidden_by_percent_encoding( string $key, string $value ): void {
		$this->set_options( [
			'disallowed_keys' => $key,
			Disallowed_Keys::OPTION_NAME => 'yes',
		] );

		$_POST = [ 'message' => $value ];

		$this->expectException( \RuntimeException::class );

		Disallowed_Keys::check( 'form-1' );
	}

	public function test_check_rejects_matching_ip_address(): void {
		$this->set_options( [
			'disallowed_keys' => '192.0.2.1',
			Disallowed_Keys::OPTION_NAME => 'yes',
		] );

		$_POST = [ 'message' => 'Hello there' ];
		$_SERVER['REMOTE_ADDR'] = '192.0.2.1';

		$this->expectException( \RuntimeException::class );

		Disallowed_Keys::check( 'form-1' );
	}

	public function test_check_ignores_system_fields(): void {
		$this->set_options( [
			'disallowed_keys' => 'abc123',
			Disallowed_Keys::OPTION_NAME => 'yes',
		] );

		$_POST = [
			'_wpnonce' => 'abc123',
			'message' => 'Hello there',
		];

		Disallowed_Keys::check( 'form-1' );

		$this->assertTrue( true, 'system fields must not be checked' );
	}

	public function test_is_enabled_true_by_default(): void {
		$this->set_options( [] );

		$this->assertTrue( Disallowed_Keys::is_enabled() );
	}

	public function test_register_settings_default_matches_is_enabled(): void {
		$this->set_options( [] );
		Functions\when( 'add_settings_field' )->justReturn();
		Functions\expect( 'register_setting' )->once()->andReturnUsing( function( $group, $name, $args ): void {
			// a mismatch keeps the setting from being disabled or shows a wrong state
			$this->assertSame( Disallowed_Keys::is_enabled() ? 'yes' : '', $args['default'] );
		} );

		Disallowed_Keys::register_settings();
	}

	public function test_validate_returns_yes_for_valid_value(): void {
		$this->assertSame( 'yes', Disallowed_Keys::validate( 'yes' ) );
	}

	public function test_validate_returns_empty_for_null(): void {
		$this->assertSame( '', Disallowed_Keys::validate( null ) );
	}
}
