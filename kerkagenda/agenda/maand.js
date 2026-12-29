/* Na het kiezen van een andere maand staat de agenda weer op dezelfde hoogte in beeld. */
( function () {
	const sleutel = 'kagenda-maand';

	document.addEventListener( 'click', function ( event ) {
		const knop = event.target.closest( 'a.kagenda-maand__knop' );
		if ( ! knop || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey ) {
			return;
		}
		const agenda = knop.closest( '.kagenda-maand' );
		try {
			sessionStorage.setItem( sleutel, JSON.stringify( { id: agenda.id, hoogte: agenda.getBoundingClientRect().top } ) );
		} catch ( fout ) {
			// Zonder opslag begint de nieuwe maand gewoon bovenaan de pagina.
		}
	} );

	try {
		const vorige = JSON.parse( sessionStorage.getItem( sleutel ) );
		sessionStorage.removeItem( sleutel );
		const agenda = vorige && document.getElementById( vorige.id );
		if ( agenda ) {
			window.scrollBy( { top: agenda.getBoundingClientRect().top - vorige.hoogte, behavior: 'instant' } );
		}
	} catch ( fout ) {
		// Zie hierboven.
	}
}() );
