/* Toont bij een nieuwe dienst direct de permalink uit naam en datum. De server maakt hem definitief. */
( function ( $, instellingen ) {
	'use strict';

	const titel = document.getElementById( 'title' );
	const datum = document.getElementById( 'bgds-datum' );
	const slugveld = document.getElementById( 'post_name' );
	const voorbeeld = document.getElementById( 'edit-slug-box' );
	const nonce = document.getElementById( 'samplepermalinknonce' );
	if ( ! titel || ! datum || ! slugveld || ! voorbeeld || ! nonce || ! instellingen.automatisch ) {
		return;
	}

	let automatisch = true;
	let wachttijd;
	let verzoek;
	slugveld.value = ''; // Leeg betekent: de server maakt het adres uit naam en datum.

	async function toon() {
		const delen = datum.value.split( '-' );
		if ( ! automatisch || delen.length !== 3 || Number( delen[ 0 ] ) < 1000 ) {
			return;
		}
		verzoek?.abort();
		verzoek = new AbortController();
		const naam = titel.value.trim() || instellingen.standaardtitel;
		try {
			const antwoord = await fetch( window.ajaxurl, {
				method: 'POST',
				signal: verzoek.signal,
				body: new URLSearchParams( {
					action: 'sample-permalink',
					post_id: document.getElementById( 'post_ID' ).value,
					new_slug: naam + ' ' + delen.reverse().join( '-' ),
					new_title: naam,
					samplepermalinknonce: nonce.value,
				} ),
			} );
			const html = await antwoord.text();
			if ( antwoord.ok && automatisch && html !== '-1' ) {
				voorbeeld.innerHTML = html;
			}
		} catch ( fout ) {
			// Alleen het voorbeeld ontbreekt dan; opslaan werkt gewoon.
		}
	}

	function plan() {
		clearTimeout( wachttijd );
		wachttijd = setTimeout( toon, 400 );
	}

	datum.addEventListener( 'change', plan );
	titel.addEventListener( 'input', plan );

	// WordPress vraagt zelf ook een permalink op: na automatisch opslaan, of als de redacteur er zelf een kiest.
	$( document ).on( 'ajaxComplete', ( event, xhr, opties ) => {
		const gegevens = new URLSearchParams( typeof opties.data === 'string' ? opties.data : '' );
		if ( gegevens.get( 'action' ) !== 'sample-permalink' ) {
			return;
		}
		if ( gegevens.get( 'new_slug' ) ) {
			automatisch = false;
		} else {
			plan();
		}
	} );
} )( window.jQuery, window.bgdsPermalink );
