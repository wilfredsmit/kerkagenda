( function ( $ ) {
	'use strict';

	const voorbeeld = document.getElementById( 'kagenda-voorbeeld' );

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
			voorbeeld.style.setProperty( '--kagenda-' + veld.dataset.naam, 'color-mix(in srgb, ' + waarde + ' ' + dekking + '%, transparent)' );
		}
	}

	// Hoeken en schaduw. De getallen zijn gelijk aan die in class-vorm.php.
	function vorm( schuif ) {
		const deel = schuif.value / 100;
		schuif.parentNode.querySelector( 'output' ).textContent = schuif.value + '%';
		if ( schuif.dataset.vorm === 'ronding' ) {
			voorbeeld.style.setProperty( '--kagenda-ronding', deel );
		} else {
			voorbeeld.style.setProperty( '--kagenda-schaduw-rust', 9 * deel + '%' );
			voorbeeld.style.setProperty( '--kagenda-schaduw-zweef', 16 * deel + '%' );
		}
	}

	$( '[data-vorm]' ).on( 'input', ( event ) => vorm( event.target ) ).each( ( nummer, schuif ) => vorm( schuif ) );

	$( '[data-dikte]' ).on( 'input', ( event ) => {
		const schuif = event.target;
		schuif.parentNode.querySelector( 'output' ).textContent = schuif.value + ' px';
		voorbeeld.style.setProperty( '--kagenda-' + schuif.dataset.dikte + '-dikte', schuif.value + 'px' );
	} );

	$( '.kagenda-kleur' ).each( function () {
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
