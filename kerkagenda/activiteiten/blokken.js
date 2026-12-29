( function ( wp, blokken ) {
	'use strict';

	const el = wp.element.createElement;
	const { __ } = wp.i18n;
	const { RangeControl } = wp.components;
	const domein = 'kerkagenda';

	blokken.metVoorbeeld( 'kagenda/activiteitenlijst', ( attributes, setAttributes ) => [
		el( RangeControl, {
			label: __( 'Aantal', domein ),
			value: attributes.aantal,
			min: 1,
			max: 50,
			onChange: ( aantal ) => setAttributes( { aantal } ),
		} ),
	] );

	blokken.metUitleg( 'kagenda/activiteit-details', __( 'Activiteitgegevens', domein ), __( 'Hier staan op de website het tijdstip, de afbeelding, de locatie, de omschrijving en de eerstvolgende keer.', domein ) );
} )( window.wp, window.kagendaBlokken );
