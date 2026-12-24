( function ( wp, blokken ) {
	'use strict';

	const el = wp.element.createElement;
	const { __ } = wp.i18n;
	const { RangeControl, SelectControl } = wp.components;
	const domein = 'baptistengemeente-de-schutse';

	blokken.metVoorbeeld( 'bgds/agenda' );

	blokken.metVoorbeeld( 'bgds/overzicht', ( attributes, setAttributes ) => [
		el( RangeControl, {
			label: __( 'Aantal', domein ),
			value: attributes.aantal,
			min: 1,
			max: 50,
			onChange: ( aantal ) => setAttributes( { aantal } ),
		} ),
	] );

	blokken.metVoorbeeld( 'bgds/abonneren', ( attributes, setAttributes ) => [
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
		} ),
	] );
} )( window.wp, window.bgdsBlokken );
