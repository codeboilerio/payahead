<?php
/**
 * Admin fields: the “Pre-order & deposit” product data tab, variation fields, and deposit fields on product
 * categories.
 *
 * @package Payahead
 */

namespace Payahead;

defined( 'ABSPATH' ) || exit;

/**
 * Product and category fields.
 */
class Product_Fields {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save' ) );
		add_action( 'woocommerce_variation_options_pricing', array( __CLASS__, 'variation_fields' ), 20, 3 );
		add_action( 'woocommerce_admin_process_variation_object', array( __CLASS__, 'save_variation' ), 10, 2 );
		add_action( 'product_cat_add_form_fields', array( __CLASS__, 'category_add' ) );
		add_action( 'product_cat_edit_form_fields', array( __CLASS__, 'category_edit' ) );
		add_action( 'created_product_cat', array( __CLASS__, 'category_save' ) );
		add_action( 'edited_product_cat', array( __CLASS__, 'category_save' ) );
		add_action( 'admin_head', array( __CLASS__, 'style' ) );
	}

	/**
	 * The tab.
	 *
	 * @param array $tabs Tabs.
	 * @return array
	 */
	public static function tab( $tabs ) {
		$tabs['payahead'] = array(
			'label'    => __( 'Pre-order & deposit', 'payahead' ),
			'target'   => 'payahead_product_data',
			'class'    => array( 'show_if_simple', 'show_if_variable' ),
			'priority' => 65,
		);
		return $tabs;
	}

	/**
	 * Small layout fixes for our panel only.
	 */
	public static function style() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'product' !== $screen->id ) {
			return;
		}
		echo '<style>#woocommerce-product-data ul.wc-tabs li.payahead_options a::before{content:"\f508"}</style>';
	}

	/**
	 * Release time as a datetime-local value in the site's time zone.
	 *
	 * @param int $ts Unix time.
	 * @return string
	 */
	public static function to_local( $ts ) {
		return $ts ? wp_date( 'Y-m-d\TH:i', $ts ) : '';
	}

	/**
	 * Parse a datetime-local value typed in the site's time zone.
	 *
	 * @param string $value Value.
	 * @return int Unix time, 0 when empty or invalid.
	 */
	public static function from_local( $value ) {
		$value = trim( (string) $value );
		if ( '' === $value ) {
			return 0;
		}
		$dt = \DateTime::createFromFormat( 'Y-m-d\TH:i', $value, wp_timezone() );
		if ( ! $dt ) {
			$dt = \DateTime::createFromFormat( 'Y-m-d', $value, wp_timezone() );
			if ( $dt ) {
				$dt->setTime( 0, 0 );
			}
		}
		return $dt ? $dt->getTimestamp() : 0;
	}

	/**
	 * Deposit selector options.
	 *
	 * @return array
	 */
	private static function deposit_options() {
		return array(
			'inherit' => __( 'Category or store setting', 'payahead' ),
			'yes'     => __( 'Take a deposit', 'payahead' ),
			'no'      => __( 'No deposit', 'payahead' ),
		);
	}

	/**
	 * The panel. WooCommerce owns the outer .panel div and its tab script; our fields sit in a .cb box inside it.
	 */
	public static function panel() {
		global $product_object;
		$p = $product_object instanceof \WC_Product ? $product_object : null;
		if ( ! $p ) {
			return;
		}
		echo '<div id="payahead_product_data" class="panel woocommerce_options_panel hidden"><div class="cb payahead-box" data-theme="light">';

		echo '<section class="options_group show_if_simple payahead-group" aria-labelledby="payahead-pre-h"><h3 class="cb-h3" id="payahead-pre-h">' . esc_html__( 'Pre-order', 'payahead' ) . '</h3>';
		Kit::toggle(
			array(
				'id'      => '_payahead_preorder',
				'label'   => __( 'Take pre-orders', 'payahead' ),
				'hint'    => __( 'Take orders before this product is in stock.', 'payahead' ),
				'checked' => 'yes' === $p->get_meta( '_payahead_preorder' ),
			)
		);
		echo '<div class="payahead-grid">';
		Kit::input(
			array(
				'id'    => '_payahead_release',
				'label' => __( 'Release date', 'payahead' ),
				'type'  => 'datetime-local',
				'value' => self::to_local( absint( $p->get_meta( '_payahead_release' ) ) ),
				/* translators: %s: time zone name. */
				'hint'  => sprintf( __( 'Leave empty for “when available”: you release it yourself. Time zone: %s.', 'payahead' ), wp_timezone_string() ),
				'attrs' => array( 'step' => '60' ),
			)
		);
		Kit::input(
			array(
				'id'          => '_payahead_button_text',
				'label'       => __( 'Button text', 'payahead' ),
				'value'       => $p->get_meta( '_payahead_button_text' ),
				'placeholder' => Preorders::label( new \WC_Product_Simple() ),
			)
		);
		Kit::input(
			array(
				'id'          => '_payahead_message',
				'label'       => __( 'Message', 'payahead' ),
				'value'       => $p->get_meta( '_payahead_message' ),
				'placeholder' => __( 'Store default', 'payahead' ),
				'hint'        => __( 'Shown in place of the stock text. {date} is replaced with the release date.', 'payahead' ),
				'class'       => 'payahead-wide',
			)
		);
		echo '</div>';
		/**
		 * Fires at the end of the pre-order fields of a simple product.
		 *
		 * @param \WC_Product $p Product.
		 */
		do_action( 'payahead_product_preorder_fields', $p );
		echo '</section>';

		echo '<div class="options_group show_if_variable payahead-group"><div class="cb-alert"><div class="cb-alert__body">' . esc_html__( 'Variable product: turn pre-orders on per variation, in each variation\'s settings on the Variations tab.', 'payahead' ) . '</div></div></div>';

		echo '<section class="options_group payahead-group" aria-labelledby="payahead-dep-h"><h3 class="cb-h3" id="payahead-dep-h">' . esc_html__( 'Deposit', 'payahead' ) . '</h3><div class="payahead-grid">';
		Kit::select(
			array(
				'id'      => '_payahead_deposit',
				'label'   => __( 'Deposit', 'payahead' ),
				'options' => self::deposit_options(),
				'value'   => $p->get_meta( '_payahead_deposit' ) ? $p->get_meta( '_payahead_deposit' ) : 'inherit',
			)
		);
		self::deposit_detail_fields(
			array(
				'type'   => $p->get_meta( '_payahead_deposit_type' ),
				'amount' => $p->get_meta( '_payahead_deposit_amount' ),
				'mode'   => $p->get_meta( '_payahead_deposit_mode' ),
			)
		);
		echo '</div>';
		/**
		 * Fires at the end of the deposit fields of a product.
		 *
		 * @param \WC_Product $p Product.
		 */
		do_action( 'payahead_product_deposit_fields', $p );
		echo '</section>';

		echo '</div></div>';
	}

	/**
	 * Type, amount and mode fields (used when Deposit is "Yes").
	 *
	 * @param array $v Values.
	 */
	private static function deposit_detail_fields( array $v ) {
		Kit::select(
			array(
				'id'      => '_payahead_deposit_type',
				'label'   => __( 'Deposit type', 'payahead' ),
				'options' => array(
					'percent' => __( 'Percentage of the price', 'payahead' ),
					'fixed'   => __( 'Fixed amount per item', 'payahead' ),
				),
				'value'   => 'fixed' === $v['type'] ? 'fixed' : 'percent',
			)
		);
		Kit::input(
			array(
				'id'    => '_payahead_deposit_amount',
				'label' => __( 'Deposit amount', 'payahead' ),
				'type'  => 'number',
				'value' => '' !== (string) $v['amount'] ? wc_format_localized_decimal( $v['amount'] ) : '',
				'attrs' => array(
					'min'  => '0',
					'step' => 'any',
				),
				'hint'  => __( 'Percentage (for example 25) or an amount per item. Only used when Deposit is “Take a deposit”.', 'payahead' ),
			)
		);
		Kit::select(
			array(
				'id'      => '_payahead_deposit_mode',
				'label'   => __( 'Pay in full', 'payahead' ),
				'options' => array(
					'choice' => __( 'Allowed, customer chooses', 'payahead' ),
					'forced' => __( 'Not allowed, deposit only', 'payahead' ),
				),
				'value'   => 'forced' === $v['mode'] ? 'forced' : 'choice',
			)
		);
	}

	/**
	 * Save the product tab.
	 *
	 * @param \WC_Product $product Product.
	 */
	public static function save( $product ) {
		// WooCommerce has verified the product edit nonce before this action runs.
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$was_preorder = 'yes' === $product->get_meta( '_payahead_preorder' );
		if ( $product->is_type( 'simple' ) ) {
			$product->update_meta_data( '_payahead_preorder', isset( $_POST['_payahead_preorder'] ) ? 'yes' : 'no' );
			$product->update_meta_data( '_payahead_release', isset( $_POST['_payahead_release'] ) ? self::from_local( sanitize_text_field( wp_unslash( $_POST['_payahead_release'] ) ) ) : 0 );
			$product->update_meta_data( '_payahead_button_text', isset( $_POST['_payahead_button_text'] ) ? sanitize_text_field( wp_unslash( $_POST['_payahead_button_text'] ) ) : '' );
			$product->update_meta_data( '_payahead_message', isset( $_POST['_payahead_message'] ) ? sanitize_text_field( wp_unslash( $_POST['_payahead_message'] ) ) : '' );
		}
		$dep = isset( $_POST['_payahead_deposit'] ) ? sanitize_key( wp_unslash( $_POST['_payahead_deposit'] ) ) : 'inherit';
		$product->update_meta_data( '_payahead_deposit', in_array( $dep, array( 'yes', 'no' ), true ) ? $dep : 'inherit' );
		$product->update_meta_data( '_payahead_deposit_type', isset( $_POST['_payahead_deposit_type'] ) && 'fixed' === $_POST['_payahead_deposit_type'] ? 'fixed' : 'percent' );
		$product->update_meta_data( '_payahead_deposit_amount', isset( $_POST['_payahead_deposit_amount'] ) ? wc_format_decimal( sanitize_text_field( wp_unslash( $_POST['_payahead_deposit_amount'] ) ) ) : '' );
		$product->update_meta_data( '_payahead_deposit_mode', isset( $_POST['_payahead_deposit_mode'] ) && 'forced' === $_POST['_payahead_deposit_mode'] ? 'forced' : 'choice' );
		// phpcs:enable

		/**
		 * Fires when a product's Payahead fields are saved (before the product is saved).
		 *
		 * @param \WC_Product $product Product.
		 */
		do_action( 'payahead_save_product', $product );

		if ( $product->is_type( 'simple' ) ) {
			Release::after_save( $product, $was_preorder );
		}
	}

	/**
	 * Fields in each variation.
	 *
	 * @param int      $loop           Index.
	 * @param array    $variation_data Data.
	 * @param \WP_Post $variation      Variation post.
	 */
	public static function variation_fields( $loop, $variation_data, $variation ) {
		$v = wc_get_product( $variation->ID );
		if ( ! $v ) {
			return;
		}
		echo '<div class="payahead-variation" style="clear:both;border-top:1px solid #eee;padding-top:8px">';
		// WooCommerce's own variation checkboxes (Enabled, Virtual) wrap the box in its label; match them.
		echo '<p class="form-row form-row-full"><label><input type="checkbox" class="checkbox" name="' . esc_attr( "_payahead_preorder[{$loop}]" ) . '" value="yes"' . checked( 'yes', $v->get_meta( '_payahead_preorder' ), false ) . '> ' . esc_html__( 'Pre-order', 'payahead' ) . '</label>';
		echo '<span class="description" style="display:block;margin-top:2px">' . esc_html__( 'Take orders before this variation is in stock.', 'payahead' ) . '</span></p>';
		woocommerce_wp_text_input(
			array(
				'id'                => "_payahead_release_{$loop}",
				'name'              => "_payahead_release[{$loop}]",
				'label'             => __( 'Pre-order release date (empty: when available)', 'payahead' ),
				'type'              => 'datetime-local',
				'value'             => self::to_local( absint( $v->get_meta( '_payahead_release' ) ) ),
				'wrapper_class'     => 'form-row form-row-first',
				'custom_attributes' => array( 'step' => '60' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'            => "_payahead_button_text_{$loop}",
				'name'          => "_payahead_button_text[{$loop}]",
				'label'         => __( 'Pre-order button text', 'payahead' ),
				'value'         => $v->get_meta( '_payahead_button_text' ),
				'placeholder'   => Preorders::label( new \WC_Product_Simple() ),
				'wrapper_class' => 'form-row form-row-last',
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'            => "_payahead_message_{$loop}",
				'name'          => "_payahead_message[{$loop}]",
				'label'         => __( 'Pre-order message ({date} = release date)', 'payahead' ),
				'value'         => $v->get_meta( '_payahead_message' ),
				'placeholder'   => __( 'Store default', 'payahead' ),
				'wrapper_class' => 'form-row form-row-full',
			)
		);
		/**
		 * Fires at the end of a variation's pre-order fields.
		 *
		 * @param int                   $loop Index.
		 * @param \WC_Product_Variation $v    Variation.
		 */
		do_action( 'payahead_variation_fields', $loop, $v );
		echo '</div>';
	}

	/**
	 * Save a variation.
	 *
	 * @param \WC_Product_Variation $variation Variation.
	 * @param int                   $i         Index.
	 */
	public static function save_variation( $variation, $i ) {
		// WooCommerce has verified the save-variations nonce before this action runs.
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$was = 'yes' === $variation->get_meta( '_payahead_preorder' );
		$variation->update_meta_data( '_payahead_preorder', isset( $_POST['_payahead_preorder'][ $i ] ) ? 'yes' : 'no' );
		$variation->update_meta_data( '_payahead_release', isset( $_POST['_payahead_release'][ $i ] ) ? self::from_local( sanitize_text_field( wp_unslash( $_POST['_payahead_release'][ $i ] ) ) ) : 0 );
		$variation->update_meta_data( '_payahead_button_text', isset( $_POST['_payahead_button_text'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['_payahead_button_text'][ $i ] ) ) : '' );
		$variation->update_meta_data( '_payahead_message', isset( $_POST['_payahead_message'][ $i ] ) ? sanitize_text_field( wp_unslash( $_POST['_payahead_message'][ $i ] ) ) : '' );
		// phpcs:enable

		/**
		 * Fires when a variation's Payahead fields are saved.
		 *
		 * @param \WC_Product_Variation $variation Variation.
		 * @param int                   $i         Index.
		 */
		do_action( 'payahead_save_variation', $variation, $i );
		Release::after_save( $variation, $was );
	}

	/**
	 * Category fields on the "Add new category" form.
	 */
	public static function category_add() {
		wp_nonce_field( 'payahead_category', 'payahead_category_nonce' );
		echo '<div class="form-field"><label for="payahead-cat-deposit">' . esc_html__( 'Deposit', 'payahead' ) . '</label>';
		self::category_inputs( array() );
		echo '</div>';
	}

	/**
	 * Category fields on the edit screen.
	 *
	 * @param \WP_Term $term Term.
	 */
	public static function category_edit( $term ) {
		echo '<tr class="form-field"><th scope="row"><label for="payahead-cat-deposit">' . esc_html__( 'Deposit', 'payahead' ) . '</label></th><td>';
		wp_nonce_field( 'payahead_category', 'payahead_category_nonce' );
		self::category_inputs(
			array(
				'enabled' => get_term_meta( $term->term_id, '_payahead_deposit', true ),
				'type'    => get_term_meta( $term->term_id, '_payahead_deposit_type', true ),
				'amount'  => get_term_meta( $term->term_id, '_payahead_deposit_amount', true ),
				'mode'    => get_term_meta( $term->term_id, '_payahead_deposit_mode', true ),
			)
		);
		echo '</td></tr>';
	}

	/**
	 * The category inputs.
	 *
	 * @param array $v Values.
	 */
	private static function category_inputs( array $v ) {
		$v = wp_parse_args(
			$v,
			array(
				'enabled' => 'inherit',
				'type'    => 'percent',
				'amount'  => '',
				'mode'    => 'choice',
			)
		);
		echo '<select id="payahead-cat-deposit" name="payahead_cat[enabled]">';
		foreach ( array(
			'inherit' => __( 'Use the store setting', 'payahead' ),
			'yes'     => __( 'Yes, take a deposit on products in this category', 'payahead' ),
			'no'      => __( 'No deposit in this category', 'payahead' ),
		) as $k => $label ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $v['enabled'] ? $v['enabled'] : 'inherit', $k, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select><p style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px">';
		echo '<select name="payahead_cat[type]" aria-label="' . esc_attr__( 'Deposit type', 'payahead' ) . '"><option value="percent"' . selected( $v['type'], 'percent', false ) . '>' . esc_html__( 'Percentage', 'payahead' ) . '</option><option value="fixed"' . selected( $v['type'], 'fixed', false ) . '>' . esc_html__( 'Fixed amount per item', 'payahead' ) . '</option></select>';
		echo '<input type="number" min="0" step="any" style="width:110px" name="payahead_cat[amount]" value="' . esc_attr( $v['amount'] ) . '" aria-label="' . esc_attr__( 'Deposit amount', 'payahead' ) . '" placeholder="' . esc_attr__( 'Amount', 'payahead' ) . '">';
		echo '<select name="payahead_cat[mode]" aria-label="' . esc_attr__( 'Pay in full', 'payahead' ) . '"><option value="choice"' . selected( $v['mode'], 'choice', false ) . '>' . esc_html__( 'Customer chooses', 'payahead' ) . '</option><option value="forced"' . selected( $v['mode'], 'forced', false ) . '>' . esc_html__( 'Always a deposit', 'payahead' ) . '</option></select>';
		echo '</p><p class="description">' . esc_html__( 'A product\'s own deposit setting wins over its category.', 'payahead' ) . '</p>';
	}

	/**
	 * Save category fields.
	 *
	 * @param int $term_id Term id.
	 */
	public static function category_save( $term_id ) {
		if ( ! isset( $_POST['payahead_category_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['payahead_category_nonce'] ) ), 'payahead_category' ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_product_terms' ) || ! isset( $_POST['payahead_cat'] ) || ! is_array( $_POST['payahead_cat'] ) ) {
			return;
		}
		$in      = map_deep( wp_unslash( $_POST['payahead_cat'] ), 'sanitize_text_field' );
		$enabled = isset( $in['enabled'] ) && in_array( $in['enabled'], array( 'yes', 'no' ), true ) ? $in['enabled'] : 'inherit';
		update_term_meta( $term_id, '_payahead_deposit', $enabled );
		update_term_meta( $term_id, '_payahead_deposit_type', isset( $in['type'] ) && 'fixed' === $in['type'] ? 'fixed' : 'percent' );
		update_term_meta( $term_id, '_payahead_deposit_amount', isset( $in['amount'] ) ? wc_format_decimal( $in['amount'] ) : '' );
		update_term_meta( $term_id, '_payahead_deposit_mode', isset( $in['mode'] ) && 'forced' === $in['mode'] ? 'forced' : 'choice' );
	}
}
