<?php
/**
 * Email template: customer_payahead_payment_received (plain text).
 *
 * Copy to yourtheme/woocommerce/emails/plain/customer-payahead-payment-received.php to change it.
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
$payahead_left = $parent_order ? \Payahead\Orders::remaining_display( $parent_order ) : 0;
$payahead_text = sprintf( /* translators: 1: amount, 2: order number. */ __( 'We received your payment of %1$s for order #%2$s.', 'payahead' ), \Payahead\Money::text( $order->get_total(), array( 'currency' => $order->get_currency() ) ), $parent_order ? $parent_order->get_order_number() : $order->get_order_number() );
$payahead_more = $payahead_left > 0
	? sprintf( /* translators: %s: amount. */ __( 'Still to pay on that order: %s.', 'payahead' ), \Payahead\Money::text( $payahead_left, array( 'currency' => $order->get_currency() ) ) )
	: __( 'That order is now paid in full.', 'payahead' );
echo esc_html( $payahead_text ) . "\n" . esc_html( $payahead_more ) . "\n\n";

do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
echo "\n----------------------------------------\n\n";
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment

if ( $additional_content ) {
	echo "\n" . esc_html( wp_strip_all_tags( wptexturize( $additional_content ) ) ) . "\n";
}
echo "\n" . wp_kses_post( apply_filters( 'woocommerce_email_footer_text', get_option( 'woocommerce_email_footer_text' ) ) ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
