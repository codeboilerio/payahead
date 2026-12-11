<?php
/**
 * Email template: admin_payahead_payment (HTML).
 *
 * Copy to yourtheme/woocommerce/emails/admin-payahead-payment.php to change it.
 *
 * @package Payahead
 * @var WC_Order      $order
 * @var WC_Order|null $parent_order
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- These are WooCommerce's own email template hooks.

do_action( 'woocommerce_email_header', $email_heading, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment

$payahead_left = $parent_order ? \Payahead\Orders::remaining_display( $parent_order ) : 0;
$payahead_text = sprintf( /* translators: 1: amount, 2: order number, 3: customer name. */ __( '%3$s paid %1$s toward order #%2$s.', 'payahead' ), \Payahead\Money::text( $order->get_total(), array( 'currency' => $order->get_currency() ) ), $parent_order ? $parent_order->get_order_number() : $order->get_order_number(), $order->get_formatted_billing_full_name() );
$payahead_more = $payahead_left > 0
	? sprintf( /* translators: %s: amount. */ __( 'Still to collect on that order: %s.', 'payahead' ), \Payahead\Money::text( $payahead_left, array( 'currency' => $order->get_currency() ) ) )
	: __( 'That order is now paid in full.', 'payahead' );
echo '<p>' . esc_html( $payahead_text ) . '</p>';
echo '<p>' . esc_html( $payahead_more ) . '</p>';
if ( $parent_order ) {
	echo '<p><a class="link" href="' . esc_url( $parent_order->get_edit_order_url() ) . '">' . esc_html__( 'Open the order', 'payahead' ) . '</a></p>';
}

do_action( 'woocommerce_email_order_details', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
do_action( 'woocommerce_email_order_meta', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
do_action( 'woocommerce_email_customer_details', $order, $sent_to_admin, $plain_text, $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment

if ( $additional_content ) {
	echo wp_kses_post( wpautop( wptexturize( $additional_content ) ) );
}

do_action( 'woocommerce_email_footer', $email ); // phpcs:ignore WooCommerce.Commenting.CommentHooks.MissingHookComment
