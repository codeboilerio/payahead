<?php
/**
 * Email template: customer_payahead_payment_request (HTML).
 *
 * Copy to yourtheme/woocommerce/emails/customer-payahead-payment-request.php to change it.
 *
 * @package Payahead
 * @var WC_Order      $order
 * @var WC_Order|null $parent_order
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- These are WooCommerce's own email template hooks.

do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment

echo '<p>' . esc_html( $order->get_billing_first_name() ? sprintf( /* translators: %s: first name. */ __( 'Hi %s,', 'payahead' ), $order->get_billing_first_name() ) : __( 'Hi,', 'payahead' ) ) . '</p>';
$payahead_text = $parent_order
	? sprintf( /* translators: 1: amount, 2: order number. */ __( 'A payment of %1$s is due for your order #%2$s. You can pay it with the link below.', 'payahead' ), \Payahead\Money::text( $order->get_total(), array( 'currency' => $order->get_currency() ) ), $parent_order->get_order_number() )
	: __( 'A payment is due for your order. You can pay it with the link below.', 'payahead' );
$payahead_due  = (int) $order->get_meta( '_payahead_due' );
echo '<p>' . esc_html( $payahead_text ) . '</p>';
if ( $payahead_due ) {
	/* translators: %s: due date. */
	echo '<p>' . esc_html( sprintf( __( 'Due by %s.', 'payahead' ), wp_date( get_option( 'date_format' ), $payahead_due ) ) ) . '</p>';
}
echo '<p><a class="link" href="' . esc_url( $order->get_checkout_payment_url() ) . '">' . esc_html__( 'Pay now', 'payahead' ) . '</a></p>';

do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
