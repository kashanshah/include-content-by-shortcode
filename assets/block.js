( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var components = wp.components;
	var blockEditor = wp.blockEditor;
	var ServerSideRender = wp.serverSideRender;
	var data = window.icbscbksBlock || { snippets: [], addNew: '', editBase: '' };

	var options = [ { value: 0, label: __( '— Choose content —', 'include-content-by-shortcode' ) } ].concat( data.snippets );

	wp.blocks.registerBlockType( 'icbscbks/included-content', {
		apiVersion: 2,
		title: __( 'Included Content', 'include-content-by-shortcode' ),
		description: __( 'Show a piece of Included Content. Edit it once, and it updates everywhere it is used.', 'include-content-by-shortcode' ),
		category: 'widgets',
		icon: 'format-aside',
		keywords: [ 'include', 'snippet', 'shortcode', 'reusable' ],
		supports: { html: false },
		attributes: {
			id: { type: 'number', default: 0 },
			css: { type: 'boolean', default: true },
			js: { type: 'boolean', default: true },
			applyFilters: { type: 'boolean', default: true },
		},

		edit: function ( props ) {
			var attrs = props.attributes;
			var set = props.setAttributes;
			var blockProps = blockEditor.useBlockProps();

			var picker = el( components.SelectControl, {
				label: __( 'Included Content', 'include-content-by-shortcode' ),
				value: attrs.id,
				options: options,
				onChange: function ( value ) {
					set( { id: parseInt( value, 10 ) || 0 } );
				},
			} );

			var inspector = el(
				blockEditor.InspectorControls,
				null,
				el(
					components.PanelBody,
					{ title: __( 'Settings', 'include-content-by-shortcode' ) },
					picker,
					el( components.ToggleControl, {
						label: __( 'Include custom CSS', 'include-content-by-shortcode' ),
						checked: attrs.css,
						onChange: function ( v ) { set( { css: v } ); },
					} ),
					el( components.ToggleControl, {
						label: __( 'Include custom JS', 'include-content-by-shortcode' ),
						checked: attrs.js,
						onChange: function ( v ) { set( { js: v } ); },
					} ),
					el( components.ToggleControl, {
						label: __( 'Apply content filters', 'include-content-by-shortcode' ),
						help: __( 'Turn off if a page builder shows things twice.', 'include-content-by-shortcode' ),
						checked: attrs.applyFilters,
						onChange: function ( v ) { set( { applyFilters: v } ); },
					} ),
					attrs.id ? el( components.ExternalLink, { href: data.editBase + attrs.id }, __( 'Edit this content', 'include-content-by-shortcode' ) ) : null
				)
			);

			var body;
			if ( ! attrs.id ) {
				body = el(
					components.Placeholder,
					{ icon: 'format-aside', label: __( 'Included Content', 'include-content-by-shortcode' ) },
					data.snippets.length
						? picker
						: el( 'a', { href: data.addNew }, __( 'Create your first Included Content', 'include-content-by-shortcode' ) )
				);
			} else {
				body = el( ServerSideRender, {
					block: 'icbscbks/included-content',
					attributes: { id: attrs.id, css: attrs.css, js: false, applyFilters: attrs.applyFilters },
				} );
			}

			return el( 'div', blockProps, inspector, body );
		},

		save: function () {
			return null;
		},
	} );
} )( window.wp );
