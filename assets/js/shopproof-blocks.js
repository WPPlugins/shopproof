/**
 * Shopproof blocks in the block editor and site editor. The blocks are registered on the server
 * from their block.json files and rendered there through the same code as the shortcodes; this
 * script only adds the editor side: a live preview, and a short note with a link to the Shopproof
 * page when a block has nothing to show yet. Plain JavaScript on the WordPress globals, no build.
 */
( function ( wp, data ) {
	if ( ! wp || ! wp.blocks || ! data || ! data.blocks ) {
		return;
	}
	var el = wp.element.createElement;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var ServerSideRender = wp.serverSideRender;
	var select = wp.data && wp.data.select;

	// Blocks whose storefront part is drawn by a script that does not run in the editor.
	var STATIC = { 'withdrawal-form': true };

	function note( slug, title ) {
		return el(
			'div',
			{ className: 'shopproof-block-note', style: { padding: '12px 16px', border: '1px dashed currentColor', opacity: 0.85 } },
			el( 'strong', null, title ),
			el( 'p', { style: { margin: '4px 0 0' } }, data.blocks[ slug ].empty ),
			el( 'p', { style: { margin: '4px 0 0' } }, el( 'a', { href: data.blocks[ slug ].settings, target: '_blank', rel: 'noopener' }, data.link ) )
		);
	}

	function controls( slug, attributes, setAttributes ) {
		if ( 'product-safety' === slug ) {
			return el( InspectorControls, null, el( PanelBody, { title: data.layout }, el( SelectControl, {
				label: data.layout,
				value: attributes.layout || 'full',
				options: [ { value: 'full', label: data.full }, { value: 'compact', label: data.compact } ],
				onChange: function ( value ) { setAttributes( { layout: value } ); }
			} ) ) );
		}
		if ( 'durability-label' === slug ) {
			return el( InspectorControls, null, el( PanelBody, { title: data.display }, el( SelectControl, {
				label: data.display,
				value: attributes.display || '',
				options: [ { value: '', label: data.auto }, { value: 'nested', label: data.nested }, { value: 'full', label: data.big } ],
				onChange: function ( value ) { setAttributes( { display: value } ); }
			} ) ) );
		}
		return null;
	}

	Object.keys( data.blocks ).forEach( function ( slug ) {
		var name = 'shopproof/' + slug;
		wp.blocks.registerBlockType( name, {
			edit: function ( props ) {
				var blockProps = useBlockProps();
				var type = wp.blocks.getBlockType( name );
				var title = type ? type.title : slug;
				var query = {};
				var postId = select && select( 'core/editor' ) ? select( 'core/editor' ).getCurrentPostId() : 0;
				if ( postId && 'number' === typeof postId ) {
					query.post_id = postId;
				}
				var preview = STATIC[ slug ] ? note( slug, title ) : el( ServerSideRender, {
					block: name,
					attributes: props.attributes,
					urlQueryArgs: query,
					EmptyResponsePlaceholder: function () { return note( slug, title ); }
				} );
				return el( 'div', blockProps, controls( slug, props.attributes, props.setAttributes ), preview );
			},
			save: function () {
				return null;
			}
		} );
	} );
}( window.wp, window.shopproofBlocks ) );
