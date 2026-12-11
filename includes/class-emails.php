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
		$emails['Payahead_Email_Preorder']        = new Emails\Email_Preorder();
		$emails['Payahead_Email_Preorder_Admin']  = new Emails\Email_Preorder_Admin();
		$emails['Payahead_Email_Released']        = new Emails\Email_Released();
		$emails['Payahead_Email_Deposit']         = new Emails\Email_Deposit();
		$emails['Payahead_Email_Payment_Request'] = new Emails\Email_Payment_Request();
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
	 * @param \WC_Order $parent Original order.
	 * @param array     $args   Arguments.
	 */
	public static function payment_request( $child, $parent, $args = array() ) {
		$e = self::get( 'Payahead_Email_Payment_Request' );
		if ( $e ) {
			$e->trigger( $child->get_id(), $child );
		}
	}
}
