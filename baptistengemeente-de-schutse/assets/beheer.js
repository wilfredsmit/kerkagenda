( function () {
	'use strict';

	const houder = document.querySelector( '.bgds-rijen' );
	if ( ! houder ) {
		return;
	}
	const sjabloon = houder.querySelector( 'template' );
	const toevoegen = houder.querySelector( '.bgds-rij-toevoegen' );
	let nummer = houder.querySelectorAll( '.bgds-rij' ).length;

	// De nieuwe datum en tijd zijn alleen nodig bij verplaatsen.
	function werkBij( rij ) {
		rij.querySelector( '.bgds-rij__nieuw' ).hidden = rij.querySelector( 'select' ).value !== 'verplaatst';
	}

	houder.querySelectorAll( '.bgds-rij' ).forEach( werkBij );
	houder.addEventListener( 'change', ( event ) => {
		if ( event.target.matches( '.bgds-rij select' ) ) {
			werkBij( event.target.closest( '.bgds-rij' ) );
		}
	} );
	houder.addEventListener( 'click', ( event ) => {
		if ( event.target.closest( '.bgds-rij-verwijderen' ) ) {
			event.target.closest( '.bgds-rij' ).remove();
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
