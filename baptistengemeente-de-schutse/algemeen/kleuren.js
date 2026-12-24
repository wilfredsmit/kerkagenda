( function ( $ ) {
	'use strict';

	const voorbeeld = document.getElementById( 'bgds-voorbeeld' );

	// Een lege kleur valt terug op de standaard; is die er niet, dan geldt het thema.
	function toon( veld, kleur ) {
		const waarde = kleur || veld.dataset.defaultColor;
		const schuif = document.querySelector( '[data-voor="' + veld.dataset.naam + '"]' );
		if ( schuif ) {
			schuif.disabled = ! waarde;
			schuif.parentNode.querySelector( 'output' ).textContent = schuif.value + '%';
		}
		if ( waarde && voorbeeld ) {
			const dekking = schuif ? 100 - schuif.value : 100;
			voorbeeld.style.setProperty( '--bgds-' + veld.dataset.naam, 'color-mix(in srgb, ' + waarde + ' ' + dekking + '%, transparent)' );
		}
	}

	$( '.bgds-kleur' ).each( function () {
		const veld = this;
		let kleur = veld.value;
		const wijzig = ( nieuw ) => {
			kleur = nieuw;
			toon( veld, kleur );
		};
		wijzig( kleur );
		$( veld ).wpColorPicker( {
			change: ( event, ui ) => wijzig( ui.color.toString() ),
			clear: () => wijzig( '' ),
		} );
		$( '[data-voor="' + veld.dataset.naam + '"]' ).on( 'input', () => toon( veld, kleur ) );
	} );
} )( window.jQuery );
