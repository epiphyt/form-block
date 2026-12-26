<?php
namespace epiphyt\Form_Block\Tests\submissions\methods;

use epiphyt\Form_Block\form_data\Field;
use epiphyt\Form_Block\Form_Block;
use epiphyt\Form_Block\submissions\methods\Email;
use epiphyt\Form_Block\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;

#[CoversClass( Email::class )]
#[UsesClass( Field::class )]
#[UsesClass( Form_Block::class )]
final class EmailTest extends TestCase {
	public function test_get_reply_to_returns_reply_to_field_value(): void {
		$fields = [
			[ 'name' => 'name', 'label' => 'Name' ],
			[ 'name' => 'email', 'label' => 'Email', 'is_reply_to' => true ],
		];
		$data = [
			'name' => 'John',
			'email' => 'john@example.org',
		];

		$this->assertSame( 'john@example.org', Email::get_reply_to( $data, $fields ) );
	}

	public function test_get_reply_to_returns_empty_without_reply_to_field(): void {
		$fields = [
			[ 'name' => 'name', 'label' => 'Name' ],
			[ 'name' => 'email', 'label' => 'Email' ],
		];
		$data = [
			'name' => 'John',
			'email' => 'john@example.org',
		];

		$this->assertSame( '', Email::get_reply_to( $data, $fields ) );
	}

	public function test_get_reply_to_ignores_similar_names(): void {
		$fields = [
			[ 'fields' => [], 'legend' => [ 'textContent' => 'Group' ] ],
			[ 'name' => 'email', 'label' => 'Email', 'is_reply_to' => true ],
			[ 'name' => 'message', 'label' => 'Message' ],
		];

		$this->assertSame(
			'boss@example.org',
			Email::get_reply_to( [ 'email' => 'boss@example.org', 'email-1' => 'attacker@example.org' ], $fields )
		);
		$this->assertSame( '', Email::get_reply_to( [ 'email-1' => 'attacker@example.org' ], $fields ) );
		$this->assertSame( '', Email::get_reply_to( [ 'email' => [ 'attacker@example.org' ] ], $fields ) );
	}

	public function test_get_reply_to_uses_last_filled_field(): void {
		$fields = [
			[ 'name' => 'first', 'label' => 'Email', 'is_reply_to' => true ],
			[ 'name' => 'second', 'label' => 'Email', 'is_reply_to' => true ],
		];

		$this->assertSame( 'b@example.org', Email::get_reply_to( [ 'first' => 'a@example.org', 'second' => 'b@example.org' ], $fields ) );
		$this->assertSame( 'a@example.org', Email::get_reply_to( [ 'first' => 'a@example.org' ], $fields ) );
	}
}
