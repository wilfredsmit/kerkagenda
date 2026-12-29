/* Afbeelding uit de mediabibliotheek kiezen op het controlescherm van Rooster importeren. */
( function () {
	const { __ } = wp.i18n;
	const domein = 'kerkagenda';
	const tabel = document.querySelector( '.kagenda-import' );
	let venster;
	let cellen = [];

	function zet( cel, id, adres ) {
		const beeld = cel.querySelector( 'img' );
		cel.querySelector( 'input' ).value = id;
		beeld.hidden = ! id;
		if ( id ) {
			beeld.src = adres;
		} else {
			beeld.removeAttribute( 'src' );
		}
		cel.querySelector( '.kagenda-import__weg' ).hidden = ! id;
	}

	function kies( doel ) {
		cellen = doel;
		if ( ! venster ) {
			venster = wp.media( {
				title: __( 'Afbeelding kiezen', domein ),
				button: { text: __( 'Deze afbeelding gebruiken', domein ) },
				library: { type: 'image' },
				multiple: false,
			} );
			venster.on( 'select', function () {
				const gekozen = venster.state().get( 'selection' ).first().toJSON();
				const klein = gekozen.sizes && gekozen.sizes.thumbnail;
				cellen.forEach( ( cel ) => zet( cel, gekozen.id, klein ? klein.url : gekozen.url ) );
			} );
		}
		venster.open();
	}

	tabel.addEventListener( 'click', function ( event ) {
		const cel = event.target.closest( '.kagenda-import__beeld' );
		if ( cel && event.target.closest( '.kagenda-import__kies' ) ) {
			kies( [ cel ] );
		} else if ( cel && event.target.closest( '.kagenda-import__weg' ) ) {
			zet( cel, '', '' );
			cel.querySelector( '.kagenda-import__kies' ).focus();
		}
	} );

	document.getElementById( 'kagenda-import-allemaal' ).addEventListener( 'click', function () {
		const aangevinkt = [ ...tabel.querySelectorAll( 'tbody tr' ) ].filter( ( rij ) => rij.querySelector( '.check-column input' ).checked );
		if ( aangevinkt.length ) {
			kies( aangevinkt.map( ( rij ) => rij.querySelector( '.kagenda-import__beeld' ) ) );
		} else {
			window.alert( __( 'Vink eerst minstens één dienst aan.', domein ) );
		}
	} );
}() );
