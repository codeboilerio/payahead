<?php
/**
 * Bootstrap.
 *
 * @package Payahead
 */

namespace Payahead;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin.
 */
class Plugin {

	/**
	 * Instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Start once WooCommerce is loaded.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hook everything up.
	 */
	private function __construct() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( __CLASS__, 'needs_woocommerce' ) );
			return;
		}
		Preorders::init();
		Settings::init();
		Product_Fields::init();
		Frontend::init();
		Cart::init();
		Statuses::init();
		Orders::init();
		Balance::init();
		Release::init();
		Emails::init();
		Order_Admin::init();
		Kit::init();
		Overview::init();
		Blocks::init();

		/**
		 * Fires when Payahead has loaded (Payahead Pro starts here).
		 */
		do_action( 'payahead_loaded' );
	}

	/**
	 * WooCommerce is missing.
	 */
	public static function needs_woocommerce() {
		echo '<div class="notice notice-error"><p>' . esc_html__( 'Payahead needs WooCommerce to be installed and active.', 'payahead' ) . '</p></div>';
	}
}
