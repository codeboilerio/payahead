<?php
/**
 * Pre-order products: which products are on pre-order, their release date, button text and message, and keeping
 * them purchasable while out of stock.
 *
 * @package Payahead
 */

namespace Payahead;

defined( 'ABSPATH' ) || exit;

/**
 * Pre-orders.
 */
class Preorders {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_product_is_in_stock', array( __CLASS__, 'in_stock' ), 20, 2 );
		add_filter( 'woocommerce_product_backorders_allowed', array( __CLASS__, 'backorders' ), 20, 3 );
		add_filter( 'woocommerce_get_availability_text', array( __CLASS__, 'availability_text' ), 20, 2 );
		add_filter( 'woocommerce_get_availability_class', array( __CLASS__, 'availability_class' ), 20, 2 );
		add_filter( 'woocommerce_product_single_add_to_cart_text', array( __CLASS__, 'button_text' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( __CLASS__, 'button_text' ), 20, 2 );
		add_filter( 'woocommerce_available_variation', array( __CLASS__, 'variation_data' ), 20, 3 );
		add_filter( 'woocommerce_cart_item_backorder_notification', array( __CLASS__, 'no_backorder_note' ), 20, 2 );
	}

	/**
	 * Whether a product or variation is on pre-order right now. A pre-order whose release date has passed is no
	 * longer one, even before the scheduled release has run.
	 *
	 * @param \WC_Product|int $product Product.
	 * @return bool
	 */
	public static function is_preorder( $product ) {
		$product = $product instanceof \WC_Product ? $product : wc_get_product( $product );
		if ( ! $product || 'yes' !== $product->get_meta( '_payahead_preorder' ) ) {
			return false;
		}
		$ts = self::release_ts( $product );
		return ! $ts || $ts > time();
	}

	/**
	 * Release time (Unix, UTC), or 0 for "when available".
	 *
	 * @param \WC_Product $product Product.
	 * @return int
	 */
	public static function release_ts( $product ) {
		return $product instanceof \WC_Product ? absint( $product->get_meta( '_payahead_release' ) ) : 0;
	}

	/**
	 * Release date as the shopper reads it, or "" for "when available".
	 *
	 * @param int $ts Release time.
	 * @return string
	 */
	public static function format_date( $ts ) {
		return $ts ? wp_date( get_option( 'date_format' ), $ts ) : '';
	}

	/**
	 * Add-to-cart button text for a pre-order product.
	 *
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public static function label( $product ) {
		$own = trim( (string) $product->get_meta( '_payahead_button_text' ) );
		if ( '' === $own && $product->get_parent_id() ) {
			$parent = wc_get_product( $product->get_parent_id() );
			$own    = $parent ? trim( (string) $parent->get_meta( '_payahead_button_text' ) ) : '';
		}
		if ( '' !== $own ) {
			return $own;
		}
		$default = trim( (string) get_option( 'payahead_button_text', '' ) );
		return '' !== $default ? $default : __( 'Pre-order now', 'payahead' );
	}

	/**
	 * Availability message for a pre-order product, with {date} filled in.
	 *
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public static function message( $product ) {
		$ts  = self::release_ts( $product );
		$own = trim( (string) $product->get_meta( '_payahead_message' ) );
		if ( '' === $own ) {
			$own = $ts ? (string) get_option( 'payahead_message_dated', '' ) : (string) get_option( 'payahead_message_undated', '' );
			$own = trim( $own );
		}
		if ( '' === $own ) {
			$own = $ts
				/* translators: {date} is replaced with the release date. Keep it as is. */
				? __( 'Pre-order: available on {date}.', 'payahead' )
				: __( 'Pre-order: ships as soon as it is available.', 'payahead' );
		}
		return str_replace( '{date}', self::format_date( $ts ), $own );
	}

	/**
	 * Pre-order products can be bought while out of stock.
	 *
	 * @param bool        $in_stock In stock.
	 * @param \WC_Product $product  Product.
	 * @return bool
	 */
	public static function in_stock( $in_stock, $product ) {
		return $in_stock || self::is_preorder( $product );
	}

	/**
	 * Pre-order products accept orders beyond their stock.
	 *
	 * @param bool        $allowed    Allowed.
	 * @param int         $product_id Product id.
	 * @param \WC_Product $product    Product.
	 * @return bool
	 */
	public static function backorders( $allowed, $product_id, $product = null ) {
		return $allowed || ( $product && self::is_preorder( $product ) );
	}

	/**
	 * Pre-order message in place of the stock text.
	 *
	 * @param string      $text    Text.
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public static function availability_text( $text, $product ) {
		return self::is_preorder( $product ) ? self::message( $product ) : $text;
	}

	/**
	 * CSS class for the pre-order message.
	 *
	 * @param string      $css_class Class.
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public static function availability_class( $css_class, $product ) {
		return self::is_preorder( $product ) ? 'payahead-preorder' : $css_class;
	}

	/**
	 * Pre-order button text. Variable products keep "Select options" until a variation is chosen.
	 *
	 * @param string      $text    Text.
	 * @param \WC_Product $product Product.
	 * @return string
	 */
	public static function button_text( $text, $product = null ) {
		return $product instanceof \WC_Product && self::is_preorder( $product ) ? self::label( $product ) : $text;
	}

	/**
	 * Pass each variation's pre-order button text to the page script.
	 *
	 * @param array                 $data      Variation data.
	 * @param \WC_Product_Variable  $product   Parent.
	 * @param \WC_Product_Variation $variation Variation.
	 * @return array
	 */
	public static function variation_data( $data, $product, $variation ) {
		$data['payahead_preorder'] = self::is_preorder( $variation );
		if ( $data['payahead_preorder'] ) {
			$data['payahead_button'] = self::label( $variation );
		}
		return $data;
	}

	/**
	 * No "available on backorder" note in the cart for pre-order items: the pre-order line says it already.
	 *
	 * @param string $html       Note.
	 * @param int    $product_id Product id.
	 * @return string
	 */
	public static function no_backorder_note( $html, $product_id ) {
		return self::is_preorder( $product_id ) ? '' : $html;
	}
}
