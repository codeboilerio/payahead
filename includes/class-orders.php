<?php
/**
 * What an order holds: pre-order lines, deposit lines, the balance left, and its balance payment orders.
 * Also the "Balance due" rows on order totals (thank-you page, My Account, emails).
 *
 * @package Payahead
 */

namespace Payahead;

defined( 'ABSPATH' ) || exit;

/**
 * Orders.
 */
class Orders {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_get_order_item_totals', array( __CLASS__, 'totals' ), 20, 3 );
		add_filter( 'woocommerce_hidden_order_itemmeta', array( __CLASS__, 'hidden_meta' ) );
	}

	/**
	 * Hide our internal line meta on the admin order screen.
	 *
	 * @param array $keys Keys.
	 * @return array
	 */
	public static function hidden_meta( $keys ) {
		return array_merge(
			(array) $keys,
			array( '_payahead_preorder', '_payahead_release', '_payahead_released', '_payahead_choice', '_payahead_kind', '_payahead_unit_full', '_payahead_unit_now', '_payahead_balance_ex', '_payahead_balance_paid_ex', '_payahead_parent_item', '_payahead_due', '_payahead_schedule' )
		);
	}

	/**
	 * Whether this order is a balance (or instalment) payment for another order.
	 *
	 * @param \WC_Order $order Order.
	 * @return bool
	 */
	public static function is_payment_order( $order ) {
		return $order instanceof \WC_Order && (int) $order->get_meta( '_payahead_parent' ) > 0;
	}

	/**
	 * Lines that were pre-orders and are not released yet.
	 *
	 * @param \WC_Order $order Order.
	 * @return \WC_Order_Item_Product[]
	 */
	public static function unreleased_lines( $order ) {
		$out = array();
		foreach ( $order->get_items() as $id => $item ) {
			if ( 'yes' === $item->get_meta( '_payahead_preorder' ) && ! $item->get_meta( '_payahead_released' ) ) {
				$out[ $id ] = $item;
			}
		}
		return $out;
	}

	/**
	 * Whether the order still waits for a pre-order release.
	 *
	 * @param \WC_Order $order Order.
	 * @return bool
	 */
	public static function has_unreleased_preorder( $order ) {
		return $order instanceof \WC_Order && ! self::is_payment_order( $order ) && (bool) self::unreleased_lines( $order );
	}

	/**
	 * Whether the order ever had a pre-order line.
	 *
	 * @param \WC_Order $order Order.
	 * @return bool
	 */
	public static function has_preorder( $order ) {
		foreach ( $order->get_items() as $item ) {
			if ( 'yes' === $item->get_meta( '_payahead_preorder' ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Remaining balance per line, before tax.
	 *
	 * @param \WC_Order $order Order.
	 * @return array Item id => amount.
	 */
	public static function remaining_lines( $order ) {
		$out = array();
		if ( ! $order instanceof \WC_Order || self::is_payment_order( $order ) ) {
			return $out;
		}
		foreach ( $order->get_items() as $id => $item ) {
			$bal = (float) $item->get_meta( '_payahead_balance_ex' );
			if ( $bal <= 0 ) {
				continue;
			}
			$left = Money::round( $bal - (float) $item->get_meta( '_payahead_balance_paid_ex' ), wc_get_price_decimals() );
			if ( $left > 0 ) {
				$out[ $id ] = $left;
			}
		}
		return $out;
	}

	/**
	 * Remaining balance before tax.
	 *
	 * @param \WC_Order $order Order.
	 * @return float
	 */
	public static function remaining_ex( $order ) {
		return Money::round( array_sum( self::remaining_lines( $order ) ), wc_get_price_decimals() );
	}

	/**
	 * Tax rate the order's lines were charged at (total tax over subtotal), used to show the balance with tax.
	 *
	 * @param \WC_Order $order Order.
	 * @return float
	 */
	private static function tax_ratio( $order ) {
		$sub = 0.0;
		$tax = 0.0;
		foreach ( $order->get_items() as $item ) {
			$sub += (float) $item->get_total();
			$tax += (float) $item->get_total_tax();
		}
		return $sub > 0 ? $tax / $sub : 0.0;
	}

	/**
	 * Remaining balance as the customer will pay it (with tax when the order was charged tax).
	 *
	 * @param \WC_Order $order Order.
	 * @return float
	 */
	public static function remaining_display( $order ) {
		$ex = self::remaining_ex( $order );
		return $ex > 0 ? Money::round( $ex * ( 1 + self::tax_ratio( $order ) ), wc_get_price_decimals() ) : 0.0;
	}

	/**
	 * Balance before tax that was ever due on the order.
	 *
	 * @param \WC_Order $order Order.
	 * @return float
	 */
	public static function balance_ex( $order ) {
		$sum = 0.0;
		foreach ( $order->get_items() as $item ) {
			$sum += (float) $item->get_meta( '_payahead_balance_ex' );
		}
		return Money::round( $sum, wc_get_price_decimals() );
	}

	/**
	 * Payment orders (balance or instalment) made for an order.
	 *
	 * @param \WC_Order $order Order.
	 * @return \WC_Order[]
	 */
	public static function payment_orders( $order ) {
		$out = array();
		foreach ( array_filter( array_map( 'absint', (array) $order->get_meta( '_payahead_children' ) ) ) as $id ) {
			$child = wc_get_order( $id );
			if ( $child ) {
				$out[ $id ] = $child;
			}
		}
		return $out;
	}

	/**
	 * An unpaid payment order for an order, if one is waiting.
	 *
	 * @param \WC_Order $order Order.
	 * @return \WC_Order|null
	 */
	public static function open_payment_order( $order ) {
		foreach ( self::payment_orders( $order ) as $child ) {
			if ( $child->has_status( array( 'pending', 'failed', 'on-hold' ) ) ) {
				return $child;
			}
		}
		return null;
	}

	/**
	 * Rows under the order totals.
	 *
	 * @param array     $rows        Rows.
	 * @param \WC_Order $order       Order.
	 * @param string    $tax_display Tax display.
	 * @return array
	 */
	public static function totals( $rows, $order, $tax_display = '' ) {
		if ( self::is_payment_order( $order ) ) {
			$parent = wc_get_order( (int) $order->get_meta( '_payahead_parent' ) );
			if ( $parent ) {
				$rows['payahead_for'] = array(
					'label' => __( 'Payment for order:', 'payahead' ),
					'value' => '#' . esc_html( $parent->get_order_number() ),
				);
			}
			return $rows;
		}
		if ( self::balance_ex( $order ) <= 0 ) {
			return $rows;
		}
		$left = self::remaining_display( $order );
		$args = array( 'currency' => $order->get_currency() );
		if ( $left > 0 ) {
			$rows['payahead_balance'] = array(
				'label' => __( 'Balance due:', 'payahead' ),
				'value' => wc_price( $left, $args ),
			);
			/**
			 * Filters the balance due date shown with an order (Payahead Pro sets it). Unix time or 0.
			 *
			 * @param int       $due   Due time.
			 * @param \WC_Order $order Order.
			 */
			$due = (int) apply_filters( 'payahead_balance_due', 0, $order );
			if ( $due ) {
				$rows['payahead_due'] = array(
					'label' => __( 'Balance due by:', 'payahead' ),
					'value' => esc_html( wp_date( get_option( 'date_format' ), $due ) ),
				);
			}
		} else {
			$rows['payahead_balance'] = array(
				'label' => __( 'Balance:', 'payahead' ),
				'value' => esc_html__( 'Paid in full', 'payahead' ),
			);
		}
		return $rows;
	}
}
