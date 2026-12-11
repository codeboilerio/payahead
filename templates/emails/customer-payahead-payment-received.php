<?php
/**
 * Email template: customer_payahead_payment_received (HTML).
 *
 * Copy to yourtheme/woocommerce/emails/customer-payahead-payment-received.php to change it.
 *
 * @package Payahead
 * @var WC_Order      $order
 * @var WC_Order|null $parent_order
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- These are WooCommerce's own email template hooks.

do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment

echo '<p>' . esc_html( $order->get_billing_first_name() ? sprintf( /* translators: %s: first name. */ __( 'Hi %s,', 'payahead' ), $order->get_billing_first_name() ) : __( 'Hi,', 'payahead' ) ) . '</p>';
$payahead_left = $parent_order ? \Payahead\Orders::remaining_display( $parent_order ) : 0;
$payahead_text = sprintf( /* translators: 1: amount, 2: order number. */ __( 'We received your payment of %1$s for order #%2$s.', 'payahead' ), \Payahead\Money::text( $order->get_total(), array( 'currency' => $order->get_currency() ) ), $parent_order ? $parent_order->get_order_number() : $order->get_order_number() );
$payahead_more = $payahead_left > 0
	? sprintf( /* translators: %s: amount. */ __( 'Still to pay on that order: %s.', 'payahead' ), \Payahead\Money::text( $payahead_left, array( 'currency' => $order->get_currency() ) ) )
	: __( 'That order is now paid in full.', 'payahead' );
echo '<p>' . esc_html( $payahead_text ) . '</p>';
echo '<p>' . esc_html( $payahead_more ) . '</p>';

do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
