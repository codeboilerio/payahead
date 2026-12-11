<?php
/**
 * Which deposit rule applies.
 *
 * @package Payahead
 */

use Payahead\Deposits;
use PHPUnit\Framework\TestCase;

class DepositsTest extends TestCase {

	private function rule( $enabled, $amount = 25, $type = 'percent', $mode = 'choice' ) {
		return array(
			'enabled' => $enabled,
			'type'    => $type,
			'amount'  => $amount,
			'mode'    => $mode,
		);
	}

	public function test_product_wins() {
		$r = Deposits::resolve( $this->rule( 'yes', 10, 'fixed', 'forced' ), array( $this->rule( 'yes', 50 ) ), $this->rule( 'yes', 25 ) );
		$this->assertSame( array( 'type' => 'fixed', 'amount' => 10.0, 'mode' => 'forced' ), $r );
	}

	public function test_product_no_blocks_everything() {
		$this->assertNull( Deposits::resolve( $this->rule( 'no' ), array( $this->rule( 'yes' ) ), $this->rule( 'yes' ) ) );
	}

	public function test_first_deciding_category_wins() {
		$r = Deposits::resolve( $this->rule( 'inherit' ), array( $this->rule( 'inherit' ), $this->rule( 'yes', 40 ), $this->rule( 'no' ) ), $this->rule( 'yes', 25 ) );
		$this->assertSame( 40.0, $r['amount'] );
		$this->assertNull( Deposits::resolve( $this->rule( 'inherit' ), array( $this->rule( 'no' ) ), $this->rule( 'yes' ) ) );
	}

	public function test_store_is_the_fallback() {
		$r = Deposits::resolve( $this->rule( 'inherit' ), array(), $this->rule( 'yes', 25 ) );
		$this->assertSame( 'percent', $r['type'] );
		$this->assertSame( 'choice', $r['mode'] );
		$this->assertNull( Deposits::resolve( $this->rule( 'inherit' ), array(), $this->rule( 'no' ) ) );
	}

	public function test_zero_amount_means_no_deposit() {
		$this->assertNull( Deposits::resolve( $this->rule( 'yes', 0 ), array(), $this->rule( 'yes', 25 ) ) );
	}

	public function test_unknown_values_fall_back_to_safe_defaults() {
		$r = Deposits::resolve( $this->rule( 'yes', 5, 'bogus', 'bogus' ), array(), $this->rule( 'no' ) );
		$this->assertSame( array( 'type' => 'percent', 'amount' => 5.0, 'mode' => 'choice' ), $r );
	}

	public function test_read_normalises_meta() {
		$meta = array(
			'_payahead_deposit'        => 'maybe',
			'_payahead_deposit_type'   => 'fixed',
			'_payahead_deposit_amount' => '12.5',
			'_payahead_deposit_mode'   => 'forced',
		);
		$r    = Deposits::read(
			static function ( $k ) use ( $meta ) {
				return isset( $meta[ $k ] ) ? $meta[ $k ] : '';
			}
		);
		$this->assertSame( 'inherit', $r['enabled'] );
		$this->assertSame( 12.5, $r['amount'] );
	}
}
