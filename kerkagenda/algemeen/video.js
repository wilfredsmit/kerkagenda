( function () {
	'use strict';

	document.addEventListener( 'click', function ( event ) {
		const knop = event.target.closest( '.kagenda-video__knop' );
		// Openen in een nieuw tabblad blijft gewoon werken.
		if ( ! knop || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ) {
			return;
		}
		event.preventDefault();

		const houder = knop.closest( '.kagenda-video' );
		const adres = new URL( 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent( houder.dataset.video ) );
		adres.searchParams.set( 'autoplay', '1' );
		if ( Number( houder.dataset.start ) > 0 ) {
			adres.searchParams.set( 'start', houder.dataset.start );
		}

		const speler = document.createElement( 'iframe' );
		speler.className = 'kagenda-video__speler';
		speler.src = adres.href;
		speler.title = houder.dataset.titel;
		speler.allow = 'autoplay; encrypted-media; fullscreen; picture-in-picture';
		speler.referrerPolicy = 'strict-origin-when-cross-origin';
		speler.allowFullscreen = true;
		houder.replaceChildren( speler );
		speler.focus();
	} );
} )();
