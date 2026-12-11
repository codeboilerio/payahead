<?php
/**
 * Money maths.
 *
 * @package Payahead
 */

use Payahead\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase {

	public function test_percent_deposit() {
		$this->assertSame( 30.0, Money::deposit( 120, 'percent', 25 ) );
		$this->assertSame( 33.33, Money::deposit( 99.99, 'percent', 33.33 ) );
	}

	public function test_percent_is_clamped() {
		$this->assertSame( 50.0, Money::deposit( 50, 'percent', 150 ) );
		$this->assertSame( 0.0, Money::deposit( 50, 'percent', -10 ) );
	}

	public function test_fixed_deposit_is_capped_at_price() {
		$this->assertSame( 100.0, Money::deposit( 400, 'fixed', 100 ) );
		$this->assertSame( 40.0, Money::deposit( 40, 'fixed', 100 ) );
	}

	public function test_zero_decimal_currency() {
		$this->assertSame( 333.0, Money::deposit( 1000, 'percent', 33.3, 0 ) );
	}

	public function test_split_adds_up() {
		$this->assertSame( array( 33.33, 33.33, 33.34 ), Money::split( 100, 3 ) );
		$this->assertSame( array( 0.1, 0.1, 0.1 ), Money::split( 0.3, 3 ) );
		$this->assertSame( array( 50.0 ), Money::split( 50, 1 ) );
		$this->assertSame( array( 50.0 ), Money::split( 50, 0 ) );
		$this->assertEqualsWithDelta( 1000.01, array_sum( Money::split( 1000.01, 7 ) ), 0.0001 );
	}

	public function test_split_zero_decimals() {
		$this->assertSame( array( 333.0, 333.0, 334.0 ), Money::split( 1000, 3, 0 ) );
	}

	public function test_share_adds_up_and_keeps_keys() {
		$out = Money::share( 100, array( 7 => 50, 9 => 50, 12 => 50 ) );
		$this->assertSame( array( 7, 9, 12 ), array_keys( $out ) );
		$this->assertEqualsWithDelta( 100.0, array_sum( $out ), 0.0001 );
		$this->assertSame( 33.34, $out[12] );
	}

	public function test_share_is_proportional_and_capped() {
		$this->assertSame( array( 'a' => 30.0, 'b' => 90.0 ), Money::share( 120, array( 'a' => 30, 'b' => 90 ) ) );
		$this->assertSame( array( 'a' => 30.0, 'b' => 90.0 ), Money::share( 500, array( 'a' => 30, 'b' => 90 ) ) );
		$this->assertSame( array( 'b' => 10.0 ), Money::share( 10, array( 'a' => 0, 'b' => 90 ) ) );
		$this->assertSame( array(), Money::share( 10, array( 'a' => 0 ) ) );
	}

	public function test_is_zero() {
		$this->assertTrue( Money::is_zero( 0.004 ) );
		$this->assertFalse( Money::is_zero( 0.005 ) );
		$this->assertTrue( Money::is_zero( 0.4, 0 ) );
	}
}
