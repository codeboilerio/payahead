<?php
/**
 * Releasing pre-orders: on the release date (Action Scheduler), when a "when available" product's pre-order is
 * turned off, or by hand. A released product sells normally; its pre-ordered orders move on and the customers
 * are told.
 *
 * @package Payahead
 */

namespace Payahead;

defined( 'ABSPATH' ) || exit;

/**
 * Release.
 */
class Release {

	const GROUP   = 'payahead';
	const PRODUCT = 'payahead_release_product';
	const ORDERS  = 'payahead_release_orders';
	const SWEEP   = 'payahead_sweep';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( self::PRODUCT, array( __CLASS__, 'release_product' ) );
		add_action( self::ORDERS, array( __CLASS__, 'release_orders' ) );
		add_action( self::SWEEP, array( __CLASS__, 'sweep' ) );
		add_action( 'init', array( __CLASS__, 'ensure_sweep' ), 20 );
	}

	/**
	 * Activation: nothing to do before WooCommerce loads; the sweep is scheduled on init.
	 */
	public static function activate() {
		update_option( 'payahead_version', PAYAHEAD_VERSION, false );
	}

	/**
	 * Deactivation: stop our scheduled actions (pending release dates are rebuilt by the sweep on reactivation).
	 */
	public static function deactivate() {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( self::SWEEP, array(), self::GROUP );
			as_unschedule_all_actions( self::PRODUCT, null, self::GROUP );
		}
	}

	/**
	 * Hourly sweep catches release dates that passed while a scheduled action was missed.
	 */
	public static function ensure_sweep() {
		if ( ! function_exists( 'as_has_scheduled_action' ) || as_has_scheduled_action( self::SWEEP, array(), self::GROUP ) ) {
			return;
		}
		as_schedule_recurring_action( time() + 300, HOUR_IN_SECONDS, self::SWEEP, array(), self::GROUP );
	}

	/**
	 * After a product or variation is saved from the edit screen.
	 *
	 * @param \WC_Product $product      Product (not saved yet).
	 * @param bool        $was_preorder It was a pre-order before this save.
	 */
	public static function after_save( $product, $was_preorder ) {
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			return;
		}
		$id   = $product->get_id();
		$args = array( (int) $id );
		as_unschedule_all_actions( self::PRODUCT, $args, self::GROUP );
		$now_pre = 'yes' === $product->get_meta( '_payahead_preorder' );
		$ts      = absint( $product->get_meta( '_payahead_release' ) );
		if ( $now_pre && $ts > time() ) {
			as_schedule_single_action( $ts, self::PRODUCT, $args, self::GROUP );
		} elseif ( $now_pre && $ts ) {
			// The date is already past: release as soon as the save finishes.
			as_schedule_single_action( time(), self::PRODUCT, $args, self::GROUP );
		} elseif ( $was_preorder && ! $now_pre ) {
			// Pre-order turned off by hand: the orders waiting for it are released.
			as_enqueue_async_action( self::ORDERS, $args, self::GROUP );
		}
	}

	/**
	 * Release a product on its date.
	 *
	 * @param int $product_id Product or variation id.
	 */
	public static function release_product( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product || 'yes' !== $product->get_meta( '_payahead_preorder' ) ) {
			return;
		}
		$ts = absint( $product->get_meta( '_payahead_release' ) );
		if ( ! $ts || $ts > time() + 60 ) {
			return; // "When available" or the date moved later.
		}
		$product->update_meta_data( '_payahead_preorder', 'no' );
		$product->update_meta_data( '_payahead_released_at', time() );
		$product->save();

		/**
		 * Fires when a pre-order product is released.
		 *
		 * @param \WC_Product $product Product or variation.
		 */
		do_action( 'payahead_product_released', $product );
		self::release_orders( $product_id );
	}

	/**
	 * Release a product now (Pre-orders screen).
	 *
	 * @param int $product_id Product or variation id.
	 * @return int Orders released.
	 */
	public static function release_now( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return 0;
		}
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( self::PRODUCT, array( (int) $product_id ), self::GROUP );
		}
		$product->update_meta_data( '_payahead_preorder', 'no' );
		$product->update_meta_data( '_payahead_released_at', time() );
		$product->save();
		do_action( 'payahead_product_released', $product ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment -- Documented in release_product().
		return self::release_orders( $product_id );
	}

	/**
	 * Pre-ordered orders that hold a product.
	 *
	 * @param int $product_id Product or variation id.
	 * @return \WC_Order[]
	 */
	public static function orders_for( $product_id ) {
		$out  = array();
		$page = 1;
		do {
			$orders = wc_get_orders(
				array(
					'status' => array( Statuses::PREORDERED ),
					'limit'  => 100,
					'paged'  => $page,
					'type'   => 'shop_order',
				)
			);
			foreach ( $orders as $order ) {
				foreach ( Orders::unreleased_lines( $order ) as $item ) {
					if ( (int) $product_id === (int) $item->get_variation_id() || (int) $product_id === (int) $item->get_product_id() ) {
						$out[ $order->get_id() ] = $order;
						break;
					}
				}
			}
			++$page;
			$more = 100 === count( $orders );
		} while ( $more );
		return $out;
	}

	/**
	 * Release every pre-ordered order line for a product.
	 *
	 * @param int $product_id Product or variation id.
	 * @return int Orders released.
	 */
	public static function release_orders( $product_id ) {
		$count = 0;
		foreach ( self::orders_for( $product_id ) as $order ) {
			foreach ( Orders::unreleased_lines( $order ) as $item ) {
				if ( (int) $product_id === (int) $item->get_variation_id() || (int) $product_id === (int) $item->get_product_id() ) {
					Orders::mark_released( $item );
				}
			}
			$order = wc_get_order( $order->get_id() );
			if ( ! Orders::has_unreleased_preorder( $order ) ) {
				self::release_order( $order );
				++$count;
			}
		}
		return $count;
	}

	/**
	 * Move a pre-ordered order on: to Partially paid when a balance is left, else Processing.
	 *
	 * @param \WC_Order $order Order.
	 * @param bool      $force Release every pre-order line too (by hand from the order screen).
	 */
	public static function release_order( $order, $force = false ) {
		if ( $force ) {
			foreach ( Orders::unreleased_lines( $order ) as $item ) {
				Orders::mark_released( $item );
			}
			$order = wc_get_order( $order->get_id() );
		}
		if ( ! $order->has_status( Statuses::PREORDERED ) ) {
			return;
		}
		$order->update_status( Statuses::target( $order, 'processing' ), __( 'Payahead: pre-order released.', 'payahead' ) );

		/**
		 * Fires when a pre-ordered order is released (Payahead sends the customer the "available now" email;
		 * Payahead Pro asks for payment of orders that pay on release).
		 *
		 * @param \WC_Order $order Order.
		 */
		do_action( 'payahead_order_released', $order );
	}

	/**
	 * Release every product whose date has passed.
	 */
	public static function sweep() {
		$ids = get_posts(
			array(
				'post_type'      => array( 'product', 'product_variation' ),
				'post_status'    => 'any',
				'fields'         => 'ids',
				'posts_per_page' => 200, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- Bounded: ids of pre-order products only.
				'no_found_rows'  => true,
				// A small, indexed set: only products marked as pre-orders.
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'AND',
					array(
						'key'   => '_payahead_preorder',
						'value' => 'yes',
					),
					array(
						'key'     => '_payahead_release',
						'value'   => array( 1, time() ),
						'compare' => 'BETWEEN',
						'type'    => 'NUMERIC',
					),
				),
			)
		);
		foreach ( $ids as $id ) {
			self::release_product( $id );
		}
	}
}
