<?php
/**
 * Email template: customer_payahead_payment_request (plain text).
 *
 * Copy to yourtheme/woocommerce/emails/plain/customer-payahead-payment-request.php to change it.
 *
 * @package Payahead
 * @var WC_Order      $order
 * @var WC_Order|null $parent_order
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- These are WooCommerce's own email template hooks.

echo "=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n";
echo esc_html( wp_strip_all_tags( $email_heading ) ) . "\n";
echo "=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=-=\n\n";

echo esc_html( $order->get_billing_first_name() ? sprintf( /* translators: %s: first name. */ __( 'Hi %s,', 'payahead' ), $order->get_billing_first_name() ) : __( 'Hi,', 'payahead' ) ) . "\n\n";
$payahead_text = $parent_order
	? sprintf( /* translators: 1: amount, 2: order number. */ __( 'A payment of %1$s is due for your order #%2$s. You can pay it with the link below.', 'payahead' ), \Payahead\Money::text( $order->get_total(), array( 'currency' => $order->get_currency() ) ), $parent_order->get_order_number() )
	: __( 'A payment is due for your order. You can pay it with the link below.', 'payahead' );
$payahead_due  = (int) $order->get_meta( '_payahead_due' );
echo esc_html( $payahead_text ) . "\n\n";
if ( $payahead_due ) {
	/* translators: %s: due date. */
	echo esc_html( sprintf( __( 'Due by %s.', 'payahead' ), wp_date( get_option( 'date_format' ), $payahead_due ) ) ) . "\n\n";
}
echo esc_html__( 'Pay now:', 'payahead' ) . ' ' . esc_url_raw( $order->get_checkout_payment_url() ) . "\n\n";

do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
echo "\n----------------------------------------\n\n";
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment

if ( $additional_content ) {
	echo "\n" . esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n";
}
echo "\n" . wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
