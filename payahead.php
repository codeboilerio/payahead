<?php
/**
 * Plugin Name:       Payahead – Pre-Orders & Deposits for WooCommerce
 * Plugin URI:        https://codeboiler.io/wordpress/payahead/
 * Description:       Take pre-orders with a release date or "when available", and take deposits instead of the full price. Pre-order and partly-paid order statuses, balance payment requests, and emails through WooCommerce.
 * Version:           0.1.0
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Codeboiler
 * Author URI:        https://codeboiler.io
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       payahead
 * WC requires at least: 9.0
 * WC tested up to:   11.3
 *
 * @package Payahead
 */

defined( 'ABSPATH' ) || exit;

define( 'PAYAHEAD_VERSION', '0.1.0' );
define( 'PAYAHEAD_FILE', __FILE__ );
define( 'PAYAHEAD_DIR', plugin_dir_path( __FILE__ ) );
define( 'PAYAHEAD_URL', plugin_dir_url( __FILE__ ) );

foreach ( array( 'money', 'deposits', 'preorders', 'settings', 'product-fields', 'frontend', 'cart', 'statuses', 'orders', 'balance', 'release', 'emails', 'order-admin', 'overview', 'blocks', 'plugin' ) as $payahead_part ) {
	require_once PAYAHEAD_DIR . 'includes/class-' . $payahead_part . '.php';
}
unset( $payahead_part );

// Declare compatibility with HPOS and the cart and checkout blocks.
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

register_activation_hook( __FILE__, array( '\Payahead\Release', 'activate' ) );
register_deactivation_hook( __FILE__, array( '\Payahead\Release', 'deactivate' ) );

add_action( 'plugins_loaded', array( '\Payahead\Plugin', 'instance' ) );
