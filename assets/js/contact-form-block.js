/**
 * The contact form block in the WordPress editor.
 */
( function ( blocks, element, blockEditor, components, i18n, serverSideRender ) {
	'use strict';

	var el = element.createElement;
	var __ = i18n.__;

	blocks.registerBlockType( 'my-site-hand/contact-form', {
		apiVersion: 3,
		title: __( 'Contact form', 'my-site-hand' ),
		description: __( 'Name, email and message. Messages are emailed to you and kept under My Site Hand.', 'my-site-hand' ),
		category: 'widgets',
		icon: 'email',
		attributes: {
			to: { type: 'string', default: '' },
			button: { type: 'string', default: '' },
			thanks: { type: 'string', default: '' }
		},
		supports: { html: false },
		edit: function ( props ) {
			var field = function ( key, label, help, type ) {
				return el( components.TextControl, {
					key: key,
					label: label,
					help: help,
					type: type || 'text',
					value: props.attributes[ key ],
					__nextHasNoMarginBottom: true,
					__next40pxDefaultSize: true,
					onChange: function ( value ) {
						var change = {};
						change[ key ] = value;
						props.setAttributes( change );
					}
				} );
			};
			return el(
				'div',
				blockEditor.useBlockProps(),
				el(
					blockEditor.InspectorControls,
					null,
					el(
						components.PanelBody,
						{ title: __( 'Contact form', 'my-site-hand' ) },
						field( 'to', __( 'Send messages to', 'my-site-hand' ), __( 'Leave empty to use the email address WordPress has for your site.', 'my-site-hand' ), 'email' ),
						field( 'button', __( 'Button', 'my-site-hand' ) ),
						field( 'thanks', __( 'Message after sending', 'my-site-hand' ) )
					)
				),
				el( components.Disabled, null, el( serverSideRender, { block: 'my-site-hand/contact-form', attributes: props.attributes } ) )
			);
		},
		save: function () {
			return null;
		}
	} );
} )( window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.components, window.wp.i18n, window.wp.serverSideRender );
