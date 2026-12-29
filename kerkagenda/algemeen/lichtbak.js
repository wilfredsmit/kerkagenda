/* Opent een dienst of activiteit in een venster over de pagina heen. Lukt dat niet, dan opent de gewone detailpagina. */
( function () {
	'use strict';

	const links = '.kagenda-kaart__titel a, .kagenda-lijst__item > a, .kagenda-dienst__titel a';
	const teksten = window.kagendaLichtbak;
	let venster;
	let inhoud;
	let lading;
	let extraStap = false; // Staat er een stap voor het venster in de geschiedenis?
	let gaatTerug = false; // Wordt die stap op dit moment teruggezet?

	if ( ! teksten || ! window.HTMLDialogElement ) {
		return;
	}

	/* De achtergrond van de website zelf, want daar zijn de kleuren van de detailpagina op gekozen. */
	function achtergrond() {
		return [ document.body, document.documentElement ]
			.map( ( deel ) => getComputedStyle( deel ).backgroundColor )
			.find( ( kleur ) => kleur !== 'transparent' && kleur !== 'rgba(0, 0, 0, 0)' ) || '#fff';
	}

	function buiten( event ) {
		const vak = venster.getBoundingClientRect();
		return event.target === venster && ( event.clientX < vak.left || event.clientX > vak.right || event.clientY < vak.top || event.clientY > vak.bottom );
	}

	/* Mag vaker worden aangeroepen; de browser meldt het sluiten soms pas later. */
	function sluit() {
		lading.abort();
		inhoud.replaceChildren(); // Stopt ook een video.
		if ( venster.open ) {
			venster.close();
		}
		if ( extraStap ) {
			extraStap = false;
			gaatTerug = true;
			history.back();
		}
	}

	function maak() {
		venster = document.createElement( 'dialog' );
		venster.innerHTML = '<div class="kagenda-lichtbak__balk"><button type="button" class="kagenda-lichtbak__sluit"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="m6 6 12 12M18 6 6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button></div><div class="kagenda-lichtbak__inhoud"></div>';
		inhoud = venster.lastElementChild;
		const kruisje = venster.querySelector( 'button' );
		kruisje.setAttribute( 'aria-label', teksten.sluiten );
		kruisje.addEventListener( 'click', sluit );

		// Naast het venster klikken sluit; tekst selecteren en buiten het venster loslaten niet.
		let begonBuiten = false;
		venster.addEventListener( 'pointerdown', ( event ) => {
			begonBuiten = buiten( event );
		} );
		venster.addEventListener( 'click', ( event ) => {
			if ( begonBuiten && buiten( event ) ) {
				sluit();
			}
		} );

		// Escape.
		venster.addEventListener( 'close', () => {
			if ( ! venster.open ) {
				sluit();
			}
		} );
		document.body.append( venster );
	}

	function toon( html ) {
		const pagina = new DOMParser().parseFromString( html, 'text/html' ).querySelector( '.kagenda-pagina' );
		if ( ! pagina ) {
			throw new Error( 'Geen detailpagina' );
		}
		pagina.querySelectorAll( '.kagenda-pagina__terug, script' ).forEach( ( deel ) => deel.remove() );
		pagina.classList.remove( 'alignwide', 'alignfull' );
		venster.classList.toggle( 'is-activiteit', pagina.classList.contains( 'is-activiteit' ) );
		inhoud.replaceChildren( pagina );
	}

	function open( link ) {
		if ( ! venster ) {
			maak();
		}
		const adres = link.href;
		const bezig = new AbortController();
		lading = bezig;
		const melding = document.createElement( 'p' );
		melding.setAttribute( 'role', 'status' );
		melding.textContent = teksten.laden;
		inhoud.replaceChildren( melding );
		venster.className = 'kagenda-lichtbak' + ( link.closest( '.is-activiteit' ) ? ' is-activiteit' : '' );
		venster.style.setProperty( '--kagenda-pagina-achtergrond', achtergrond() );
		venster.setAttribute( 'aria-label', link.textContent );
		venster.showModal();
		venster.scrollTop = 0;
		// Zo sluit de terugknop van een telefoon het venster, in plaats van de pagina te verlaten.
		history.pushState( { kagendaLichtbak: true }, '' );
		extraStap = true;

		fetch( adres, { signal: bezig.signal } )
			.then( ( antwoord ) => {
				if ( ! antwoord.ok ) {
					throw new Error( String( antwoord.status ) );
				}
				return antwoord.text();
			} )
			.then( ( html ) => {
				if ( ! bezig.signal.aborted ) {
					toon( html );
				}
			} )
			.catch( () => {
				if ( ! bezig.signal.aborted ) {
					location.replace( adres );
				}
			} );
	}

	document.addEventListener( 'click', ( event ) => {
		const link = event.target.closest( links );
		// Openen in een nieuw tabblad blijft gewoon werken.
		if ( ! link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || link.origin !== location.origin ) {
			return;
		}
		event.preventDefault();
		if ( gaatTerug ) {
			// Heel snel na het sluiten geklikt: eerst de geschiedenis laten bijwerken.
			window.addEventListener( 'popstate', () => open( link ), { once: true } );
		} else {
			open( link );
		}
	} );

	window.addEventListener( 'popstate', () => {
		if ( gaatTerug ) {
			gaatTerug = false;
		} else if ( venster && venster.open ) {
			extraStap = false; // De bezoeker ging zelf terug.
			sluit();
		}
	} );
}() );
