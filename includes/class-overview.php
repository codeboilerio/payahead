<?php
/**
 * WooCommerce → Pre-orders & deposits: products on pre-order (with "Release now") and orders with a balance left.
 * Built on the Codeboiler UI kit, loaded on this screen only.
 *
 * @package Payahead
 */

namespace Payahead;

defined( 'ABSPATH' ) || exit;

/**
 * Overview screen.
 */
class Overview {

	const PAGE   = 'payahead';
	const ACTION = 'payahead_release_now';

	/**
	 * Screen hook suffix.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'release' ) );
	}

	/**
	 * Menu item.
	 */
	public static function menu() {
		self::$hook = (string) add_submenu_page( 'woocommerce', __( 'Pre-orders & deposits', 'payahead' ), __( 'Pre-orders', 'payahead' ), 'edit_shop_orders', self::PAGE, array( __CLASS__, 'page' ) );
	}

	/**
	 * Kit assets on this screen only.
	 *
	 * @param string $hook Current screen.
	 */
	public static function assets( $hook ) {
		if ( $hook !== self::$hook ) {
			return;
		}
		Kit::enqueue();
		wp_enqueue_style( 'payahead-admin', PAYAHEAD_URL . 'assets/admin/overview.css', array( 'payahead-cb-ui' ), PAYAHEAD_VERSION );
	}

