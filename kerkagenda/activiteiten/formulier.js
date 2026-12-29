( function () {
	'use strict';

	const houder = document.querySelector( '.kagenda-rijen' );
	if ( ! houder ) {
		return;
	}
	const sjabloon = houder.querySelector( 'template' );
	const toevoegen = houder.querySelector( '.kagenda-rij-toevoegen' );
	let nummer = houder.querySelectorAll( '.kagenda-rij' ).length;

	// De nieuwe datum en tijd zijn alleen nodig bij verplaatsen.
	function werkBij( rij ) {
		rij.querySelector( '.kagenda-rij__nieuw' ).hidden = rij.querySelector( 'select' ).value !== 'verplaatst';
	}

	houder.querySelectorAll( '.kagenda-rij' ).forEach( werkBij );
	houder.addEventListener( 'change', ( event ) => {
		if ( event.target.matches( '.kagenda-rij select' ) ) {
			werkBij( event.target.closest( '.kagenda-rij' ) );
		}
	} );
	houder.addEventListener( 'click', ( event ) => {
		if ( event.target.closest( '.kagenda-rij-verwijderen' ) ) {
			event.target.closest( '.kagenda-rij' ).remove();
			toevoegen.focus();
		}
	} );
	toevoegen.addEventListener( 'click', () => {
		const deel = document.createElement( 'div' );
		deel.innerHTML = sjabloon.innerHTML.replaceAll( '__nr__', String( nummer++ ) );
		const rij = deel.firstElementChild;
		sjabloon.before( rij );
		werkBij( rij );
		rij.querySelector( 'input' ).focus();
	} );
} )();
