<?php
/**
 * Product page: the deposit / full payment choice above the add-to-cart button, and the variation script that
 * swaps the button text and the choice for the chosen variation.
 *
 * @package Payahead
 */

namespace Payahead;

defined( 'ABSPATH' ) || exit;

/**
 * Frontend.
 */
class Frontend {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'woocommerce_before_add_to_cart_button', array( __CLASS__, 'render' ), 20 );
		add_filter( 'woocommerce_available_variation', array( __CLASS__, 'variation_data' ), 30, 3 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
	}

	/**
	 * Scripts and styles, on product pages only.
	 */
	public static function assets() {
		if ( ! is_product() ) {
			return;
		}
		wp_enqueue_style( 'payahead', PAYAHEAD_URL . 'assets/front/payahead.css', array(), PAYAHEAD_VERSION );
		wp_enqueue_script( 'payahead', PAYAHEAD_URL . 'assets/front/payahead.js', array( 'jquery' ), PAYAHEAD_VERSION, true );
	}

	/**
	 * The choice markup for a product.
	 *
	 * @param \WC_Product $product Product or variation.
	 * @return string HTML ('' when there is nothing to choose).
	 */
	public static function choices_html( $product ) {
		$choices = Cart::choices( $product );
		if ( ! $choices ) {
			return '';
		}
		$selected = Cart::default_choice( $choices );
		$html     = '';
		if ( 1 === count( $choices ) ) {
			$key   = (string) key( $choices );
			$c     = $choices[ $key ];
			$html .= '<input type="hidden" name="payahead_choice" value="' . esc_attr( $key ) . '">';
			$html .= '<p class="payahead-single">' . wp_kses_post( self::sentence( $product, $c ) ) . '</p>';
			return $html;
		}
		$html .= '<fieldset class="payahead-choices"><legend>' . esc_html__( 'How would you like to pay?', 'payahead' ) . '</legend>';
		foreach ( $choices as $key => $c ) {
			$id    = 'payahead-choice-' . sanitize_html_class( $key ) . '-' . $product->get_id();
			$html .= '<label class="payahead-choice" for="' . esc_attr( $id ) . '">';
			$html .= '<input type="radio" id="' . esc_attr( $id ) . '" name="payahead_choice" value="' . esc_attr( $key ) . '"' . checked( $selected, $key, false ) . '>';
			$html .= '<span class="payahead-choice-text"><span class="payahead-choice-label">' . esc_html( $c['label'] ) . '</span>';
			$html .= '<span class="payahead-choice-amounts">' . wp_kses_post( self::amounts( $product, $c ) ) . '</span></span></label>';
		}
		$html .= '</fieldset>';
		return $html;
	}

	/**
	 * "$25.00 now, $75.00 later" or "$100.00 now".
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $c       Choice.
	 * @return string
	 */
	private static function amounts( $product, array $c ) {
		$now = wc_price( wc_get_price_to_display( $product, array( 'price' => $c['now'] ) ) );
		if ( $c['later'] <= 0 ) {
			/* translators: %s: amount. */
			return sprintf( __( '%s now', 'payahead' ), $now );
		}
		$later = wc_price( wc_get_price_to_display( $product, array( 'price' => $c['later'] ) ) );
		$text  = $c['now'] > 0
			/* translators: 1: amount now, 2: amount later. */
			? sprintf( __( '%1$s now, %2$s later', 'payahead' ), $now, $later )
			/* translators: %s: amount later. */
			: sprintf( __( 'nothing to pay now, %s later', 'payahead' ), $later );
		if ( ! empty( $c['note'] ) ) {
			$text .= ' <span class="payahead-choice-note">' . esc_html( $c['note'] ) . '</span>';
		}
		return $text;
	}

	/**
	 * Sentence for a single, fixed choice.
	 *
	 * @param \WC_Product $product Product.
	 * @param array       $c       Choice.
	 * @return string
	 */
	private static function sentence( $product, array $c ) {
		return '<strong>' . esc_html( $c['label'] ) . '</strong> ' . self::amounts( $product, $c );
	}

	/**
	 * Before the add-to-cart button.
	 */
	public static function render() {
		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return;
		}
		if ( $product->is_type( 'variable' ) ) {
			echo '<div class="payahead-slot" aria-live="polite"></div>';
			return;
		}
		$html = self::choices_html( $product );
		if ( '' !== $html ) {
			echo '<div class="payahead-slot">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built from escaped parts in choices_html().
		}
	}

	/**
	 * Choice markup for each variation, used by the page script.
	 *
	 * @param array                 $data      Data.
	 * @param \WC_Product_Variable  $product   Parent.
	 * @param \WC_Product_Variation $variation Variation.
	 * @return array
	 */
	public static function variation_data( $data, $product, $variation ) {
		$data['payahead_choices_html'] = self::choices_html( $variation );
		return $data;
	}
}
