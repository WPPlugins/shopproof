/**
 * Shopproof energy label fields: choose the label file or the French index pictogram from the
 * media library, on the product and on each variation. Stores the attachment id.
 */
( function ( $ ) {
	'use strict';
	var texts = window.shopproofEnergy || {};

	function changed( input ) {
		// Variations: tell WooCommerce the variation needs saving.
		$( input ).closest( '.woocommerce_variation' ).addClass( 'variation-needs-update' );
		$( '#variable_product_options' ).find( 'button.save-variation-changes, button.cancel-variation-changes' ).prop( 'disabled', false );
		$( input ).trigger( 'change' );
	}

	$( document ).on( 'click', '.shopproof-energy-pick', function ( event ) {
		event.preventDefault();
		var button = $( this );
		var input = document.getElementById( button.data( 'target' ) );
		var frame = wp.media( {
			title: texts.title,
			button: { text: texts.button },
			multiple: false
		} );
		frame.on( 'select', function () {
			var file = frame.state().get( 'selection' ).first().toJSON();
			input.value = String( file.id );
			button.siblings( '.shopproof-energy-file-name' ).text( file.filename || '' );
			button.siblings( '.shopproof-energy-clear' ).prop( 'hidden', false );
			changed( input );
		} );
		frame.open();
	} );

	$( document ).on( 'click', '.shopproof-energy-clear', function ( event ) {
		event.preventDefault();
		var button = $( this );
		var input = document.getElementById( button.data( 'target' ) );
		input.value = '';
		button.siblings( '.shopproof-energy-file-name' ).text( '' );
		button.prop( 'hidden', true );
		changed( input );
	} );
}( jQuery ) );
