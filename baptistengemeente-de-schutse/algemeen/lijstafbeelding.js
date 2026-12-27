/* Afbeelding uit de mediabibliotheek kiezen bij een spreker, medewerking of locatie. */
( function ( $ ) {
	const { __ } = wp.i18n;
	const domein = 'baptistengemeente-de-schutse';
	const vak = document.getElementById( 'bgds-foto' );
	if ( ! vak ) {
		return;
	}
	const beeld = vak.querySelector( 'img' );
	const kies = document.getElementById( 'bgds-foto-kies' );
	const weg = document.getElementById( 'bgds-foto-weg' );
	let venster;

	function zet( id, adres ) {
		vak.querySelector( 'input' ).value = id;
		beeld.hidden = weg.hidden = ! id;
		if ( id ) {
			beeld.src = adres;
		} else {
			beeld.removeAttribute( 'src' );
		}
	}

	kies.addEventListener( 'click', function () {
		if ( ! venster ) {
			venster = wp.media( {
				title: __( 'Afbeelding kiezen', domein ),
				button: { text: __( 'Deze afbeelding gebruiken', domein ) },
				library: { type: 'image' },
				multiple: false,
			} );
			venster.on( 'select', function () {
				const gekozen = venster.state().get( 'selection' ).first().toJSON();
				const klein = gekozen.sizes && gekozen.sizes.medium;
				zet( gekozen.id, klein ? klein.url : gekozen.url );
			} );
		}
		venster.open();
	} );

	weg.addEventListener( 'click', function () {
		zet( '', '' );
		kies.focus();
	} );

	// Na "Nieuwe toevoegen" blijft de pagina staan; de volgende naam begint weer zonder afbeelding.
	$( document ).on( 'ajaxSuccess', function ( event, verzoek, opties ) {
		if ( String( opties.data ).includes( 'action=add-tag' ) && ! String( verzoek.responseText ).includes( 'wp_error' ) ) {
			zet( '', '' );
		}
	} );
}( window.jQuery ) );
