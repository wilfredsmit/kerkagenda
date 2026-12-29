/* Knop Terug: naar de vorige pagina, zodat de agenda op dezelfde maand en plek terugkomt. */
( function () {
	document.addEventListener( 'click', function ( event ) {
		const knop = event.target.closest( '.kagenda-pagina__terug' );
		if ( ! knop || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ) {
			return;
		}
		// Van een andere website, een zoekmachine of een losse link: de gewone link naar de startpagina.
		if ( ! document.referrer || new URL( document.referrer ).origin !== location.origin ) {
			return;
		}
		event.preventDefault();
		if ( history.length > 1 ) {
			history.back();
		} else {
			// Geopend in een nieuw tabblad.
			location.href = document.referrer;
		}
	} );
}() );
