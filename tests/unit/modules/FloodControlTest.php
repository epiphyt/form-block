<?php
namespace epiphyt\Form_Block\Tests\modules;

use Brain\Monkey\Functions;
use epiphyt\Form_Block\modules\Flood_Control;
use epiphyt\Form_Block\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass( Flood_Control::class )]
final class FloodControlTest extends TestCase {
	public function test_get_interval_returns_option_value(): void {
		Functions\when( 'get_option' )->justReturn( 15 );

		$this->assertSame( 15, Flood_Control::get_interval() );
	}

	public function test_get_interval_returns_default_for_non_numeric(): void {
		Functions\when( 'get_option' )->justReturn( 'invalid' );

		$this->assertSame( Flood_Control::DEFAULT_INTERVAL, Flood_Control::get_interval() );
	}

	public function test_get_interval_returns_default_for_negative(): void {
		Functions\when( 'get_option' )->justReturn( -5 );

		$this->assertSame( Flood_Control::DEFAULT_INTERVAL, Flood_Control::get_interval() );
	}

	public function test_get_interval_allows_zero(): void {
		Functions\when( 'get_option' )->justReturn( 0 );

		$this->assertSame( 0, Flood_Control::get_interval() );
	}

	public function test_validate_interval_accepts_numeric(): void {
		$this->assertSame( 42, Flood_Control::validate_interval( '42' ) );
	}

	public function test_validate_interval_accepts_zero(): void {
		$this->assertSame( 0, Flood_Control::validate_interval( '0' ) );
	}

	public function test_validate_interval_rejects_non_numeric(): void {
		$this->assertSame( Flood_Control::DEFAULT_INTERVAL, Flood_Control::validate_interval( 'abc' ) );
	}

	public function test_validate_interval_rejects_negative(): void {
		$this->assertSame( Flood_Control::DEFAULT_INTERVAL, Flood_Control::validate_interval( '-1' ) );
	}

	public function test_validate_interval_rejects_null(): void {
		$this->assertSame( Flood_Control::DEFAULT_INTERVAL, Flood_Control::validate_interval( null ) );
	}

	private function stub_transients(): void {
		$transients = new \ArrayObject();

		Functions\when( 'get_option' )->justReturn( 30 );
		Functions\when( 'get_transient' )->alias( static fn( string $name ) => $transients[ $name ] ?? false );
		Functions\when( 'set_transient' )->alias( static function( string $name, $value ) use ( $transients ): bool {
			$transients[ $name ] = $value;

			return true;
		} );
		Functions\when( 'wp_send_json_error' )->alias( static function( array $data ): void {
			throw new \RuntimeException( $data['message'] );
		} );
	}

	private function submit( string $ip_address, string $user_agent ): bool {
		$_SERVER['HTTP_USER_AGENT'] = $user_agent;
		$_SERVER['REMOTE_ADDR'] = $ip_address;

		try {
			Flood_Control::check( 'form-1' );
			Flood_Control::record( null );
		}
		catch ( \RuntimeException $exception ) {
			return false;
		}
		finally {
			unset( $_SERVER['HTTP_USER_AGENT'], $_SERVER['REMOTE_ADDR'] );
		}

		return true;
	}

	public function test_check_blocks_same_visitor(): void {
		$this->stub_transients();

		$this->assertTrue( $this->submit( '192.0.2.1', 'a' ) );
		$this->assertFalse( $this->submit( '192.0.2.1', 'a' ) );
		// visitors sharing an IP address must not block each other
		$this->assertTrue( $this->submit( '192.0.2.1', 'b' ) );
	}

	public function test_check_blocks_ip_address_with_changing_user_agents(): void {
		$this->stub_transients();

		for ( $i = 0; $i < 10; $i++ ) {
			$this->assertTrue( $this->submit( '192.0.2.1', 'agent-' . $i ) );
		}

		$this->assertFalse( $this->submit( '192.0.2.1', 'agent-10' ) );
		$this->assertTrue( $this->submit( '192.0.2.2', 'agent-10' ) );
	}
}
