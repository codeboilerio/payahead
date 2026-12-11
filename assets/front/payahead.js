/* Payahead: variation support on the product page (button text and payment choice per variation). */
( function ( $ ) {
	'use strict';
	$( function () {
		$( 'form.variations_form' ).each( function () {
			var $form = $( this );
			var $btn = $form.find( '.single_add_to_cart_button' );
			var $slot = $form.find( '.payahead-slot' );
			var original = $btn.text();
			$form.on( 'found_variation', function ( e, v ) {
				$btn.text( v && v.payahead_preorder && v.payahead_button ? v.payahead_button : original );
				$slot.html( v && v.payahead_choices_html ? v.payahead_choices_html : '' );
			} );
			$form.on( 'reset_data hide_variation', function () {
				$btn.text( original );
				$slot.empty();
			} );
		} );
	} );
}( jQuery ) );
