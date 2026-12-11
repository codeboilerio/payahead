<?php
/**
 * Settings: WooCommerce → Settings → Products → Pre-orders & deposits.
 *
 * @package Payahead
 */

namespace Payahead;

defined( 'ABSPATH' ) || exit;

/**
 * Settings.
 */
class Settings {

	const SECTION = 'payahead';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_get_sections_products', array( __CLASS__, 'section' ) );
		add_filter( 'woocommerce_get_settings_products', array( __CLASS__, 'settings' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( PAYAHEAD_FILE ), array( __CLASS__, 'links' ), 20 );
	}

	/**
	 * Settings screen URL.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'admin.php?page=wc-settings&tab=products&section=' . self::SECTION );
	}

	/**
	 * Add the section.
	 *
	 * @param array $sections Sections.
	 * @return array
	 */
	public static function section( $sections ) {
		$sections[ self::SECTION ] = __( 'Pre-orders & deposits', 'payahead' );
		return $sections;
	}

	/**
	 * Section fields.
	 *
	 * @param array  $settings Settings.
	 * @param string $current  Current section.
	 * @return array
	 */
	public static function settings( $settings, $current ) {
		if ( self::SECTION !== $current ) {
			return $settings;
		}
		$fields = array(
			array(
				'title' => __( 'Pre-orders', 'payahead' ),
				'type'  => 'title',
				'desc'  => __( 'Turn pre-orders on for a product in its Product data box, on the "Pre-order & deposit" tab (or per variation). These are the defaults it uses.', 'payahead' ),
				'id'    => 'payahead_preorders',
			),
			array(
				'title'       => __( 'Button text', 'payahead' ),
				'id'          => 'payahead_button_text',
				'type'        => 'text',
				'placeholder' => __( 'Pre-order now', 'payahead' ),
				'default'     => '',
			),
			array(
				'title'       => __( 'Message with a release date', 'payahead' ),
				'desc'        => __( '{date} is replaced with the release date.', 'payahead' ),
				'id'          => 'payahead_message_dated',
				'type'        => 'text',
				'css'         => 'min-width:400px',
				'placeholder' => __( 'Pre-order: available on {date}.', 'payahead' ),
				'default'     => '',
			),
			array(
				'title'       => __( 'Message without a date', 'payahead' ),
				'id'          => 'payahead_message_undated',
				'type'        => 'text',
				'css'         => 'min-width:400px',
				'placeholder' => __( 'Pre-order: ships as soon as it is available.', 'payahead' ),
				'default'     => '',
			),
			array(
				'title'   => __( 'Separate carts', 'payahead' ),
				'desc'    => __( 'Pre-order items are bought on their own, not in the same cart as items that ship now.', 'payahead' ),
				'id'      => 'payahead_separate_cart',
				'type'    => 'checkbox',
				'default' => 'yes',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'payahead_preorders',
			),
			array(
				'title' => __( 'Deposits', 'payahead' ),
				'type'  => 'title',
				'desc'  => __( 'Customers pay part of the price now and the balance later. A product or product category can override this.', 'payahead' ),
				'id'    => 'payahead_deposits',
			),
			array(
				'title'   => __( 'Deposits for every product', 'payahead' ),
				'desc'    => __( 'Offer a deposit on all products unless a product or category says otherwise.', 'payahead' ),
				'id'      => 'payahead_deposits_enabled',
				'type'    => 'checkbox',
				'default' => 'no',
			),
			array(
				'title'   => __( 'Deposit type', 'payahead' ),
				'id'      => 'payahead_deposit_type',
				'type'    => 'select',
				'options' => array(
					'percent' => __( 'Percentage of the price', 'payahead' ),
					'fixed'   => __( 'Fixed amount per item', 'payahead' ),
				),
				'default' => 'percent',
			),
			array(
				'title'             => __( 'Deposit amount', 'payahead' ),
				'desc'              => __( 'Percentage (for example 25) or an amount in your store currency.', 'payahead' ),
				'id'                => 'payahead_deposit_amount',
				'type'              => 'number',
				'custom_attributes' => array(
					'min'  => '0',
					'step' => 'any',
				),
				'default'           => '25',
			),
			array(
				'title'   => __( 'Customer can pay in full', 'payahead' ),
				'id'      => 'payahead_deposit_mode',
				'type'    => 'select',
				'options' => array(
					'choice' => __( 'Yes: the customer chooses deposit or full payment', 'payahead' ),
					'forced' => __( 'No: a deposit is always taken', 'payahead' ),
				),
				'default' => 'choice',
			),
			array(
				'title'   => __( 'Selected by default', 'payahead' ),
				'id'      => 'payahead_deposit_default',
				'type'    => 'select',
				'options' => array(
					'deposit' => __( 'Pay a deposit', 'payahead' ),
					'full'    => __( 'Pay in full', 'payahead' ),
				),
				'default' => 'deposit',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'payahead_deposits',
			),
			array(
				'title' => __( 'Data', 'payahead' ),
				'type'  => 'title',
				'id'    => 'payahead_data',
			),
			array(
				'title'   => __( 'Remove data on delete', 'payahead' ),
				'desc'    => __( 'When the plugin is deleted, also delete these settings and the pre-order and deposit settings on products and categories. Orders keep their records.', 'payahead' ),
				'id'      => 'payahead_delete_data',
				'type'    => 'checkbox',
				'default' => 'no',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'payahead_data',
			),
		);

		/**
		 * Filters the Payahead settings fields (Payahead Pro adds its own).
		 *
		 * @param array $fields WooCommerce settings fields.
		 */
		return apply_filters( 'payahead_settings_fields', $fields );
	}

	/**
	 * Links on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function links( $links ) {
		$links[] = sprintf( '<a href="%1$s">%2$s</a>', esc_url( self::url() ), esc_html__( 'Settings', 'payahead' ) );
		if ( ! class_exists( '\PayaheadPro\Plugin' ) ) {
			$links[] = sprintf( '<a href="%1$s" target="_blank" rel="noopener">%2$s</a>', esc_url( 'https://codeboiler.io/wordpress/payahead/' ), esc_html__( 'Payahead Pro', 'payahead' ) );
		}
		return $links;
	}
}
