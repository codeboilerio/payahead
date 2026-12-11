<?php
/**
 * Unit test bootstrap: loads the pure-logic classes with a few WordPress functions stubbed.
 *
 * @package Payahead
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['payahead_test_filters'] = array();

function apply_filters( $hook, $value ) {
	$args = array_slice( func_get_args(), 1 );
	if ( isset( $GLOBALS['payahead_test_filters'][ $hook ] ) ) {
		return call_user_func_array( $GLOBALS['payahead_test_filters'][ $hook ], $args );
	}
	return $value;
}

require dirname( __DIR__ ) . '/includes/class-money.php';
require dirname( __DIR__ ) . '/includes/class-deposits.php';
