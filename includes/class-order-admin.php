<?php
/**
 * Order screen: a "Pre-order & deposit" box with release dates, balance, payment requests, and two actions:
 * request the balance and release a pre-order now.
 *
 * @package Payahead
 */

namespace Payahead;

defined( 'ABSPATH' ) || exit;

/**
 * Order admin.
 */
class Order_Admin {

	const ACTION = 'payahead_order_action';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'box' ), 30 );
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
	}

	/**
	 * Add the box on order screens (HPOS and posts).
	 */
	public static function box() {
		$screens = array( 'shop_order' );
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screens[] = wc_get_page_screen_id( 'shop-order' );
		}
		foreach ( array_unique( $screens ) as $screen ) {
			add_meta_box( 'payahead-order', __( 'Pre-order & deposit', 'payahead' ), array( __CLASS__, 'render' ), $screen, 'side', 'high' );
		}
	}

	/**
	 * Action URL.
	 *
	 * @param string    $what  request or release.
	 * @param \WC_Order $order Order.
	 * @return string
	 */
	public static function action_url( $what, $order ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ACTION,
					'do'     => $what,
					'order'  => $order->get_id(),
				),
				admin_url( 'admin-post.php' )
			),
			self::ACTION . $order->get_id()
		);
	}

	/**
	 * Box content.
	 *
	 * @param \WP_Post|\WC_Order $post_or_order Post or order.
	 */
	public static function render( $post_or_order ) {
		$order = $post_or_order instanceof \WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
		if ( ! $order ) {
			return;
		}
		$args = array( 'currency' => $order->get_currency() );

		if ( Orders::is_payment_order( $order ) ) {
			$parent = wc_get_order( (int) $order->get_meta( '_payahead_parent' ) );
			echo '<p>' . esc_html__( 'This order is a payment request for:', 'payahead' ) . ' ';
			if ( $parent ) {
				echo '<a href="' . esc_url( $parent->get_edit_order_url() ) . '">#' . esc_html( $parent->get_order_number() ) . '</a>';
			}
			echo '</p><p>' . esc_html__( 'Customer payment link:', 'payahead' ) . '<br><input type="text" readonly class="widefat" onfocus="this.select()" value="' . esc_attr( $order->get_checkout_payment_url() ) . '" aria-label="' . esc_attr__( 'Customer payment link', 'payahead' ) . '"></p>';
			return;
		}

		$any       = false;
		$preorders = array();
		foreach ( $order->get_items() as $item ) {
			if ( 'yes' === $item->get_meta( '_payahead_preorder' ) ) {
				$preorders[] = $item;
			}
		}
		if ( $preorders ) {
			$any = true;
			echo '<p><strong>' . esc_html__( 'Pre-order', 'payahead' ) . '</strong></p><ul style="margin:0 0 8px">';
			foreach ( $preorders as $item ) {
				$ts  = absint( $item->get_meta( '_payahead_release' ) );
				$rel = absint( $item->get_meta( '_payahead_released' ) );
				echo '<li>' . esc_html( $item->get_name() ) . ': ';
				if ( $rel ) {
					/* translators: %s: date. */
					echo esc_html( sprintf( __( 'released %s', 'payahead' ), wp_date( get_option( 'date_format' ), $rel ) ) );
				} elseif ( $ts ) {
					/* translators: %s: date. */
					echo esc_html( sprintf( __( 'due %s', 'payahead' ), wp_date( get_option( 'date_format' ), $ts ) ) );
				} else {
					echo esc_html__( 'when available', 'payahead' );
				}
				echo '</li>';
			}
			echo '</ul>';
			if ( $order->has_status( Statuses::PREORDERED ) ) {
				echo '<p><a class="button" href="' . esc_url( self::action_url( 'release', $order ) ) . '">' . esc_html__( 'Release this order now', 'payahead' ) . '</a></p>';
			}
		}

		$balance = Orders::balance_ex( $order );
		if ( $balance > 0 ) {
			$any  = true;
			$left = Orders::remaining_ex( $order );
			echo '<p><strong>' . esc_html__( 'Deposit', 'payahead' ) . '</strong></p>';
			echo '<table class="widefat striped" style="margin-bottom:8px"><tbody>';
			echo '<tr><td>' . esc_html__( 'Balance (before tax)', 'payahead' ) . '</td><td>' . wp_kses_post( wc_price( $balance, $args ) ) . '</td></tr>';
			echo '<tr><td>' . esc_html__( 'Paid', 'payahead' ) . '</td><td>' . wp_kses_post( wc_price( $balance - $left, $args ) ) . '</td></tr>';
			echo '<tr><td><strong>' . esc_html__( 'Left to pay', 'payahead' ) . '</strong></td><td><strong>' . wp_kses_post( wc_price( $left, $args ) ) . '</strong></td></tr>';
			echo '</tbody></table>';

			$children = Orders::payment_orders( $order );
			if ( $children ) {
				echo '<p>' . esc_html__( 'Payment requests:', 'payahead' ) . '</p><ul style="margin:0 0 8px">';
				foreach ( $children as $child ) {
					echo '<li><a href="' . esc_url( $child->get_edit_order_url() ) . '">#' . esc_html( $child->get_order_number() ) . '</a> ' . wp_kses_post( wc_price( $child->get_total(), $args ) ) . ' – ' . esc_html( wc_get_order_status_name( $child->get_status() ) ) . '</li>';
				}
				echo '</ul>';
			}
			$open = Orders::open_payment_order( $order );
			if ( $left > 0 && ! $open && $order->is_paid() ) {
				echo '<p><a class="button button-primary" href="' . esc_url( self::action_url( 'request', $order ) ) . '">' . esc_html__( 'Request the balance', 'payahead' ) . '</a></p>';
				echo '<p class="description">' . esc_html__( 'Creates a payment order for the balance and emails the customer a link to pay it.', 'payahead' ) . '</p>';
			} elseif ( $open ) {
				echo '<p><a class="button" href="' . esc_url( self::action_url( 'resend', $order ) ) . '">' . esc_html__( 'Email the payment link again', 'payahead' ) . '</a></p>';
			}
		}

		/**
		 * Fires at the end of the order box (Payahead Pro adds due dates and plans).
		 *
		 * @param \WC_Order $order Order.
		 */
		do_action( 'payahead_order_box', $order );

		if ( ! $any ) {
			echo '<p class="description">' . esc_html__( 'No pre-order or deposit on this order.', 'payahead' ) . '</p>';
		}
	}

	/**
	 * Run an action.
	 */
	public static function handle() {
		$id = isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0;
		check_admin_referer( self::ACTION . $id );
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'payahead' ), 403 );
		}
		$order = wc_get_order( $id );
		if ( ! $order ) {
			wp_die( esc_html__( 'Order not found.', 'payahead' ), 404 );
		}
		$do  = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		$msg = '';
		if ( 'release' === $do ) {
			Release::release_order( $order, true );
			$msg = __( 'Pre-order released.', 'payahead' );
		} elseif ( 'request' === $do ) {
			$r   = Balance::create( $order );
			$msg = is_wp_error( $r )
				? $r->get_error_message()
				/* translators: %s: order number. */
				: sprintf( __( 'Payment request #%s created and emailed to the customer.', 'payahead' ), $r->get_order_number() );
		} elseif ( 'resend' === $do ) {
			$open = Orders::open_payment_order( $order );
			if ( $open ) {
				Emails::payment_request( $open, $order );
				$msg = __( 'Payment link emailed again.', 'payahead' );
			}
		}
		if ( $msg ) {
			set_transient( 'payahead_notice_' . get_current_user_id(), $msg, 60 );
		}
		wp_safe_redirect( $order->get_edit_order_url() );
		exit;
	}

	/**
	 * Show the result of an action.
	 */
	public static function notice() {
		$key = 'payahead_notice_' . get_current_user_id();
		$msg = get_transient( $key );
		if ( $msg ) {
			delete_transient( $key );
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
		}
	}
}
