<?php
/**
 * Email template: admin_payahead_payment (plain text).
 *
 * Copy to yourtheme/woocommerce/emails/plain/admin-payahead-payment.php to change it.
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

$payahead_left = $parent_order ? \Payahead\Orders::remaining_display( $parent_order ) : 0;
$payahead_text = sprintf( /* translators: 1: amount, 2: order number, 3: customer name. */ __( '%3$s paid %1$s toward order #%2$s.', 'payahead' ), \Payahead\Money::text( $order->get_total(), array( 'currency' => $order->get_currency() ) ), $parent_order ? $parent_order->get_order_number() : $order->get_order_number(), $order->get_formatted_billing_full_name() );
$payahead_more = $payahead_left > 0
	? sprintf( /* translators: %s: amount. */ __( 'Still to collect on that order: %s.', 'payahead' ), \Payahead\Money::text( $payahead_left, array( 'currency' => $order->get_currency() ) ) )
	: __( 'That order is now paid in full.', 'payahead' );
echo esc_html( $payahead_text ) . "\n" . esc_html( $payahead_more ) . "\n\n";
if ( $parent_order ) {
	echo esc_html__( 'Open the order:', 'payahead' ) . ' ' . esc_url_raw( $parent_order->get_edit_order_url() ) . "\n\n";
}

do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
echo "\n----------------------------------------\n\n";
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment

if ( $additional_content ) {
	echo "\n" . esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n";
}
echo "\n" . wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
