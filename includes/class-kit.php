<?php
/**
 * Codeboiler UI kit inside WooCommerce screens: loads the kit on the product and order edit screens only, and draws
 * kit fields for our own boxes. Field names and ids are the ones WooCommerce posts and Payahead saves.
 * Payahead Pro uses these helpers for the fields it adds to the same boxes.
 *
 * @package Payahead
 */

namespace Payahead;

defined( 'ABSPATH' ) || exit;

/**
 * Kit helpers.
 */
class Kit {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Kit stylesheet (shared with Payahead Pro, which has no copy of its own).
	 */
	public static function enqueue() {
		wp_enqueue_style( 'payahead-cb-ui', PAYAHEAD_URL . 'assets/codeboiler-ui/codeboiler-ui.css', array(), PAYAHEAD_VERSION );
	}

	/**
	 * Product and order edit screens: the kit plus our box styles, nothing else.
	 */
	public static function assets() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only screen check.
		$settings = 'woocommerce_page_wc-settings' === $screen->id && isset( $_GET['tab'], $_GET['section'] ) && 'products' === $_GET['tab'] && Settings::SECTION === $_GET['section'];
		// phpcs:enable
		if ( $settings || 'edit-product_cat' === $screen->id ) {
			self::enqueue();
			wp_enqueue_style( 'payahead-boxes', PAYAHEAD_URL . 'assets/admin/boxes.css', array( 'payahead-cb-ui' ), PAYAHEAD_VERSION );
			return;
		}
		$order_screen = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
		$product      = 'product' === $screen->id;
		$order        = in_array( $screen->id, array( $order_screen, 'shop_order' ), true );
		if ( ! $product && ! $order ) {
			return;
		}
		self::enqueue();
		wp_enqueue_style( 'payahead-boxes', PAYAHEAD_URL . 'assets/admin/boxes.css', array( 'payahead-cb-ui' ), PAYAHEAD_VERSION );
	}

	/**
	 * Field wrapper start.
	 *
	 * @param string $id    Input id.
	 * @param string $label Label.
	 * @param string $extra Extra wrapper classes.
	 */
	private static function open( $id, $label, $extra = '' ) {
		echo '<div class="cb-field payahead-field ' . esc_attr( $id . '_field ' . $extra ) . '"><label class="cb-label" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
	}

	/**
	 * Hint and wrapper end.
	 *
	 * @param string $id   Input id.
	 * @param string $hint Hint.
	 */
	private static function close( $id, $hint ) {
		if ( '' !== $hint ) {
			echo '<p class="cb-hint" id="' . esc_attr( $id . '-hint' ) . '">' . esc_html( $hint ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * Text, number or date input.
	 *
	 * @param array $a id, label, value, type, hint, placeholder, attrs, name, class.
	 */
	public static function input( array $a ) {
		$a = wp_parse_args(
			$a,
			array(
				'type'        => 'text',
				'value'       => '',
				'hint'        => '',
				'placeholder' => '',
				'attrs'       => array(),
				'name'        => $a['id'],
				'class'       => '',
			)
		);
		self::open( $a['id'], $a['label'], $a['class'] );
		$extra = '';
		foreach ( $a['attrs'] as $k => $v ) {
			$extra .= ' ' . esc_attr( $k ) . '="' . esc_attr( $v ) . '"';
		}
		echo '<input class="cb-input" type="' . esc_attr( $a['type'] ) . '" id="' . esc_attr( $a['id'] ) . '" name="' . esc_attr( $a['name'] ) . '" value="' . esc_attr( $a['value'] ) . '"' . ( '' !== $a['placeholder'] ? ' placeholder="' . esc_attr( $a['placeholder'] ) . '"' : '' ) . ( '' !== $a['hint'] ? ' aria-describedby="' . esc_attr( $a['id'] . '-hint' ) . '"' : '' ) . $extra . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $extra is escaped above.
		self::close( $a['id'], $a['hint'] );
	}

	/**
	 * Select.
	 *
	 * @param array $a id, label, options, value, hint, name, class.
	 */
	public static function select( array $a ) {
		$a = wp_parse_args(
			$a,
			array(
				'value' => '',
				'hint'  => '',
				'name'  => $a['id'],
				'class' => '',
			)
		);
		self::open( $a['id'], $a['label'], $a['class'] );
		echo '<select class="cb-native-select" id="' . esc_attr( $a['id'] ) . '" name="' . esc_attr( $a['name'] ) . '"' . ( '' !== $a['hint'] ? ' aria-describedby="' . esc_attr( $a['id'] . '-hint' ) . '"' : '' ) . '>';
		foreach ( $a['options'] as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( (string) $a['value'], (string) $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select>';
		self::close( $a['id'], $a['hint'] );
	}

	/**
	 * On/off switch that posts "yes" when on.
	 *
	 * @param array $a id, label, checked, hint, name, class.
	 */
	public static function toggle( array $a ) {
		$a = wp_parse_args(
			$a,
			array(
				'checked' => false,
				'hint'    => '',
				'name'    => $a['id'],
				'class'   => '',
			)
		);
		echo '<div class="payahead-field ' . esc_attr( $a['id'] . '_field ' . $a['class'] ) . '"><label class="cb-switch"><input type="checkbox" role="switch" id="' . esc_attr( $a['id'] ) . '" name="' . esc_attr( $a['name'] ) . '" value="yes"' . checked( $a['checked'], true, false ) . '><span>' . esc_html( $a['label'] );
		if ( '' !== $a['hint'] ) {
			echo '<small>' . esc_html( $a['hint'] ) . '</small>';
		}
		echo '</span></label></div>';
	}
}
