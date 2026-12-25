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
		add_filter( 'woocommerce_get_settings_products', array( __CLASS__, 'kit_output' ), 1000, 2 );
		add_action( 'woocommerce_admin_field_payahead_kit_section', array( __CLASS__, 'render' ) );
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
				'desc'  => __( 'Turn pre-orders on for a product in its Product data box, on the “Pre-order & deposit” tab (or per variation). These are the defaults it uses.', 'payahead' ),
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
	 * While WooCommerce draws our section (and only then), hand it one field that draws every field with the kit.
	 * Saving still reads the real fields, so option names, checkbox yes/no and select checks are WooCommerce's.
	 *
	 * @param array  $settings Settings.
	 * @param string $current  Current section.
	 * @return array
	 */
	public static function kit_output( $settings, $current ) {
		if ( self::SECTION !== $current || ! doing_action( 'woocommerce_settings_products' ) ) {
			return $settings;
		}
		return array(
			array(
				'type'   => 'payahead_kit_section',
				'id'     => 'payahead_kit_section',
				'fields' => $settings,
			),
		);
	}

	/**
	 * Our section, drawn with the kit inside a .cb box. WooCommerce's tabs, form and Save button stay its own.
	 *
	 * @param array $field The kit section field.
	 */
	public static function render( $field ) {
		$fields = isset( $field['fields'] ) ? (array) $field['fields'] : array();
		echo '<div class="cb payahead-box payahead-settings" data-theme="light"><div class="cb-stack">';
		$open = false;
		foreach ( $fields as $f ) {
			$type = isset( $f['type'] ) ? $f['type'] : 'text';
			$id   = isset( $f['id'] ) ? $f['id'] : '';
			$desc = isset( $f['desc'] ) ? wp_strip_all_tags( $f['desc'] ) : '';
			if ( 'title' === $type ) {
				echo '<section class="cb-card payahead-group"><div><h2 class="cb-h2">' . esc_html( isset( $f['title'] ) ? $f['title'] : '' ) . '</h2>';
				if ( '' !== $desc ) {
					echo '<p class="cb-muted">' . esc_html( $desc ) . '</p>';
				}
				echo '</div><div class="payahead-grid">';
				$open = true;
				if ( '' !== $id ) {
					do_action( 'woocommerce_settings_' . sanitize_title( $id ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WooCommerce.Commenting.CommentHooks.MissingHookComment -- WooCommerce's own hook, fired where it would fire.
				}
				continue;
			}
			if ( 'sectionend' === $type ) {
				if ( '' !== $id ) {
					do_action( 'woocommerce_settings_' . sanitize_title( $id ) . '_end' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WooCommerce.Commenting.CommentHooks.MissingHookComment -- WooCommerce's own hook.
				}
				if ( $open ) {
					echo '</div></section>';
					$open = false;
				}
				if ( '' !== $id ) {
					do_action( 'woocommerce_settings_' . sanitize_title( $id ) . '_after' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WooCommerce.Commenting.CommentHooks.MissingHookComment -- WooCommerce's own hook.
				}
				continue;
			}
			$label   = isset( $f['title'] ) ? $f['title'] : '';
			$default = isset( $f['default'] ) ? $f['default'] : '';
			$value   = get_option( $id, $default );
			if ( 'checkbox' === $type ) {
				Kit::toggle(
					array(
						'id'      => $id,
						'label'   => $label,
						'hint'    => $desc,
						'checked' => 'yes' === $value,
						'class'   => 'payahead-wide',
					)
				);
			} elseif ( 'select' === $type ) {
				$options = isset( $f['options'] ) ? (array) $f['options'] : array();
				$longest = $options ? max( array_map( 'mb_strlen', array_map( 'strval', $options ) ) ) : 0;
				Kit::select(
					array(
						'id'      => $id,
						'label'   => $label,
						'options' => $options,
						'value'   => $value,
						'hint'    => $desc,
						'class'   => $longest > 30 ? 'payahead-wide' : '', // Long options get the full row, so they show in full.
					)
				);
			} elseif ( in_array( $type, array( 'text', 'number', 'email', 'password', 'url' ), true ) ) {
				Kit::input(
					array(
						'id'          => $id,
						'label'       => $label,
						'type'        => $type,
						'value'       => is_scalar( $value ) ? (string) $value : '',
						'hint'        => $desc,
						'placeholder' => isset( $f['placeholder'] ) ? $f['placeholder'] : '',
						'attrs'       => isset( $f['custom_attributes'] ) ? (array) $f['custom_attributes'] : array(),
						'class'       => isset( $f['css'] ) && false !== strpos( $f['css'], 'min-width' ) ? 'payahead-wide' : '',
					)
				);
			} else {
				// A field type we do not draw (added by another plugin): WooCommerce draws it.
				echo '<div class="payahead-wide"><table class="form-table"><tbody>';
				\WC_Admin_Settings::output_fields( array( $f ) );
				echo '</tbody></table></div>';
			}
		}
		if ( $open ) {
			echo '</div></section>';
		}
		echo '</div></div>';
	}

	/**
	 * Links on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function links( $links ) {
		$links[] = sprintf( '<a href="%1$s">%2$s</a>', esc_url( self::url() ), esc_html__( 'Settings', 'payahead' ) );
		return $links;
	}
}
