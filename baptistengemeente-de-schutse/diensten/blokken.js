( function ( wp, blokken ) {
	'use strict';

	const el = wp.element.createElement;
	const { __ } = wp.i18n;
	const { SelectControl, RangeControl, TextControl } = wp.components;
	const domein = 'baptistengemeente-de-schutse';

	blokken.metVoorbeeld( 'bgds/eerstvolgende-dienst', ( attributes, setAttributes ) => [
		el( SelectControl, {
			label: __( 'Weergave', domein ),
			value: attributes.weergave,
			options: [
				{ value: 'tekst', label: __( 'Tekst met kop', domein ) },
				{ value: 'kaart', label: __( 'Kaart, zoals in de agenda', domein ) },
			],
			onChange: ( weergave ) => setAttributes( { weergave } ),
		} ),
	] );

	blokken.metVoorbeeld( 'bgds/dienstenlijst', ( attributes, setAttributes ) => [
		el( SelectControl, {
			label: __( 'Weergave', domein ),
			value: attributes.weergave,
			options: [
				{ value: 'lijst', label: __( 'Lijst', domein ) },
				{ value: 'kaart', label: __( 'Kaarten, zoals in de agenda', domein ) },
			],
			onChange: ( weergave ) => setAttributes( { weergave } ),
		} ),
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
		} ),
		el( TextControl, {
			label: __( 'Spreker', domein ),
			help: __( 'Leeg toont alle sprekers. Schrijf de naam precies als bij Kerkagenda > Sprekers.', domein ),
			value: attributes.spreker,
			onChange: ( spreker ) => setAttributes( { spreker } ),
		} ),
	] );

	blokken.metUitleg( 'bgds/dienst-details', __( 'Dienstgegevens', domein ), __( 'Hier staan op de website datum, afbeelding, spreker, medewerking, thema, bijzonderheden, locatie en video.', domein ) );
} )( window.wp, window.bgdsBlokken );
