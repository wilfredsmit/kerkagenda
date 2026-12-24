/* Gedeelde bouwstenen voor blokken.js van elk onderdeel. De website maakt de HTML zelf; hier staat alleen de editor. */
( function ( wp ) {
	'use strict';

	const el = wp.element.createElement;
	const { registerBlockType } = wp.blocks;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, Placeholder, Disabled } = wp.components;
	const ServerSideRender = wp.serverSideRender.ServerSideRender || wp.serverSideRender;
	const save = () => null;

	window.bgdsBlokken = {
		/* Blok met een voorbeeld van de server. velden( attributes, setAttributes ) geeft de instellingen in de zijbalk. */
		metVoorbeeld( naam, velden ) {
			registerBlockType( naam, {
				edit: ( { attributes, setAttributes } ) =>
					el(
						'div',
						useBlockProps(),
						velden && el( InspectorControls, null, el( PanelBody, { title: wp.i18n.__( 'Instellingen', 'baptistengemeente-de-schutse' ) }, ...velden( attributes, setAttributes ) ) ),
						el( Disabled, null, el( ServerSideRender, { block: naam, attributes, skipBlockSupportAttributes: true } ) )
					),
				save,
			} );
		},
		/* Blok dat alleen op een detailpagina iets toont; de editor laat uitleg zien. */
		metUitleg( naam, label, instructions ) {
			registerBlockType( naam, {
				edit: () => el( 'div', useBlockProps(), el( Placeholder, { icon: 'calendar-alt', label, instructions } ) ),
				save,
			} );
		},
	};
} )( window.wp );
