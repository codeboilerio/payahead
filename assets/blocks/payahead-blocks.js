/* Payahead: "Balance due later" row in the block cart and checkout order summary. No build step. */
( function () {
	'use strict';
	if ( ! window.wp || ! window.wc || ! window.wc.blocksCheckout || ! window.wp.plugins ) {
		return;
	}
	var el = window.wp.element.createElement;
	var __ = window.wp.i18n.__;
	var price = window.wc.priceFormat;
	var Slot = window.wc.blocksCheckout.ExperimentalOrderMeta;

	function BalanceRow( props ) {
		var cart = props.cart || {};
		var data = ( props.extensions && props.extensions.payahead ) || ( cart.extensions && cart.extensions.payahead );
		if ( ! data || ! parseInt( data.balance, 10 ) ) {
			return null;
		}
		var currency = price.getCurrencyFromPriceResponse( cart.cartTotals || {} );
		return el(
			'div',
			{ className: 'wc-block-components-totals-wrapper payahead-balance' },
			el(
				'div',
				{ className: 'wc-block-components-totals-item' },
				el( 'span', { className: 'wc-block-components-totals-item__label' }, __( 'Balance due later', 'payahead' ) ),
				el( 'span', { className: 'wc-block-components-totals-item__value' }, price.formatPrice( data.balance, currency ) )
			)
		);
	}

	window.wp.plugins.registerPlugin( 'payahead-balance', {
		scope: 'woocommerce-checkout',
		render: function () {
			return el( Slot, null, el( BalanceRow, null ) );
		},
	} );
}() );
