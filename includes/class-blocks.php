<?php
/**
 * Block cart and checkout: the cart's balance through the Store API, and a "Balance due later" row under the
 * order summary. Line details (pre-order date, deposit) reach the blocks through woocommerce_get_item_data.
 *
 * @package Payahead
 */

namespace Payahead;

defined( 'ABSPATH' ) || exit;

/**
 * Blocks.
 */
class Blocks {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'woocommerce_blocks_loaded', array( __CLASS__, 'store_api' ) );
		add_action( 'woocommerce_blocks_cart_block_registration', array( __CLASS__, 'integration' ) );
		add_action( 'woocommerce_blocks_checkout_block_registration', array( __CLASS__, 'integration' ) );
	}

	/**
	 * Add our data to the Store API cart.
	 */
	public static function store_api() {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}
		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema::IDENTIFIER,
				'namespace'       => 'payahead',
				'data_callback'   => array( __CLASS__, 'cart_data' ),
				'schema_callback' => array( __CLASS__, 'cart_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
	}

	/**
	 * Cart data: balance due later, in minor units like the rest of the Store API.
	 *
	 * @return array
	 */
	public static function cart_data() {
		$has_pre = false;
		if ( WC()->cart ) {
			foreach ( WC()->cart->get_cart() as $item ) {
				$has_pre = $has_pre || Cart::item_is_preorder( $item );
			}
		}
		return array(
			'balance'      => (string) (int) round( Cart::cart_balance() * pow( 10, wc_get_price_decimals() ) ),
			'has_preorder' => $has_pre,
		);
	}

	/**
	 * Schema for the cart data.
	 *
	 * @return array
	 */
	public static function cart_schema() {
		return array(
			'balance'      => array(
				'description' => __( 'Balance due later, in minor units.', 'payahead' ),
				'type'        => 'string',
				'readonly'    => true,
			),
			'has_preorder' => array(
				'description' => __( 'The cart holds a pre-order.', 'payahead' ),
				'type'        => 'boolean',
				'readonly'    => true,
			),
		);
	}

	/**
	 * Register the block script.
	 *
	 * @param object $registry Integration registry.
	 */
	public static function integration( $registry ) {
		require_once PAYAHEAD_DIR . 'includes/class-blocks-integration.php';
		if ( ! $registry->is_registered( 'payahead' ) ) {
			$registry->register( new Blocks_Integration() );
		}
	}
}
