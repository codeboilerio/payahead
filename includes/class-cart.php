<?php
/**
 * Cart: payment choices (deposit or full), cart prices, cart lines, cart rules and order line records.
 * Used by both the classic cart and checkout and the block cart and checkout (Store API).
 *
 * @package Payahead
 */

namespace Payahead;

defined( 'ABSPATH' ) || exit;

/**
 * Cart.
 */
class Cart {

	/**
	 * Full unit prices of cart products, by object id, so repeated total calculations start from the same price.
	 *
	 * @var array
	 */
	private static $full = array();

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'add_item_data' ), 20, 3 );
		add_filter( 'woocommerce_get_cart_item_from_session', array( __CLASS__, 'from_session' ), 20, 2 );
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate' ), 20, 4 );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'prices' ), 999 );
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'item_data' ), 20, 2 );
		add_action( 'woocommerce_cart_totals_after_order_total', array( __CLASS__, 'totals_row' ) );
		add_action( 'woocommerce_review_order_after_order_total', array( __CLASS__, 'totals_row' ) );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'order_line' ), 20, 4 );
		add_action( 'woocommerce_check_cart_items', array( __CLASS__, 'check_cart' ) );
	}

	/**
	 * Payment choices for a product at a unit price.
	 *
	 * Each choice: label, now (unit price charged at checkout), later (unit balance), kind (deposit, full, or a Pro
	 * kind). No choices means the product is paid in full the normal way.
	 *
	 * @param \WC_Product $product Product or variation.
	 * @param float|null  $price   Full unit price (defaults to the product's price).
	 * @return array Key => choice.
	 */
	public static function choices( $product, $price = null ) {
		if ( ! $product instanceof \WC_Product ) {
			return array();
		}
		$price   = null === $price ? (float) $product->get_price() : (float) $price;
		$choices = array();
		$rule    = Deposits::rule_for( $product );
		if ( $rule && $price > 0 ) {
			$dep = Deposits::unit_deposit( $rule, $price );
			if ( null !== $dep ) {
				$choices['deposit'] = array(
					'kind'  => 'deposit',
					/* translators: %s: deposit size, such as 25% or $20.00. */
					'label' => sprintf( __( 'Pay a deposit (%s)', 'payahead' ), Deposits::describe( $rule ) ),
					'now'   => $dep,
					'later' => Money::round( $price - $dep, wc_get_price_decimals() ),
				);
				if ( 'choice' === $rule['mode'] ) {
					$choices['full'] = array(
						'kind'  => 'full',
						'label' => __( 'Pay in full', 'payahead' ),
						'now'   => $price,
						'later' => 0.0,
					);
				}
			}
		}

		/**
		 * Filters the payment choices for a product (Payahead Pro adds pay on release and payment plans).
		 *
		 * @param array       $choices Key => choice (kind, label, now, later).
		 * @param \WC_Product $product Product or variation.
		 * @param float       $price   Full unit price.
		 */
		return apply_filters( 'payahead_choices', $choices, $product, $price );
	}

	/**
	 * The choice selected when the shopper picks nothing.
	 *
	 * @param array $choices Choices.
	 * @return string Key, or '' when there are none.
	 */
	public static function default_choice( array $choices ) {
		if ( ! $choices ) {
			return '';
		}
		$pref = get_option( 'payahead_deposit_default', 'deposit' );
		if ( isset( $choices[ $pref ] ) ) {
			return $pref;
		}
		$keys = array_keys( $choices );
		return (string) reset( $keys );
	}

	/**
	 * The product a cart item refers to.
	 *
	 * @param int $product_id   Product id.
	 * @param int $variation_id Variation id.
	 * @return \WC_Product|null
	 */
	private static function product( $product_id, $variation_id ) {
		$p = wc_get_product( $variation_id ? $variation_id : $product_id );
		return $p ? $p : null;
	}

	/**
	 * Record the shopper's choice and the pre-order state when an item is added.
	 *
	 * @param array $data         Cart item data.
	 * @param int   $product_id   Product id.
	 * @param int   $variation_id Variation id.
	 * @return array
	 */
	public static function add_item_data( $data, $product_id, $variation_id ) {
		$product = self::product( $product_id, $variation_id );
		if ( ! $product ) {
			return $data;
		}
		$choices = self::choices( $product );
		if ( $choices ) {
			// Read-only use of the posted choice on add to cart; WooCommerce has no nonce on this form.
			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.NonceVerification.Recommended
			$posted                  = isset( $_REQUEST['payahead_choice'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['payahead_choice'] ) ) : '';
			$data['payahead_choice'] = isset( $choices[ $posted ] ) ? $posted : self::default_choice( $choices );
		}
		if ( Preorders::is_preorder( $product ) ) {
			$data['payahead_preorder'] = Preorders::release_ts( $product );
		}
		return $data;
	}

	/**
	 * Keep our keys when the cart is loaded from the session.
	 *
	 * @param array $item   Cart item.
	 * @param array $values Session values.
	 * @return array
	 */
	public static function from_session( $item, $values ) {
		foreach ( array( 'payahead_choice', 'payahead_preorder' ) as $k ) {
			if ( isset( $values[ $k ] ) ) {
				$item[ $k ] = $values[ $k ];
			}
		}
		return $item;
	}

	/**
	 * Whether a cart item is a pre-order (checked live, so a released product stops counting).
	 *
	 * @param array $item Cart item.
	 * @return bool
	 */
	public static function item_is_preorder( array $item ) {
		return isset( $item['data'] ) && Preorders::is_preorder( $item['data'] );
	}

	/**
	 * Separate-cart rule on add to cart.
	 *
	 * @param bool $passed       Passed so far.
	 * @param int  $product_id   Product id.
	 * @param int  $quantity     Quantity.
	 * @param int  $variation_id Variation id.
	 * @return bool
	 */
	public static function validate( $passed, $product_id, $quantity, $variation_id = 0 ) {
		if ( ! $passed || 'yes' !== get_option( 'payahead_separate_cart', 'yes' ) || ! WC()->cart ) {
			return $passed;
		}
		$product = self::product( $product_id, $variation_id );
		if ( ! $product ) {
			return $passed;
		}
		$adding_pre = Preorders::is_preorder( $product );
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( self::item_is_preorder( $item ) !== $adding_pre ) {
				wc_add_notice(
					$adding_pre
						? __( 'Pre-order items are ordered on their own. Check out the items in your cart first, or remove them, then add this pre-order.', 'payahead' )
						: __( 'Your cart holds a pre-order. Pre-orders are ordered on their own: check it out first, or remove it, then add this item.', 'payahead' ),
					'error'
				);
				return false;
			}
		}
		return $passed;
	}

	/**
	 * Check the whole cart (also runs for the block checkout), in case items were added before the rule applied.
	 */
	public static function check_cart() {
		if ( 'yes' !== get_option( 'payahead_separate_cart', 'yes' ) || ! WC()->cart ) {
			return;
		}
		$kinds = array();
		foreach ( WC()->cart->get_cart() as $item ) {
			$kinds[ self::item_is_preorder( $item ) ? 'pre' : 'now' ] = true;
		}
		if ( count( $kinds ) > 1 ) {
			wc_add_notice( __( 'Pre-order items must be ordered on their own. Remove either the pre-order items or the other items from your cart.', 'payahead' ), 'error' );
		}
	}

	/**
	 * Charge "now" prices in the cart.
	 *
	 * @param \WC_Cart $cart Cart.
	 */
	public static function prices( $cart ) {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return;
		}
		foreach ( $cart->get_cart() as $key => $item ) {
			if ( empty( $item['payahead_choice'] ) || empty( $item['data'] ) ) {
				continue;
			}
			$product = $item['data'];
			$oid     = spl_object_id( $product );
			if ( ! isset( self::$full[ $oid ] ) ) {
				self::$full[ $oid ] = (float) $product->get_price();
			}
			$full    = self::$full[ $oid ];
			$choices = self::choices( $product, $full );
			$choice  = isset( $choices[ $item['payahead_choice'] ] ) ? $item['payahead_choice'] : self::default_choice( $choices );
			if ( '' === $choice ) {
				$product->set_price( $full );
				unset( $cart->cart_contents[ $key ]['payahead_now'], $cart->cart_contents[ $key ]['payahead_later'] );
				continue;
			}
			$c = $choices[ $choice ];
			$product->set_price( $c['now'] );
			// Show the amount due now as the item price, not as a sale against the full price.
			$product->set_regular_price( $c['now'] );
			$product->set_sale_price( '' );
			$cart->cart_contents[ $key ]['payahead_choice'] = $choice;
			$cart->cart_contents[ $key ]['payahead_full']   = $full;
			$cart->cart_contents[ $key ]['payahead_now']    = (float) $c['now'];
			$cart->cart_contents[ $key ]['payahead_later']  = (float) $c['later'];
			$cart->cart_contents[ $key ]['payahead_label']  = $c['label'];
			$cart->cart_contents[ $key ]['payahead_kind']   = $c['kind'];
		}
	}

	/**
	 * Price as the cart shows it (with or without tax, as the store displays cart prices).
	 *
	 * @param \WC_Product $product Product.
	 * @param float       $price   Unit price as entered.
	 * @param int         $qty     Quantity.
	 * @return float
	 */
	public static function display_price( $product, $price, $qty = 1 ) {
		$args = array(
			'price' => $price,
			'qty'   => $qty,
		);
		return 'incl' === get_option( 'woocommerce_tax_display_cart' )
			? (float) wc_get_price_including_tax( $product, $args )
			: (float) wc_get_price_excluding_tax( $product, $args );
	}

	/**
	 * Lines under the item in the cart and checkout (classic and blocks).
	 *
	 * @param array $data Item data.
	 * @param array $item Cart item.
	 * @return array
	 */
	public static function item_data( $data, $item ) {
		if ( self::item_is_preorder( $item ) ) {
			$ts     = Preorders::release_ts( $item['data'] );
			$data[] = array(
				'key'   => __( 'Pre-order', 'payahead' ),
				'value' => $ts
					/* translators: %s: release date. */
					? sprintf( __( 'Available %s', 'payahead' ), Preorders::format_date( $ts ) )
					: __( 'Ships when available', 'payahead' ),
			);
		}
		if ( isset( $item['payahead_now'], $item['payahead_later'] ) && $item['payahead_later'] > 0 ) {
			$qty    = isset( $item['quantity'] ) ? (int) $item['quantity'] : 1;
			$now    = Money::text( self::display_price( $item['data'], $item['payahead_now'], $qty ) );
			$later  = Money::text( self::display_price( $item['data'], $item['payahead_later'], $qty ) );
			$data[] = array(
				'key'   => __( 'Payment', 'payahead' ),
				'value' => $item['payahead_now'] > 0
					/* translators: 1: kind of payment, such as "Pay a deposit (25%)", 2: amount now, 3: amount later. */
					? sprintf( __( '%1$s: %2$s now, %3$s later', 'payahead' ), $item['payahead_label'], $now, $later )
					/* translators: 1: kind of payment, such as "Pay on release", 2: amount later. */
					: sprintf( __( '%1$s: nothing to pay now, %2$s later', 'payahead' ), $item['payahead_label'], $later ),
			);
		}
		return $data;
	}

	/**
	 * Balance still to pay for the current cart, as the cart shows prices.
	 *
	 * @return float
	 */
	public static function cart_balance() {
		$sum = 0.0;
		if ( ! WC()->cart ) {
			return $sum;
		}
		foreach ( WC()->cart->get_cart() as $item ) {
			if ( ! empty( $item['payahead_later'] ) && $item['payahead_later'] > 0 ) {
				$sum += self::display_price( $item['data'], $item['payahead_later'], (int) $item['quantity'] );
			}
		}
		return $sum;
	}

	/**
	 * "Balance due later" row under the classic cart and checkout total.
	 */
	public static function totals_row() {
		$balance = self::cart_balance();
		if ( $balance <= 0 ) {
			return;
		}
		echo '<tr class="payahead-balance"><th>' . esc_html__( 'Balance due later', 'payahead' ) . '</th><td data-title="' . esc_attr__( 'Balance due later', 'payahead' ) . '">' . wp_kses_post( wc_price( $balance ) ) . '</td></tr>';
	}

	/**
	 * Record the choice and pre-order on the order line.
	 *
	 * @param \WC_Order_Item_Product $item     Order item.
	 * @param string                 $cart_key Cart key.
	 * @param array                  $values   Cart item.
	 * @param \WC_Order              $order    Order.
	 */
	public static function order_line( $item, $cart_key, $values, $order ) {
		$product = isset( $values['data'] ) ? $values['data'] : null;
		if ( ! $product instanceof \WC_Product ) {
			return;
		}
		$qty = (int) $values['quantity'];
		if ( Preorders::is_preorder( $product ) ) {
			$ts = Preorders::release_ts( $product );
			$item->add_meta_data( '_payahead_preorder', 'yes', true );
			$item->add_meta_data( '_payahead_release', $ts, true );
			$item->add_meta_data(
				__( 'Pre-order', 'payahead' ),
				$ts
					/* translators: %s: release date. */
					? sprintf( __( 'Available %s', 'payahead' ), Preorders::format_date( $ts ) )
					: __( 'Ships when available', 'payahead' ),
				true
			);
		}
		if ( isset( $values['payahead_now'], $values['payahead_later'] ) && $values['payahead_later'] > 0 ) {
			$later_ex = (float) wc_get_price_excluding_tax(
				$product,
				array(
					'price' => $values['payahead_later'],
					'qty'   => $qty,
				)
			);
			$item->add_meta_data( '_payahead_choice', $values['payahead_choice'], true );
			$item->add_meta_data( '_payahead_kind', $values['payahead_kind'], true );
			$item->add_meta_data( '_payahead_unit_full', $values['payahead_full'], true );
			$item->add_meta_data( '_payahead_unit_now', $values['payahead_now'], true );
			$item->add_meta_data( '_payahead_balance_ex', wc_format_decimal( $later_ex, wc_get_price_decimals() ), true );
			$item->add_meta_data( '_payahead_balance_paid_ex', 0, true );
			$item->add_meta_data(
				__( 'Payment', 'payahead' ),
				sprintf(
					/* translators: 1: kind of payment, 2: balance amount. */
					__( '%1$s, balance %2$s', 'payahead' ),
					$values['payahead_label'],
					Money::text( self::display_price( $product, $values['payahead_later'], $qty ), array( 'currency' => $order->get_currency() ) )
				),
				true
			);

			/**
			 * Fires when a part-paid line is recorded on a new order (Payahead Pro stores due dates and plans).
			 *
			 * @param \WC_Order_Item_Product $item   Order item.
			 * @param array                  $values Cart item.
			 * @param \WC_Order              $order  Order.
			 */
			do_action( 'payahead_order_line', $item, $values, $order );
		}
	}
}
