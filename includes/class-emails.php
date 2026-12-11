<?php
/**
 * Emails, sent through WooCommerce's email system (WooCommerce → Settings → Emails).
 *
 * @package Payahead
 */

namespace Payahead;

defined( 'ABSPATH' ) || exit;

/**
 * Emails.
 */
class Emails {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_email_classes', array( __CLASS__, 'classes' ) );
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'status_changed' ), 20, 4 );
		add_action( 'payahead_order_released', array( __CLASS__, 'released' ) );
		add_action( 'payahead_payment_order_created', array( __CLASS__, 'payment_request' ), 10, 3 );
		add_action( 'payahead_payment_received', array( __CLASS__, 'payment_received' ) );
		// A balance payment is not a new order and ships nothing: our own emails replace these.
		foreach ( array( 'new_order', 'customer_processing_order', 'customer_completed_order', 'customer_on_hold_order' ) as $id ) {
			add_filter( 'woocommerce_email_enabled_' . $id, array( __CLASS__, 'skip_payment_orders' ), 10, 2 );
		}
	}

	/**
	 * Register our email classes.
	 *
	 * @param array $emails Emails.
	 * @return array
	 */
	public static function classes( $emails ) {
		require_once PAYAHEAD_DIR . 'includes/emails/class-email-base.php';
		require_once PAYAHEAD_DIR . 'includes/emails/class-email-preorder.php';
		require_once PAYAHEAD_DIR . 'includes/emails/class-email-preorder-admin.php';
		require_once PAYAHEAD_DIR . 'includes/emails/class-email-released.php';
		require_once PAYAHEAD_DIR . 'includes/emails/class-email-deposit.php';
		require_once PAYAHEAD_DIR . 'includes/emails/class-email-payment-request.php';
		require_once PAYAHEAD_DIR . 'includes/emails/class-email-payment-received.php';
		require_once PAYAHEAD_DIR . 'includes/emails/class-email-payment-admin.php';
		$emails['Payahead_Email_Preorder']         = new Emails\Email_Preorder();
		$emails['Payahead_Email_Preorder_Admin']   = new Emails\Email_Preorder_Admin();
		$emails['Payahead_Email_Released']         = new Emails\Email_Released();
		$emails['Payahead_Email_Deposit']          = new Emails\Email_Deposit();
		$emails['Payahead_Email_Payment_Request']  = new Emails\Email_Payment_Request();
		$emails['Payahead_Email_Payment_Received'] = new Emails\Email_Payment_Received();
		$emails['Payahead_Email_Payment_Admin']    = new Emails\Email_Payment_Admin();
		return $emails;
	}

	/**
	 * An email object by our key.
	 *
	 * @param string $key Class key.
	 * @return \WC_Email|null
	 */
	public static function get( $key ) {
		$all = WC()->mailer()->get_emails();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Send on status changes into our statuses.
	 *
	 * @param int       $order_id Order id.
	 * @param string    $from     Old status.
	 * @param string    $to       New status.
	 * @param \WC_Order $order    Order.
	 */
	public static function status_changed( $order_id, $from, $to, $order ) {
		$fresh = in_array( $from, array( 'pending', 'failed', 'on-hold', 'checkout-draft' ), true );
		if ( Statuses::PREORDERED === $to && $fresh ) {
			$e = self::get( 'Payahead_Email_Preorder' );
			if ( $e ) {
				$e->trigger( $order_id, $order );
			}
			$e = self::get( 'Payahead_Email_Preorder_Admin' );
			if ( $e ) {
				$e->trigger( $order_id, $order );
			}
		}
		if ( Statuses::PARTIAL === $to && $fresh ) {
			$e = self::get( 'Payahead_Email_Deposit' );
			if ( $e ) {
				$e->trigger( $order_id, $order );
			}
			// WooCommerce's own "New order" email only listens for Processing, Completed and On hold.
			$e = self::get( 'WC_Email_New_Order' );
			if ( $e ) {
				$e->trigger( $order_id, $order );
			}
		}
	}

	/**
	 * Tell the customer their pre-order is available.
	 *
	 * @param \WC_Order $order Order.
	 */
	public static function released( $order ) {
		$e = self::get( 'Payahead_Email_Released' );
		if ( $e ) {
			$e->trigger( $order->get_id(), $order );
		}
	}

	/**
	 * Send the customer a payment request.
	 *
	 * @param \WC_Order $child  Payment order.
	 * @param \WC_Order $parent_order Original order.
	 * @param array     $args   Arguments.
	 */
	public static function payment_request( $child, $parent_order, $args = array() ) {
		$e = self::get( 'Payahead_Email_Payment_Request' );
		if ( $e ) {
			$e->trigger( $child->get_id(), $child );
		}
	}

	/**
	 * Tell the customer and the store a balance payment came in.
	 *
	 * @param \WC_Order $child Payment order.
	 */
	public static function payment_received( $child ) {
		foreach ( array( 'Payahead_Email_Payment_Received', 'Payahead_Email_Payment_Admin' ) as $key ) {
			$e = self::get( $key );
			if ( $e ) {
				$e->trigger( $child->get_id(), $child );
			}
		}
	}

	/**
	 * Turn WooCommerce's order emails off for balance payment orders.
	 *
	 * @param bool           $enabled Enabled.
	 * @param \WC_Order|null $order   Order.
	 * @return bool
	 */
	public static function skip_payment_orders( $enabled, $order = null ) {
		return Orders::is_payment_order( $order ) ? false : $enabled;
	}
}