	/**
	 * Screen URL.
	 *
	 * @param array $args Query args.
	 * @return string
	 */
	public static function url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::PAGE ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Products and variations on pre-order.
	 *
	 * @return \WC_Product[]
	 */
	public static function preorder_products() {
		$ids = get_posts(
			array(
				'post_type'      => array( 'product', 'product_variation' ),
				'post_status'    => array( 'publish', 'private', 'draft', 'pending', 'future' ),
				'fields'         => 'ids',
				'posts_per_page' => 500, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- Bounded: ids of pre-order products only.
				'no_found_rows'  => true,
				'meta_key'       => '_payahead_preorder', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => 'yes', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		$out = array();
		foreach ( $ids as $id ) {
			$p = wc_get_product( $id );
			if ( $p ) {
				$out[ $id ] = $p;
			}
		}
		return $out;
	}

	/**
	 * Pre-ordered units and orders per product or variation id.
	 *
	 * @return array Id => [orders, units].
	 */
	public static function waiting() {
		$out    = array();
		$orders = wc_get_orders(
			array(
				'status' => array( Statuses::PREORDERED ),
				'limit'  => 1000,
				'type'   => 'shop_order',
			)
		);
		foreach ( $orders as $order ) {
			foreach ( Orders::unreleased_lines( $order ) as $item ) {
				$id = $item->get_variation_id() ? $item->get_variation_id() : $item->get_product_id();
				if ( ! isset( $out[ $id ] ) ) {
					$out[ $id ] = array(
						'orders' => array(),
						'units'  => 0,
					);
				}
				$out[ $id ]['orders'][ $order->get_id() ] = true;
				$out[ $id ]['units']                     += (int) $item->get_quantity();
			}
		}
		return $out;
	}

	/**
	 * Orders with a balance left.
	 *
	 * @return \WC_Order[]
	 */
	public static function balance_orders() {
		$orders = wc_get_orders(
			array(
				'status' => array( Statuses::PARTIAL, Statuses::PREORDERED ),
				'limit'  => 500,
				'type'   => 'shop_order',
			)
		);
		return array_filter(
			$orders,
			static function ( $o ) {
				return Orders::remaining_ex( $o ) > 0;
			}
		);
	}

	/**
	 * Release a product from this screen.
	 */
	public static function release() {
		$id = isset( $_POST['product'] ) ? absint( $_POST['product'] ) : 0;
		check_admin_referer( self::ACTION . $id );
		if ( ! current_user_can( 'edit_products' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'payahead' ), 403 );
		}
		$n = Release::release_now( $id );
		wp_safe_redirect( self::url( array( 'released' => $n ) ) );
		exit;
	}

	/**
	 * Status chip for a balance order.
	 *
	 * @param \WC_Order $order Order.
	 * @return string
	 */
	private static function chip( $order ) {
		$open = Orders::open_payment_order( $order );
		if ( $open ) {
			return '<span class="cb-chip cb-chip--info cb-chip--dot">' . esc_html__( 'Payment requested', 'payahead' ) . '</span>';
		}
		if ( $order->has_status( Statuses::PREORDERED ) ) {
			return '<span class="cb-chip cb-chip--muted cb-chip--dot">' . esc_html__( 'Waiting for release', 'payahead' ) . '</span>';
		}
		return '<span class="cb-chip cb-chip--warn cb-chip--dot">' . esc_html__( 'Not requested yet', 'payahead' ) . '</span>';
	}

	/**
	 * The screen.
	 */
	public static function page() {
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}
		$products = self::preorder_products();
		$waiting  = self::waiting();
		$balances = self::balance_orders();
		$view     = isset( $_GET['view'] ) && 'balances' === $_GET['view'] ? 'balances' : 'preorders'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view switch.
		$released = isset( $_GET['released'] ) ? absint( $_GET['released'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only result count.

		$units = 0;
		$open  = array();
		foreach ( $waiting as $w ) {
			$units += $w['units'];
			$open  += $w['orders'];
		}
		$owed = 0.0;
		foreach ( $balances as $o ) {
			$owed += Orders::remaining_display( $o );
		}

		// WordPress moves admin notices to just after .wp-header-end, so it stays above our .cb box.
		echo '<div class="wrap payahead-wrap"><hr class="wp-header-end">';
		if ( null !== $released ) {
			/* translators: %d: number of orders. */
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( _n( 'Released. %d order moved on and its customer was emailed.', 'Released. %d orders moved on and their customers were emailed.', $released, 'payahead' ), $released ) ) . '</p></div>';
		}
		echo '<div class="cb" data-theme="light"><div class="cb-stack">';
		self::header(
			__( 'Pre-orders & deposits', 'payahead' ),
			__( 'Products on pre-order, the orders waiting for them, and deposit balances still to collect.', 'payahead' ),
			'<a class="cb-btn" href="' . esc_url( admin_url( 'edit.php?post_type=product' ) ) . '">' . esc_html__( 'Put a product on pre-order', 'payahead' ) . '</a>'
		);

		echo '<div class="cb-stats">';
		self::stat( __( 'Products on pre-order', 'payahead' ), number_format_i18n( count( $products ) ) );
		self::stat( __( 'Orders waiting for release', 'payahead' ), number_format_i18n( count( $open ) ) );
		self::stat( __( 'Units pre-ordered', 'payahead' ), number_format_i18n( $units ) );
		self::stat( __( 'Balances left to collect', 'payahead' ), Money::text( $owed ) );
		echo '</div>';

		echo '<nav class="cb-tabs payahead-views" aria-label="' . esc_attr__( 'Views', 'payahead' ) . '">';
		echo '<a href="' . esc_url( self::url() ) . '"' . ( 'preorders' === $view ? ' aria-current="page"' : '' ) . '>' . esc_html__( 'Pre-order products', 'payahead' ) . '</a>';
		echo '<a href="' . esc_url( self::url( array( 'view' => 'balances' ) ) ) . '"' . ( 'balances' === $view ? ' aria-current="page"' : '' ) . '>' . esc_html__( 'Balances', 'payahead' ) . ' <span class="cb-count-badge">' . esc_html( number_format_i18n( count( $balances ) ) ) . '</span></a>';
		echo '</nav>';

		if ( 'preorders' === $view ) {
			self::preorders_table( $products, $waiting );
		} else {
			self::balances_table( $balances );
		}
		self::support();
		echo '</div></div></div>';
	}

	/**
	 * Kit page header: { Payahead } label, title, one-line description, main action on the right.
	 * Public so Payahead Pro draws its screens the same way.
	 *
	 * @param string $title  Page title.
	 * @param string $desc   One-line description.
	 * @param string $action Escaped HTML of the main action, or ''.
	 */
	public static function header( $title, $desc, $action = '' ) {
		echo '<header class="cb-pagehead payahead-head"><div><span class="cb-eyebrow">Payahead</span><h1 class="cb-h1">' . esc_html( $title ) . '</h1><p>' . esc_html( $desc ) . '</p></div>';
		if ( '' !== $action ) {
			echo '<div class="cb-row">' . wp_kses_post( $action ) . '</div>';
		}
		echo '</header>';
	}

	/**
	 * Support line at the foot of our screens.
	 */
	public static function support() {
		echo '<p class="cb-muted payahead-support">' . esc_html__( 'Questions or a problem?', 'payahead' ) . ' <a href="mailto:support@codeboiler.io">' . esc_html__( 'Email Codeboiler support', 'payahead' ) . '</a></p>';
	}

	/**
	 * One stat card.
	 *
	 * @param string $label Label.
	 * @param string $value Value.
	 */
	private static function stat( $label, $value ) {
		echo '<div class="cb-stat"><span class="cb-stat__label">' . esc_html( $label ) . '</span><span class="cb-stat__value">' . esc_html( $value ) . '</span></div>';
	}

	/**
	 * Pre-order products table.
	 *
	 * @param \WC_Product[] $products Products.
	 * @param array         $waiting  Waiting orders.
	 */
	private static function preorders_table( array $products, array $waiting ) {
		if ( ! $products ) {
			echo '<div class="cb-card"><div class="cb-empty"><h2 class="cb-h2">' . esc_html__( 'No products on pre-order', 'payahead' ) . '</h2>';
			echo '<p>' . esc_html__( 'Open a product, go to the “Pre-order & deposit” tab in Product data, and tick Pre-order. For a variable product, tick it on the variation.', 'payahead' ) . '</p>';
			echo '<div class="cb-row"><a class="cb-btn cb-btn--secondary" href="' . esc_url( admin_url( 'edit.php?post_type=product' ) ) . '">' . esc_html__( 'Go to products', 'payahead' ) . '</a></div></div></div>';
			return;
		}
		echo '<div class="cb-table-wrap"><table class="cb-table cb-table--stack"><caption class="cb-sr">' . esc_html__( 'Products on pre-order', 'payahead' ) . '</caption><thead><tr>';
		echo '<th>' . esc_html__( 'Product', 'payahead' ) . '</th><th>' . esc_html__( 'Release', 'payahead' ) . '</th><th class="is-num">' . esc_html__( 'Orders', 'payahead' ) . '</th><th class="is-num">' . esc_html__( 'Units', 'payahead' ) . '</th><th class="cb-col-actions"><span class="cb-sr">' . esc_html__( 'Actions', 'payahead' ) . '</span></th>';
		echo '</tr></thead><tbody>';
		foreach ( $products as $id => $p ) {
			$ts   = Preorders::release_ts( $p );
			$w    = isset( $waiting[ $id ] ) ? $waiting[ $id ] : array(
				'orders' => array(),
				'units'  => 0,
			);
			$edit = get_edit_post_link( $p->get_parent_id() ? $p->get_parent_id() : $id, 'raw' );
			echo '<tr><td class="cb-cell-main"><a href="' . esc_url( (string) $edit ) . '">' . esc_html( wp_strip_all_tags( $p->get_formatted_name() ) ) . '</a></td>';
			echo '<td data-label="' . esc_attr__( 'Release', 'payahead' ) . '">';
			if ( $ts && $ts <= time() ) {
				echo '<span class="cb-chip cb-chip--warn cb-chip--dot">' . esc_html__( 'Date passed, releasing', 'payahead' ) . '</span>';
			} elseif ( $ts ) {
				echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ts ) );
			} else {
				echo '<span class="cb-chip cb-chip--muted">' . esc_html__( 'When available', 'payahead' ) . '</span>';
			}
			echo '</td><td class="is-num" data-label="' . esc_attr__( 'Orders', 'payahead' ) . '">' . esc_html( number_format_i18n( count( $w['orders'] ) ) ) . '</td>';
			echo '<td class="is-num" data-label="' . esc_attr__( 'Units', 'payahead' ) . '">' . esc_html( number_format_i18n( $w['units'] ) ) . '</td>';
			echo '<td class="cb-col-actions"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( self::ACTION . $id );
			echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '"><input type="hidden" name="product" value="' . esc_attr( (string) $id ) . '">';
			/* translators: %s: product name. */
			echo '<button type="submit" class="cb-btn cb-btn--secondary cb-btn--sm" aria-label="' . esc_attr( sprintf( __( 'Release %s now', 'payahead' ), wp_strip_all_tags( $p->get_name() ) ) ) . '" onclick="return confirm(\'' . esc_js( __( 'Release now? The product goes on normal sale and every customer who pre-ordered it is emailed.', 'payahead' ) ) . '\')">' . esc_html__( 'Release now', 'payahead' ) . '</button></form></td></tr>';
		}
		echo '</tbody></table></div>';
	}

	/**
	 * Balances table.
	 *
	 * @param \WC_Order[] $orders Orders.
	 */
	private static function balances_table( array $orders ) {
		if ( ! $orders ) {
			echo '<div class="cb-card"><div class="cb-empty"><h2 class="cb-h2">' . esc_html__( 'No balances to collect', 'payahead' ) . '</h2>';
			echo '<p>' . esc_html__( 'Orders paid with a deposit show here until the balance is paid.', 'payahead' ) . '</p>';
			echo '<div class="cb-row"><a class="cb-btn cb-btn--secondary" href="' . esc_url( Settings::url() ) . '">' . esc_html__( 'Deposit settings', 'payahead' ) . '</a></div></div></div>';
			return;
		}
		echo '<div class="cb-table-wrap"><table class="cb-table cb-table--stack"><caption class="cb-sr">' . esc_html__( 'Orders with a balance', 'payahead' ) . '</caption><thead><tr>';
		echo '<th>' . esc_html__( 'Order', 'payahead' ) . '</th><th>' . esc_html__( 'Customer', 'payahead' ) . '</th><th>' . esc_html__( 'Status', 'payahead' ) . '</th><th class="is-num">' . esc_html__( 'Left to pay', 'payahead' ) . '</th>';
		echo '</tr></thead><tbody>';
		foreach ( $orders as $o ) {
			echo '<tr><td class="cb-cell-main"><a href="' . esc_url( $o->get_edit_order_url() ) . '">#' . esc_html( $o->get_order_number() ) . '</a> <span class="cb-muted">' . esc_html( wc_format_datetime( $o->get_date_created() ) ) . '</span></td>';
			echo '<td data-label="' . esc_attr__( 'Customer', 'payahead' ) . '">' . esc_html( $o->get_formatted_billing_full_name() ) . '</td>';
			echo '<td data-label="' . esc_attr__( 'Status', 'payahead' ) . '">' . wp_kses_post( self::chip( $o ) ) . '</td>';
			echo '<td class="is-num" data-label="' . esc_attr__( 'Left to pay', 'payahead' ) . '">' . wp_kses_post( wc_price( Orders::remaining_display( $o ), array( 'currency' => $o->get_currency() ) ) ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
	}
}
