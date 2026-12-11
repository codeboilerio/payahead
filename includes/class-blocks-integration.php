<?php
/**
 * Integration for the cart and checkout blocks: loads assets/blocks/payahead-blocks.js.
 *
 * @package Payahead
 */

namespace Payahead;

defined( 'ABSPATH' ) || exit;

/**
 * Blocks integration.
 */
class Blocks_Integration implements \Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface {

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'payahead';
	}

	/**
	 * Register the script.
	 */
	public function initialize() {
		wp_register_script(
			'payahead-blocks',
			PAYAHEAD_URL . 'assets/blocks/payahead-blocks.js',
			array( 'wp-plugins', 'wp-element', 'wp-i18n', 'wc-blocks-checkout', 'wc-price-format' ),
			PAYAHEAD_VERSION,
			true
		);
		wp_set_script_translations( 'payahead-blocks', 'payahead' );
	}

	/**
	 * Front-end scripts.
	 *
	 * @return string[]
	 */
	public function get_script_handles() {
		return array( 'payahead-blocks' );
	}

	/**
	 * Editor scripts.
	 *
	 * @return string[]
	 */
	public function get_editor_script_handles() {
		return array();
	}

	/**
	 * Data for the script.
	 *
	 * @return array
	 */
	public function get_script_data() {
		return array();
	}
}
