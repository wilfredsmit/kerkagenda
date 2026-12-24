( function ( wp, blokken ) {
	'use strict';

	const el = wp.element.createElement;
	const { __ } = wp.i18n;
	const { RangeControl } = wp.components;
	const domein = 'baptistengemeente-de-schutse';

	blokken.metVoorbeeld( 'bgds/vakanties', ( attributes, setAttributes ) => [
		el( RangeControl, {
			label: __( 'Aantal', domein ),
			value: attributes.aantal,
			min: 1,
			max: 50,
			onChange: ( aantal ) => setAttributes( { aantal } ),
		} ),
	] );
} )( window.wp, window.bgdsBlokken );
