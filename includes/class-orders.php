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
		add_filter( 'woocommerce_thankyou_order_received_title', array( __CLASS__, 'thankyou_title' ), 20, 2 );
		add_filter( 'woocommerce_thankyou_order_received_text', array( __CLASS__, 'thankyou_text' ), 20, 2 );
	}

	/**
	 * Thank-you page title for a balance payment ("Payment received", not "Order completed").
	 *
	 * @param string         $title Title.
	 * @param \WC_Order|null $order Order.
	 * @return string
	 */
	public static function thankyou_title( $title, $order = null ) {
		return self::is_payment_order( $order ) ? __( 'Payment received', 'payahead' ) : $title;
	}

	/**
	 * Thank-you page text for a balance payment.
	 *
	 * @param string         $text  Text.
	 * @param \WC_Order|null $order Order.
	 * @return string
	 */
	public static function thankyou_text( $text, $order = null ) {
		$parent = self::parent_of( $order );
		if ( ! $parent || ! $order->is_paid() ) {
			return $text;
		}
		/* translators: %s: order number. */
		$text = sprintf( __( 'Thank you. Your payment toward order #%s has been received.', 'payahead' ), $parent->get_order_number() );
		$left = self::remaining_display( $parent );
		if ( $left > 0 ) {
			/* translators: %s: amount. */
			$text .= ' ' . sprintf( __( 'Still to pay on that order: %s.', 'payahead' ), Money::text( $left, array( 'currency' => $parent->get_currency() ) ) );
		}
		return esc_html( $text );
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
	 * The original order a payment order belongs to.
	 *
	 * @param \WC_Order $order Order.
	 * @return \WC_Order|null Null when the order is not a payment order or its parent is gone.
	 */
	public static function parent_of( $order ) {
		if ( ! self::is_payment_order( $order ) ) {
			return null;
		}
		$parent = wc_get_order( (int) $order->get_meta( '_payahead_parent' ) );
		return $parent instanceof \WC_Order ? $parent : null;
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
	 * Mark a pre-order line released, and say so on the line the customer sees.
	 *
	 * @param \WC_Order_Item_Product $item Line.
	 */
	public static function mark_released( $item ) {
		$item->update_meta_data( '_payahead_released', time() );
		/* translators: %s: date. */
		$text = sprintf( __( 'Released %s', 'payahead' ), wp_date( get_option( 'date_format' ) ) );
		$item->update_meta_data( __( 'Pre-order', 'payahead' ), $text );
		$item->save();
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
