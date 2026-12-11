<?php
/**
 * Balance payments: a separate WooCommerce order for the balance (or part of it), paid through the normal
 * "pay for order" page with any payment method; when it is paid, the original order is updated.
 *
 * @package Payahead
 */

namespace Payahead;

defined( 'ABSPATH' ) || exit;

/**
 * Balance.
 */
class Balance {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'woocommerce_order_status_completed', array( __CLASS__, 'paid' ), 20, 2 );
		add_action( 'woocommerce_order_status_processing', array( __CLASS__, 'paid' ), 20, 2 );
		add_filter( 'woocommerce_can_reduce_order_stock', array( __CLASS__, 'no_stock_change' ), 20, 2 );
		add_filter( 'woocommerce_can_restore_order_stock', array( __CLASS__, 'no_stock_change' ), 20, 2 );
		add_filter( 'woocommerce_prevent_adjust_line_item_product_stock', array( __CLASS__, 'no_line_stock_change' ), 20, 2 );
		add_filter( 'woocommerce_order_needs_shipping_address', array( __CLASS__, 'no_shipping' ), 20, 2 );
	}

	/**
	 * Create a payment order for some or all of the remaining balance.
	 *
	 * @param \WC_Order  $parent Original order.
	 * @param float|null $amount Amount before tax, or null for everything that is left.
	 * @param array      $args   label (shown on the lines), due (Unix time), kind (balance, release, instalment).
	 * @return \WC_Order|\WP_Error
	 */
	public static function create( $parent, $amount = null, array $args = array() ) {
		$args   = wp_parse_args(
			$args,
			array(
				'label' => __( 'Balance', 'payahead' ),
				'due'   => 0,
				'kind'  => 'balance',
			)
		);
		$lines  = Orders::remaining_lines( $parent );
		$remain = array_sum( $lines );
		if ( $remain <= 0 ) {
			return new \WP_Error( 'payahead_nothing_due', __( 'Nothing is left to pay on this order.', 'payahead' ) );
		}
		$open = Orders::open_payment_order( $parent );
		if ( $open && 'instalment' !== $args['kind'] ) {
			return $open;
		}
		$amount = null === $amount ? $remain : min( (float) $amount, $remain );
		$shares = Money::share( $amount, $lines, wc_get_price_decimals() );

		$child = wc_create_order(
			array(
				'customer_id' => $parent->get_customer_id(),
				'created_via' => 'payahead',
			)
		);
		if ( is_wp_error( $child ) ) {
			return $child;
		}
		$child->set_currency( $parent->get_currency() );
		$child->set_prices_include_tax( $parent->get_prices_include_tax() );
		$child->set_address( $parent->get_address( 'billing' ), 'billing' );
		$child->set_address( $parent->get_address( 'shipping' ), 'shipping' );
		$child->set_customer_ip_address( $parent->get_customer_ip_address() );
		$child->set_customer_user_agent( $parent->get_customer_user_agent() );

		foreach ( $shares as $item_id => $share ) {
			$src = $parent->get_item( $item_id );
			if ( ! $src || $share <= 0 ) {
				continue;
			}
			$line = new \WC_Order_Item_Product();
			$line->set_props(
				array(
					'name'         => $src->get_name(),
					'product_id'   => $src->get_product_id(),
					'variation_id' => $src->get_variation_id(),
					'quantity'     => $src->get_quantity(),
					'tax_class'    => $src->get_tax_class(),
					'subtotal'     => $share,
					'total'        => $share,
				)
			);
			$line->add_meta_data( '_payahead_parent_item', $item_id, true );
			$line->add_meta_data(
				$args['label'],
				/* translators: %s: original order number. */
				sprintf( __( 'for order #%s', 'payahead' ), $parent->get_order_number() ),
				true
			);
			$child->add_item( $line );
		}
		$child->update_meta_data( '_payahead_parent', $parent->get_id() );
		$child->update_meta_data( '_payahead_kind', sanitize_key( $args['kind'] ) );
		if ( $args['due'] ) {
			$child->update_meta_data( '_payahead_due', (int) $args['due'] );
		}
		$child->calculate_totals( true );
		$child->set_status( 'pending' );
		$child->save();

		$ids   = array_filter( array_map( 'absint', (array) $parent->get_meta( '_payahead_children' ) ) );
		$ids[] = $child->get_id();
		$parent->update_meta_data( '_payahead_children', array_values( array_unique( $ids ) ) );
		$parent->add_order_note(
			sprintf(
				/* translators: 1: payment order number, 2: amount. */
				__( 'Payahead: payment request #%1$s created for %2$s.', 'payahead' ),
				$child->get_order_number(),
				wp_strip_all_tags( wc_price( $child->get_total(), array( 'currency' => $child->get_currency() ) ) )
			)
		);
		$parent->save();

		/**
		 * Fires after a balance or instalment payment order is created. Payahead sends the payment request email.
		 *
		 * @param \WC_Order $child  Payment order.
		 * @param \WC_Order $parent Original order.
		 * @param array     $args   Arguments.
		 */
		do_action( 'payahead_payment_order_created', $child, $parent, $args );
		return $child;
	}

	/**
	 * A payment order was paid (or marked paid): add it to the original order.
	 *
	 * @param int            $order_id Order id.
	 * @param \WC_Order|null $order    Order.
	 */
	public static function paid( $order_id, $order = null ) {
		$child = $order instanceof \WC_Order ? $order : wc_get_order( $order_id );
		if ( ! Orders::is_payment_order( $child ) || 'yes' === $child->get_meta( '_payahead_applied' ) ) {
			return;
		}
		$parent = wc_get_order( (int) $child->get_meta( '_payahead_parent' ) );
		if ( ! $parent ) {
			return;
		}
		foreach ( $child->get_items() as $line ) {
			$src = $parent->get_item( (int) $line->get_meta( '_payahead_parent_item' ) );
			if ( ! $src ) {
				continue;
			}
			$src->update_meta_data( '_payahead_balance_paid_ex', wc_format_decimal( (float) $src->get_meta( '_payahead_balance_paid_ex' ) + (float) $line->get_subtotal(), wc_get_price_decimals() ) );
			$src->save();
		}
		$child->update_meta_data( '_payahead_applied', 'yes' );
		$child->save_meta_data();

		$parent = wc_get_order( $parent->get_id() );
		$parent->add_order_note(
			sprintf(
				/* translators: 1: payment order number, 2: amount. */
				__( 'Payahead: payment #%1$s of %2$s received.', 'payahead' ),
				$child->get_order_number(),
				wp_strip_all_tags( wc_price( $child->get_total(), array( 'currency' => $child->get_currency() ) ) )
			)
		);
		if ( Orders::remaining_ex( $parent ) <= 0 && $parent->has_status( Statuses::PARTIAL ) ) {
			$parent->update_status( 'processing', __( 'Payahead: balance paid in full.', 'payahead' ) );
		} else {
			$parent->save();
		}

		/**
		 * Fires after a payment order is added to its original order.
		 *
		 * @param \WC_Order $child  Payment order.
		 * @param \WC_Order $parent Original order.
		 */
		do_action( 'payahead_payment_received', $child, $parent );
	}

	/**
	 * Payment orders never change stock: the original order already did.
	 *
	 * @param bool      $can   Can change.
	 * @param \WC_Order $order Order.
	 * @return bool
	 */
	public static function no_stock_change( $can, $order ) {
		return Orders::is_payment_order( $order ) ? false : $can;
	}

	/**
	 * Same, for line edits on the admin order screen.
	 *
	 * @param bool                   $prevent Prevent.
	 * @param \WC_Order_Item_Product $item    Item.
	 * @return bool
	 */
	public static function no_line_stock_change( $prevent, $item ) {
		return $prevent || ( $item instanceof \WC_Order_Item_Product && $item->get_meta( '_payahead_parent_item' ) );
	}

	/**
	 * Payment orders don't ship anything.
	 *
	 * @param bool      $needs Needs shipping address.
	 * @param \WC_Order $order Order.
	 * @return bool
	 */
	public static function no_shipping( $needs, $order ) {
		return Orders::is_payment_order( $order ) ? false : $needs;
	}
}
