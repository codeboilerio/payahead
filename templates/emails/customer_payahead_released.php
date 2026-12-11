<?php
/**
 * customer_payahead_released (HTML). Copy to yourtheme/woocommerce/emails/customer_payahead_released.php to change it.
 *
 * @package Payahead
 * @var WC_Order $order
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment

echo '<p>' . esc_html( $order->get_billing_first_name() ? sprintf( /* translators: %s: first name. */ __( 'Hi %s,', 'payahead' ), $order->get_billing_first_name() ) : __( 'Hi,', 'payahead' ) ) . '</p>';
echo '<p>' . esc_html( __( 'Good news: what you pre-ordered is now available, and we are getting your order ready.', 'payahead' ) ) . '</p>';

do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
