<?php
/**
 * Order statuses "Pre-ordered" and "Partially paid", and where paid orders go.
 *
 * @package Payahead
 */

namespace Payahead;

defined( 'ABSPATH' ) || exit;

/**
 * Statuses.
 */
class Statuses {

	const PREORDERED = 'pa-pre-ordered';
	const PARTIAL    = 'pa-partial';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 9 );
		add_filter( 'wc_order_statuses', array( __CLASS__, 'add' ) );
		add_filter( 'woocommerce_order_is_paid_statuses', array( __CLASS__, 'paid' ) );
		add_filter( 'woocommerce_reports_order_statuses', array( __CLASS__, 'reports' ) );
		add_filter( 'woocommerce_analytics_excluded_statuses', array( __CLASS__, 'not_excluded' ) );
		add_filter( 'woocommerce_payment_complete_order_status', array( __CLASS__, 'after_payment' ), 20, 3 );
		add_filter( 'woocommerce_valid_order_statuses_for_order_again', array( __CLASS__, 'order_again' ) );
		add_action( 'admin_head', array( __CLASS__, 'style' ) );
	}

	/**
	 * Labels.
	 *
	 * @return array Status (without wc-) => label.
	 */
	public static function labels() {
		return array(
			self::PREORDERED => _x( 'Pre-ordered', 'Order status', 'payahead' ),
			self::PARTIAL    => _x( 'Partially paid', 'Order status', 'payahead' ),
		);
	}

	/**
	 * Register the statuses (needed for orders stored as posts).
	 */
	public static function register() {
		register_post_status(
			'wc-' . self::PREORDERED,
			array(
				'label'                     => _x( 'Pre-ordered', 'Order status', 'payahead' ),
				'public'                    => false,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: number of orders. */
				'label_count'               => _n_noop( 'Pre-ordered <span class="count">(%s)</span>', 'Pre-ordered <span class="count">(%s)</span>', 'payahead' ),
			)
		);
		register_post_status(
			'wc-' . self::PARTIAL,
			array(
				'label'                     => _x( 'Partially paid', 'Order status', 'payahead' ),
				'public'                    => false,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: number of orders. */
				'label_count'               => _n_noop( 'Partially paid <span class="count">(%s)</span>', 'Partially paid <span class="count">(%s)</span>', 'payahead' ),
			)
		);
	}

	/**
	 * Add to WooCommerce's list, after "Processing".
	 *
	 * @param array $statuses Statuses.
	 * @return array
	 */
	public static function add( $statuses ) {
		$out = array();
		foreach ( $statuses as $k => $label ) {
			$out[ $k ] = $label;
			if ( 'wc-processing' === $k ) {
				foreach ( self::labels() as $s => $l ) {
					$out[ 'wc-' . $s ] = $l;
				}
			}
		}
		foreach ( self::labels() as $s => $l ) {
			if ( ! isset( $out[ 'wc-' . $s ] ) ) {
				$out[ 'wc-' . $s ] = $l;
			}
		}
		return $out;
	}

	/**
	 * Both statuses mean money was received.
	 *
	 * @param array $statuses Statuses.
	 * @return array
	 */
	public static function paid( $statuses ) {
		return array_merge( (array) $statuses, array_keys( self::labels() ) );
	}

	/**
	 * Count them in reports.
	 *
	 * @param array|false $statuses Statuses.
	 * @return array|false
	 */
	public static function reports( $statuses ) {
		return is_array( $statuses ) ? array_merge( $statuses, array_keys( self::labels() ) ) : $statuses;
	}

	/**
	 * Keep them in Analytics.
	 *
	 * @param array $statuses Excluded statuses.
	 * @return array
	 */
	public static function not_excluded( $statuses ) {
		return array_values( array_diff( (array) $statuses, array_keys( self::labels() ) ) );
	}

	/**
	 * "Order again" works for these orders too.
	 *
	 * @param array $statuses Statuses.
	 * @return array
	 */
	public static function order_again( $statuses ) {
		return array_merge( (array) $statuses, array_keys( self::labels() ) );
	}

	/**
	 * After payment: a balance payment completes; an order with unreleased pre-orders becomes Pre-ordered; an
	 * order with a balance left becomes Partially paid.
	 *
	 * @param string         $status   Status WooCommerce would use.
	 * @param int            $order_id Order id.
	 * @param \WC_Order|null $order    Order.
	 * @return string
	 */
	public static function after_payment( $status, $order_id, $order = null ) {
		$order = $order instanceof \WC_Order ? $order : wc_get_order( $order_id );
		if ( ! $order ) {
			return $status;
		}
		if ( Orders::is_payment_order( $order ) ) {
			return 'completed';
		}
		return self::target( $order, $status );
	}

	/**
	 * The status a paid order should hold now.
	 *
	 * @param \WC_Order $order    Order.
	 * @param string    $fallback Status when neither applies.
	 * @return string
	 */
	public static function target( $order, $fallback = 'processing' ) {
		if ( Orders::has_unreleased_preorder( $order ) ) {
			return self::PREORDERED;
		}
		if ( Orders::remaining_ex( $order ) > 0 ) {
			return self::PARTIAL;
		}
		return $fallback;
	}

	/**
	 * Status colours in the orders list (solid, no brown).
	 */
	public static function style() {
		echo '<style>.order-status.status-' . esc_attr( self::PREORDERED ) . '{background:#e5e5fb;color:#2e2e8f}.order-status.status-' . esc_attr( self::PARTIAL ) . '{background:#d9f3f6;color:#0b5560}</style>';
	}
}
