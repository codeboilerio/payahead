<?php
/**
 * Uninstall: removes settings and product/category settings only when "Remove data on delete" is ticked.
 * Orders keep their records.
 *
 * @package Payahead
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( 'yes' !== get_option( 'payahead_delete_data', 'no' ) ) {
	return;
}

global $wpdb;

$payahead_options = array( 'payahead_button_text', 'payahead_message_dated', 'payahead_message_undated', 'payahead_separate_cart', 'payahead_deposits_enabled', 'payahead_deposit_type', 'payahead_deposit_amount', 'payahead_deposit_mode', 'payahead_deposit_default', 'payahead_delete_data', 'payahead_version' );
foreach ( $payahead_options as $payahead_option ) {
	delete_option( $payahead_option );
}

$payahead_keys = array( '_payahead_preorder', '_payahead_release', '_payahead_released_at', '_payahead_button_text', '_payahead_message', '_payahead_deposit', '_payahead_deposit_type', '_payahead_deposit_amount', '_payahead_deposit_mode' );
foreach ( $payahead_keys as $payahead_key ) {
	delete_post_meta_by_key( $payahead_key );
	// Term meta has no bulk helper; one query per key on uninstall.
	$wpdb->delete( $wpdb->termmeta, array( 'meta_key' => $payahead_key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key
}

if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( 'payahead_sweep' );
	as_unschedule_all_actions( 'payahead_release_product' );
	as_unschedule_all_actions( 'payahead_release_orders' );
}
