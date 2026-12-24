( function ( wp ) {
	'use strict';

	const el = wp.element.createElement;
	const { __ } = wp.i18n;
	const { registerBlockType } = wp.blocks;
	const { useBlockProps, InspectorControls } = wp.blockEditor;
	const { PanelBody, SelectControl, RangeControl, Placeholder, Disabled } = wp.components;
	const ServerSideRender = wp.serverSideRender.ServerSideRender || wp.serverSideRender;
	const domein = 'baptistengemeente-de-schutse';

	function voorbeeld( naam, attributes ) {
		return el( Disabled, null, el( ServerSideRender, { block: naam, attributes, skipBlockSupportAttributes: true } ) );
	}

	registerBlockType( 'bgds/eerstvolgende-dienst', {
		edit: ( { attributes } ) => el( 'div', useBlockProps(), voorbeeld( 'bgds/eerstvolgende-dienst', attributes ) ),
		save: () => null,
	} );

	registerBlockType( 'bgds/dienstenlijst', {
		edit: ( { attributes, setAttributes } ) =>
			el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Instellingen', domein ) },
						el( SelectControl, {
							label: __( 'Periode', domein ),
							value: attributes.periode,
							options: [
								{ value: 'komend', label: __( 'Komende diensten', domein ) },
								{ value: 'afgelopen', label: __( 'Afgelopen diensten', domein ) },
							],
							onChange: ( periode ) => setAttributes( { periode } ),
						} ),
						el( RangeControl, {
							label: __( 'Aantal', domein ),
							value: attributes.aantal,
							min: 1,
							max: 50,
							onChange: ( aantal ) => setAttributes( { aantal } ),
						} )
					)
				),
				voorbeeld( 'bgds/dienstenlijst', attributes )
			),
		save: () => null,
	} );

	registerBlockType( 'bgds/dienst-details', {
		edit: () =>
			el(
				'div',
				useBlockProps(),
				el( Placeholder, {
					icon: 'calendar-alt',
					label: __( 'Dienstgegevens', domein ),
					instructions: __( 'Hier staan op de website datum, spreker, thema, bijzonderheden en video.', domein ),
				} )
			),
		save: () => null,
	} );

	registerBlockType( 'bgds/agenda', {
		edit: ( { attributes } ) => el( 'div', useBlockProps(), voorbeeld( 'bgds/agenda', attributes ) ),
		save: () => null,
	} );

	registerBlockType( 'bgds/activiteit-details', {
		edit: () =>
			el(
				'div',
				useBlockProps(),
				el( Placeholder, {
					icon: 'calendar-alt',
					label: __( 'Activiteitgegevens', domein ),
					instructions: __( 'Hier staan op de website het tijdstip, de locatie, de omschrijving en de eerstvolgende keer.', domein ),
				} )
			),
		save: () => null,
	} );

	registerBlockType( 'bgds/abonneren', {
		edit: ( { attributes, setAttributes } ) =>
			el(
				'div',
				useBlockProps(),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __( 'Instellingen', domein ) },
						el( SelectControl, {
							label: __( 'Waarop abonneren', domein ),
							value: attributes.feed,
							options: [
								{ value: 'alles', label: __( 'Diensten en activiteiten', domein ) },
								{ value: 'diensten', label: __( 'Alleen diensten', domein ) },
								{ value: 'agenda', label: __( 'Alleen activiteiten', domein ) },
							],
							onChange: ( feed ) => setAttributes( { feed } ),
						} ),
						el( SelectControl, {
							label: __( 'Uitlijning', domein ),
							value: attributes.uitlijning,
							options: [
								{ value: 'links', label: __( 'Links', domein ) },
								{ value: 'midden', label: __( 'Midden', domein ) },
								{ value: 'rechts', label: __( 'Rechts', domein ) },
							],
							onChange: ( uitlijning ) => setAttributes( { uitlijning } ),
						} )
					)
				),
				voorbeeld( 'bgds/abonneren', attributes )
			),
		save: () => null,
	} );
} )( window.wp );
