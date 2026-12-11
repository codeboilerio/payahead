<?php
/**
 * Deposit rules: product, then category, then the store-wide setting.
 *
 * @package Payahead
 */

namespace Payahead;

defined( 'ABSPATH' ) || exit;

/**
 * Deposits.
 */
class Deposits {

	/**
	 * Pick the rule that applies. Pure: no WordPress calls.
	 *
	 * Each rule is an array with enabled (inherit, yes, no), type (percent, fixed), amount, mode (choice, forced).
	 * The product decides first, then the first category that says yes or no, then the store setting (yes or no).
	 *
	 * @param array   $product    Product rule.
	 * @param array[] $categories Category rules, in the product's category order.
	 * @param array   $store      Store rule (enabled is yes or no).
	 * @return array|null Rule with type, amount, mode; null when no deposit is offered.
	 */
	public static function resolve( array $product, array $categories, array $store ) {
		$chain = array_merge( array( $product ), $categories, array( $store ) );
		foreach ( $chain as $rule ) {
			$enabled = isset( $rule['enabled'] ) ? $rule['enabled'] : 'inherit';
			if ( 'no' === $enabled ) {
				return null;
			}
			if ( 'yes' === $enabled ) {
				$amount = isset( $rule['amount'] ) ? (float) $rule['amount'] : 0.0;
				if ( $amount <= 0 ) {
					return null;
				}
				return array(
					'type'   => isset( $rule['type'] ) && 'fixed' === $rule['type'] ? 'fixed' : 'percent',
					'amount' => $amount,
					'mode'   => isset( $rule['mode'] ) && 'forced' === $rule['mode'] ? 'forced' : 'choice',
				);
			}
		}
		return null;
	}

	/**
	 * Read a rule from product or term meta.
	 *
	 * @param callable $get Function( $key ) returning the stored value.
	 * @return array
	 */
	public static function read( callable $get ) {
		$enabled = (string) $get( '_payahead_deposit' );
		return array(
			'enabled' => in_array( $enabled, array( 'yes', 'no' ), true ) ? $enabled : 'inherit',
			'type'    => (string) $get( '_payahead_deposit_type' ),
			'amount'  => (float) $get( '_payahead_deposit_amount' ),
			'mode'    => (string) $get( '_payahead_deposit_mode' ),
		);
	}

	/**
	 * Store-wide rule.
	 *
	 * @return array
	 */
	public static function store_rule() {
		return array(
			'enabled' => 'yes' === get_option( 'payahead_deposits_enabled', 'no' ) ? 'yes' : 'no',
			'type'    => get_option( 'payahead_deposit_type', 'percent' ),
			'amount'  => (float) get_option( 'payahead_deposit_amount', 25 ),
			'mode'    => get_option( 'payahead_deposit_mode', 'choice' ),
		);
	}

	/**
	 * The deposit rule for a product or variation (variations use their parent's rule).
	 *
	 * @param \WC_Product $product Product.
	 * @return array|null
	 */
	public static function rule_for( $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return null;
		}
		$id     = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		$parent = $product->get_parent_id() ? wc_get_product( $id ) : $product;
		if ( ! $parent ) {
			return null;
		}
		$own  = self::read(
			static function ( $key ) use ( $parent ) {
				return $parent->get_meta( $key );
			}
		);
		$cats = array();
		foreach ( (array) $parent->get_category_ids() as $term_id ) {
			$cats[] = self::read(
				static function ( $key ) use ( $term_id ) {
					return get_term_meta( $term_id, $key, true );
				}
			);
		}
		$rule = self::resolve( $own, $cats, self::store_rule() );

		/**
		 * Filters the deposit rule for a product.
		 *
		 * @param array|null  $rule    Rule (type, amount, mode) or null for no deposit.
		 * @param \WC_Product $product Product or variation.
		 */
		return apply_filters( 'payahead_deposit_rule', $rule, $product );
	}

	/**
	 * Deposit for one unit at a price, or null when the rule gives no real deposit (deposit equals the price).
	 *
	 * @param array $rule  Rule.
	 * @param float $price Unit price.
	 * @return float|null
	 */
	public static function unit_deposit( array $rule, $price ) {
		$d = Money::deposit( $price, $rule['type'], $rule['amount'], wc_get_price_decimals() );
		if ( $d >= Money::round( $price, wc_get_price_decimals() ) ) {
			return null;
		}
		return $d;
	}

	/**
	 * Short text for a rule: "25%" or "$20.00".
	 *
	 * @param array $rule Rule.
	 * @return string
	 */
	public static function describe( array $rule ) {
		if ( 'fixed' === $rule['type'] ) {
			return wp_strip_all_tags( wc_price( $rule['amount'] ) );
		}
		return wc_format_decimal( $rule['amount'], '' ) . '%';
	}
}
