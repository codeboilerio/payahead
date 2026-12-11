<?php
/**
 * Money arithmetic with no WordPress calls, so it can be unit tested on its own.
 *
 * @package Payahead
 */

namespace Payahead;

defined( 'ABSPATH' ) || exit;

/**
 * Pure money helpers.
 */
class Money {

	/**
	 * Round to the store's decimals.
	 *
	 * @param float $amount   Amount.
	 * @param int   $decimals Decimals.
	 * @return float
	 */
	public static function round( $amount, $decimals = 2 ) {
		return round( (float) $amount, max( 0, (int) $decimals ) );
	}

	/**
	 * Deposit for one unit.
	 *
	 * A percentage is clamped to 0-100; a fixed amount is capped at the price. A deposit that is not below the
	 * price means "pay in full", returned as the price itself.
	 *
	 * @param float  $price    Full unit price.
	 * @param string $type     percent or fixed.
	 * @param float  $amount   Percentage or fixed amount.
	 * @param int    $decimals Decimals.
	 * @return float
	 */
	public static function deposit( $price, $type, $amount, $decimals = 2 ) {
		$price  = max( 0.0, (float) $price );
		$amount = max( 0.0, (float) $amount );
		if ( 'fixed' === $type ) {
			$deposit = min( $price, $amount );
		} else {
			$deposit = $price * min( 100.0, $amount ) / 100;
		}
		return self::round( $deposit, $decimals );
	}

	/**
	 * Split an amount into instalments that add up exactly; the last one takes the rounding remainder.
	 *
	 * @param float $total    Amount to split.
	 * @param int   $count    Number of parts (1 or more).
	 * @param int   $decimals Decimals.
	 * @return float[]
	 */
	public static function split( $total, $count, $decimals = 2 ) {
		$count = max( 1, (int) $count );
		$unit  = pow( 10, max( 0, (int) $decimals ) );
		// Work in whole minor units (cents) so floating point never loses a cent.
		$minor               = (int) round( (float) $total * $unit );
		$part                = intdiv( $minor, $count );
		$parts               = array_fill( 0, $count, (float) ( $part / $unit ) );
		$parts[ $count - 1 ] = (float) ( ( $minor - $part * ( $count - 1 ) ) / $unit );
		return $parts;
	}

	/**
	 * Share an amount across weighted lines (for example a balance payment across order lines), so the shares add
	 * up exactly to the amount. Keys are kept.
	 *
	 * @param float $amount   Amount to share.
	 * @param array $weights  Key => weight (each line's remaining balance).
	 * @param int   $decimals Decimals.
	 * @return array Key => share.
	 */
	public static function share( $amount, array $weights, $decimals = 2 ) {
		$weights = array_filter(
			array_map( 'floatval', $weights ),
			static function ( $w ) {
				return $w > 0;
			}
		);
		$sum     = array_sum( $weights );
		if ( $sum <= 0 ) {
			return array();
		}
		$amount = self::round( min( (float) $amount, $sum ), $decimals );
		$out    = array();
		$given  = 0.0;
		$keys   = array_keys( $weights );
		$last   = end( $keys );
		foreach ( $weights as $k => $w ) {
			if ( $k === $last ) {
				$out[ $k ] = self::round( $amount - $given, $decimals );
			} else {
				$out[ $k ] = self::round( $amount * $w / $sum, $decimals );
				$given    += $out[ $k ];
			}
		}
		return $out;
	}

	/**
	 * Whether an amount is zero to the store's precision.
	 *
	 * @param float $amount   Amount.
	 * @param int   $decimals Decimals.
	 * @return bool
	 */
	public static function is_zero( $amount, $decimals = 2 ) {
		return abs( (float) $amount ) < 0.5 / pow( 10, max( 0, (int) $decimals ) );
	}

	/**
	 * A price as plain text (no HTML, no entities), for order item meta, notes and plain emails.
	 *
	 * @param float $amount Amount.
	 * @param array $args   Arguments for wc_price().
	 * @return string
	 */
	public static function text( $amount, $args = array() ) {
		return html_entity_decode( wp_strip_all_tags( wc_price( $amount, $args ) ), ENT_QUOTES, get_bloginfo( 'charset' ) );
	}
}
