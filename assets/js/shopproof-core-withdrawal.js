/**
 * Shopproof on WooCommerce's own withdrawal form (WooCommerce 11.1 and later).
 *
 * Two helpers, both optional: WooCommerce's form works the same without them.
 * 1. One tap: the signed link from the order email fills in the customer's name, email and
 *    order number (only fields that are still empty).
 * 2. Item picker: when the customer chooses "Specific items only", the order's items are listed
 *    with photos. Ticked items are written into WooCommerce's details field as lines of text
 *    ("2 x Blue mug"), so WooCommerce receives the request in its usual shape.
 *
 * Settings come from window.shopproofCoreWithdrawal (see Shopproof_Core_Withdrawal::enqueue()).
 */
(function () {
	"use strict";

	var config = window.shopproofCoreWithdrawal;
	if ( ! config || ! window.fetch ) {
		return;
	}
	var PREFIX = "order_withdrawal_";
	var text = config.text || {};

	function field( form, name ) {
		return form.querySelector( '[name="' + PREFIX + name + '"]' );
	}

	function setIfEmpty( input, value ) {
		if ( input && "" === input.value && value ) {
			input.value = value;
		}
	}

	function el( tag, attrs, children ) {
		var node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( key ) {
			if ( "text" === key ) {
				node.textContent = attrs[ key ];
			} else if ( false !== attrs[ key ] && null !== attrs[ key ] ) {
				node.setAttribute( key, true === attrs[ key ] ? "" : attrs[ key ] );
			}
		} );
		( children || [] ).forEach( function ( child ) {
			node.appendChild( child );
		} );
		return node;
	}

	var token = "";

	/** One tap: fill in the form from the signed link. */
	function prefill( form ) {
		var params = new URLSearchParams( window.location.search );
		var order = params.get( config.paramOrder );
		var key = params.get( config.paramKey );
		if ( ! order || ! key || ! config.prefillUrl ) {
			return Promise.resolve();
		}
		var url = config.prefillUrl + ( config.prefillUrl.indexOf( "?" ) > -1 ? "&" : "?" ) +
			"order=" + encodeURIComponent( order ) + "&key=" + encodeURIComponent( key );
		return fetch( url, { credentials: "same-origin", headers: { Accept: "application/json" } } )
			.then( function ( response ) {
				return response.ok ? response.json() : null;
			} )
			.then( function ( data ) {
				if ( ! data ) {
					return;
				}
				token = typeof data.token === "string" ? data.token : "";
				// The link's key is not left in the address bar, history or a shared screenshot.
				if ( window.history && window.history.replaceState ) {
					params.delete( config.paramOrder );
					params.delete( config.paramKey );
					var rest = params.toString();
					window.history.replaceState( null, "", window.location.pathname + ( rest ? "?" + rest : "" ) + window.location.hash );
				}
				setIfEmpty( field( form, "first_name" ), data.firstName );
				setIfEmpty( field( form, "last_name" ), data.lastName );
				setIfEmpty( field( form, "email" ), data.email );
				setIfEmpty( field( form, "email_confirmation" ), data.email );
				setIfEmpty( field( form, "order_number" ), data.order );
			} )
			.catch( function () {} );
	}

	/** Item picker under "Specific items only". */
	function picker( form ) {
		var details = field( form, "additional_details" );
		var radios = form.querySelectorAll( '[name="' + PREFIX + 'withdrawal_type"]' );
		if ( ! details || ! radios.length || ! config.itemsUrl ) {
			return;
		}
		var row = details.closest( ".form-row" ) || details.parentNode;
		var status = el( "p", { class: "shopproof-core-picker__status", role: "status", "aria-live": "polite" } );
		var box = el( "fieldset", { class: "shopproof-core-picker", hidden: true }, [
			el( "legend", { text: text.legend || "Which items do you want to withdraw from?" } ),
			status,
		] );
		row.parentNode.insertBefore( box, row );
		var loadedFor = "";
		var rows = [];

		// The item lines this picker wrote last, so what the customer typed below them is kept.
		var written = "";

		function write() {
			var lines = rows
				.filter( function ( r ) {
					return r.check.checked;
				} )
				.map( function ( r ) {
					var qty = r.qty ? Number( r.qty.value ) : r.item.quantity;
					return qty + " x " + r.item.name;
				} )
				.join( "\n" );
			var own = details.value;
			if ( written && own.indexOf( written ) === 0 ) {
				own = own.slice( written.length );
			}
			own = own.replace( /^\s+/, "" );
			written = lines;
			details.value = lines && own ? lines + "\n\n" + own : lines || own;
			details.dispatchEvent( new Event( "input", { bubbles: true } ) );
		}

		function show( items, note ) {
			Array.prototype.slice.call( box.querySelectorAll( ".shopproof-core-picker__item, .shopproof-core-picker__note" ) )
				.forEach( function ( node ) {
					node.remove();
				} );
			rows = [];
			items.forEach( function ( item, i ) {
				var id = "shopproof-core-item-" + i;
				var check = el( "input", { type: "checkbox", id: id, disabled: !! item.excluded } );
				var label = el( "label", { for: id }, [
					item.image ? el( "img", { src: item.image, alt: "", width: "48", height: "48", loading: "lazy" } ) : document.createTextNode( "" ),
					el( "span", { text: item.quantity > 1 ? item.quantity + " x " + item.name : item.name } ),
				] );
				var parts = [ check, label ];
				var qty = null;
				if ( item.quantity > 1 && ! item.excluded ) {
					var qid = id + "-qty";
					qty = el( "select", { id: qid } );
					for ( var n = 1; n <= item.quantity; n++ ) {
						qty.appendChild( el( "option", { value: String( n ), selected: n === item.quantity, text: String( n ) } ) );
					}
					parts.push( el( "label", { for: qid, class: "shopproof-core-picker__qty", text: text.quantity || "Quantity" } ), qty );
					qty.addEventListener( "change", write );
				}
				if ( item.excluded ) {
					parts.push( el( "span", { class: "shopproof-core-picker__excluded", text: text.excluded || "Cannot be withdrawn" } ) );
				}
				box.appendChild( el( "div", { class: "shopproof-core-picker__item" }, parts ) );
				check.addEventListener( "change", write );
				rows.push( { item: item, check: check, qty: qty } );
			} );
			if ( note ) {
				box.appendChild( el( "p", { class: "shopproof-core-picker__note", text: note } ) );
			}
		}

		function load() {
			var email = field( form, "email" );
			var order = field( form, "order_number" );
			var who = ( order ? order.value.trim() : "" ) + "\n" + ( email ? email.value.trim() : "" ) + "\n" + token;
			if ( who === loadedFor ) {
				return;
			}
			if ( ! token && ( ! order || ! order.value.trim() || ! email || ! email.value.trim() ) ) {
				status.textContent = text.needOrder || "Enter your email address and order number above to choose items.";
				return;
			}
			loadedFor = who;
			status.textContent = text.loading || "Loading your items...";
			var body = new FormData();
			body.append( "order", order ? order.value.trim() : "" );
			body.append( "email", email ? email.value.trim() : "" );
			body.append( "orderToken", token );
			fetch( config.itemsUrl, { method: "POST", body: body, credentials: "same-origin" } )
				.then( function ( response ) {
					return response.ok ? response.json() : null;
				} )
				.then( function ( data ) {
					var items = data && Array.isArray( data.items ) ? data.items : [];
					if ( ! items.length ) {
						loadedFor = "";
						show( [], "" );
						status.textContent = text.notFound || "We could not list the items of this order. Please name them in the field below.";
						return;
					}
					status.textContent = "";
					show( items, typeof data.excludedNote === "string" ? data.excludedNote : "" );
				} )
				.catch( function () {
					loadedFor = "";
					status.textContent = text.notFound || "We could not list the items of this order. Please name them in the field below.";
				} );
		}

		function update() {
			var chosen = form.querySelector( '[name="' + PREFIX + 'withdrawal_type"]:checked' );
			var specific = chosen && "specific_items_only" === chosen.value;
			box.hidden = ! specific;
			if ( specific ) {
				load();
			}
		}

		Array.prototype.forEach.call( radios, function ( radio ) {
			radio.addEventListener( "change", update );
		} );
		[ "email", "order_number" ].forEach( function ( name ) {
			var input = field( form, name );
			if ( input ) {
				input.addEventListener( "change", update );
			}
		} );
		update();
	}

	function start() {
		var first = document.querySelector( '[name="' + PREFIX + 'first_name"]' );
		var form = first && first.form;
		if ( ! form ) {
			return;
		}
		prefill( form ).then( function () {
			picker( form );
		} );
	}

	if ( "loading" === document.readyState ) {
		document.addEventListener( "DOMContentLoaded", start );
	} else {
		start();
	}
})();
