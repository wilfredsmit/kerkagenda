/* Blokken met de naam van vóór 2.0.0 blijven te bewerken, en zijn om te zetten naar het blok met de nieuwe naam. */
( function ( wp ) {
	'use strict';

	const { registerBlockType, getBlockType, createBlock } = wp.blocks;

	[ 'agenda', 'overzicht', 'abonneren', 'dienstenlijst', 'eerstvolgende-dienst', 'dienst-details', 'activiteitenlijst', 'activiteit-details' ].forEach( ( naam ) => {
		const nieuw = 'kagenda/' + naam;
		const blok = getBlockType( nieuw );
		if ( ! blok ) {
			return;
		}
		registerBlockType( 'bgds/' + naam, {
			edit: blok.edit,
			save: () => null,
			transforms: {
				to: [ { type: 'block', blocks: [ nieuw ], transform: ( attributes ) => createBlock( nieuw, attributes ) } ],
			},
		} );
	} );
} )( window.wp );
