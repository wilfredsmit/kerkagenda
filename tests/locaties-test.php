<?php
/** Tests voor locaties. Draait in WordPress Playground, zie tests/test.sh. */
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

use Kerkagenda\{Activiteiten, Algemeentab, Diensten, Ical, Lijstafbeelding, Locaties, Tijd};

require '/tests/hulp.php';
$dag    = Tijd::nu()->modify( '+5 days' )->format( 'Y-m-d' );
$basis  = array( 'datum' => $dag, 'begintijd' => '10:00' );
$pagina = static function ( int $id ): string {
	$GLOBALS['post'] = get_post( $id );
	setup_postdata( $GLOBALS['post'] );
	return zonder_icoon( do_blocks( Diensten::TYPE === get_post_type( $id ) ? '<!-- wp:kagenda/dienst-details /-->' : '<!-- wp:kagenda/activiteit-details /-->' ) );
};
$term_id = static fn( string $naam ): int => (int) ( term_exists( $naam, Locaties::TAXONOMIE )['term_id'] ?? 0 );
update_option( Algemeentab::LOCATIE, "De Voorbeeldkerk\nKerkstraat 1" );

// Kiezen, en nieuwe namen komen vanzelf in de lijst.
$d = bewaar( Diensten::TYPE, $basis + array( 'locatie' => 'Grote Kerk & toren' ), 'Dienst' );
$a = bewaar( Activiteiten::TYPE, $basis + array( 'locatie' => 'Grote Kerk & toren' ), 'Kring' );
$z = bewaar( Activiteiten::TYPE, $basis + array( 'locatie' => 'Grote zaal' ), 'Zaalkring' );
klopt( 'zelfde naam is één locatie', array( 'Grote Kerk & toren', 'Grote zaal' ), Locaties::namen() );
bewaar( Diensten::TYPE, $basis + array( 'locatie' => 'Grote Kerk & toren' ), 'Dienst', 'redacteur', $d );
klopt( 'opnieuw opslaan geeft geen dubbele', 2, count( Locaties::namen() ) );
ob_start();
( new Activiteiten() )->formulier( get_post( $a ) );
$form = ob_get_clean();
klopt( 'waarde in het formulier', true, str_contains( $form, 'name="kagenda[locatie]" value="Grote Kerk &amp; toren"' ) );

// Adres opslaan via het scherm Locaties.
$kerk = $term_id( 'Grote Kerk & toren' );
$bewaar_adres = static function ( string $adres, ?string $nonce = null, string $naam = 'Grote Kerk & toren' ) use ( $kerk ): string {
	$_POST = wp_slash( array( 'kagenda_adres' => $adres, 'kagenda_adres_nonce' => $nonce ?? wp_create_nonce( 'kagenda_adres' ) ) );
	wp_update_term( $kerk, Locaties::TAXONOMIE, array( 'name' => $naam ) );
	$_POST = array();
	return (string) get_term_meta( $kerk, Locaties::ADRES, true );
};
klopt( 'adres opgeschoond', "Markt 1 & 2\nVoorbeeldstad", $bewaar_adres( " Markt 1 & 2\n\n <b>Voorbeeldstad</b> " ) );
klopt( 'zonder geldige nonce geen wijziging', "Markt 1 & 2\nVoorbeeldstad", $bewaar_adres( 'Anders', 'fout' ) );
wp_set_current_user( get_user_by( 'login', 'auteur' )->ID );
klopt( 'auteur mag adres niet wijzigen', "Markt 1 & 2\nVoorbeeldstad", $bewaar_adres( 'Anders' ) );
wp_set_current_user( get_user_by( 'login', 'redacteur' )->ID );

// Op de website.
$zoek = 'query=Grote%20Kerk%20%26%20toren%2C%20Markt%201%20%26%202%2C%20Voorbeeldstad"';
foreach ( array( 'dienst' => $d, 'activiteit' => $a ) as $naam => $id ) {
	klopt( "$naam: naam, adres en kaart", array( true, true, false ), array( (bool) preg_match( '#Grote Kerk &(amp|\#038); toren<br />\s*Markt 1 &(amp|\#038); 2<br />\s*Voorbeeldstad#', $h = $pagina( $id ) ), str_contains( $h, $zoek ), str_contains( $h, 'Kerkstraat' ) ) );
}
klopt( 'zaal zonder adres heeft geen kaart', array( true, false ), array( str_contains( $h = $pagina( $z ), '<dd>Grote zaal</dd>' ), str_contains( $h, 'google.com/maps' ) ) );
klopt( 'iCal: naam en adres bij beide', 2, preg_match_all( '/LOCATION:Grote Kerk & toren\\\\, Markt 1 & 2\\\\, Voorbeeldstad/', str_replace( "\r\n ", '', Ical::kalender( 'alles' ) ) ) );
klopt( 'lijst toont alleen de naam', array( true, false ), array( str_contains( $h = zonder_icoon( do_shortcode( '[kerkagenda_activiteiten]' ) ), '>Grote Kerk &amp; toren<' ), str_contains( $h, 'Markt' ) ) );
$bewaar_adres( 'Plein 2', null, 'Oude Kerk' );
klopt( 'andere naam en adres gelden overal', array( "Oude Kerk\nPlein 2", 'Oude Kerk', 'Plein 2' ), array( Diensten::gegevens( $d )['locatie'], Activiteiten::gegevens( $a )['locatie'], Activiteiten::gegevens( $a )['adres'] ) );

// Overzicht en verwijderen.
klopt( 'gebruikt bij', '1 dienst, 1 activiteit', Locaties::kolom( '', 'kagenda_gebruikt', $kerk ) );
klopt( 'in gebruik: niet te verwijderen', array( false, true ), array( current_user_can( 'delete_term', $kerk ), current_user_can( 'edit_term', $kerk ) ) );
bewaar( Diensten::TYPE, $basis, 'Dienst', 'redacteur', $d );
bewaar( Activiteiten::TYPE, $basis, 'Kring', 'redacteur', $a );
klopt( 'leeg veld: adres van de kerk', array( '', true, true ), array( Diensten::gegevens( $d )['locatie'], str_contains( $pagina( $d ), 'Kerkstraat 1' ), str_contains( $pagina( $a ), 'Kerkstraat 1' ) ) );
klopt( 'niet meer in gebruik: wel te verwijderen', true, current_user_can( 'delete_term', $kerk ) );
klopt( 'auteur mag niets', array( false, false ), array( user_can( get_user_by( 'login', 'auteur' ), 'delete_term', $kerk ), user_can( get_user_by( 'login', 'auteur' ), 'edit_term', $kerk ) ) );

// Afbeelding bij een spreker, medewerking of locatie.
$png  = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' );
$foto = static function ( string $naam ) use ( $png ): int {
	return wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => $naam, 'post_status' => 'inherit' ), wp_upload_bits( $naam . '.png', null, $png )['file'] );
};
$fotos  = array( 'kagenda_spreker' => $foto( 'foto-spreker' ), 'kagenda_medewerking' => $foto( 'foto-koor' ), 'kagenda_locatie' => $foto( 'foto-zaal' ) );
$tekst  = wp_insert_attachment( array( 'post_mime_type' => 'text/plain', 'post_title' => 'Tekst', 'post_status' => 'inherit' ), 'tekst.txt' );
$velden = $basis + array( 'spreker' => 'ds. Foto', 'medewerking' => 'Koor', 'locatie' => 'Fotozaal' );
$fd     = bewaar( Diensten::TYPE, $velden, 'Met foto' );
$fa     = bewaar( Activiteiten::TYPE, $velden, 'Met foto' );
$term   = static fn( string $lijst ): int => get_the_terms( $GLOBALS['fd'], $lijst )[0]->term_id;
$zet    = static function ( string $lijst, mixed $nummer, ?string $nonce = null ) use ( $term ): int {
	$_POST = array( Lijstafbeelding::META => $nummer, 'kagenda_afbeelding_nonce' => $nonce ?? wp_create_nonce( Lijstafbeelding::META ) );
	wp_update_term( $term( $lijst ), $lijst, array() );
	$_POST = array();
	return Lijstafbeelding::nummer( $term( $lijst ) );
};
klopt( 'zonder afbeelding geen lege plek', false, str_contains( $pagina( $fd ) . $pagina( $fa ), 'kagenda-pagina__foto' ) );
$geleegd = 0;
add_action( 'kagenda_paginacache_legen', static function () use ( &$geleegd ) { ++$geleegd; } );
foreach ( $fotos as $lijst => $nummer ) {
	klopt( "$lijst: afbeelding bewaard", $nummer, $zet( $lijst, (string) $nummer ) );
}
klopt( 'paginacache geleegd na elke wijziging', 3, $geleegd );
foreach ( array( (string) $tekst, '999999', '1 x', array( '1' ) ) as $onjuist ) {
	klopt( 'geen afbeelding: niets veranderd', $fotos['kagenda_spreker'], $zet( 'kagenda_spreker', $onjuist ) );
}
klopt( 'afbeelding: zonder geldige nonce geen wijziging', $fotos['kagenda_spreker'], $zet( 'kagenda_spreker', '', 'fout' ) );
wp_set_current_user( get_user_by( 'login', 'auteur' )->ID );
klopt( 'afbeelding: auteur mag niets wijzigen', $fotos['kagenda_spreker'], $zet( 'kagenda_spreker', '' ) );
wp_set_current_user( get_user_by( 'login', 'redacteur' )->ID );
klopt( 'dienst: drie afbeeldingen, elk bij het eigen kopje', 1, preg_match( '#<dt>Spreker</dt><dd>ds\. Foto<span class="kagenda-pagina__foto"><img[^>]+foto-spreker\.png.*<dt>Medewerking</dt><dd>Koor<span[^>]+><img[^>]+foto-koor\.png.*<dt>Locatie</dt><dd>Fotozaal<span[^>]+><img[^>]+foto-zaal\.png#s', $pagina( $fd ) ) );
klopt( 'activiteit zonder adres', 1, preg_match( '#<dt>Locatie</dt><dd>Fotozaal<span[^>]+><img[^>]+foto-zaal\.png#', $pagina( $fa ) ) );
update_term_meta( $term( 'kagenda_locatie' ), Locaties::ADRES, 'Plein 3' );
klopt( 'met adres: afbeelding boven de knoppen', array( 1, 1 ), array_map( static fn( int $id ): int => preg_match( '#Plein 3<span class="kagenda-pagina__foto"><img[^>]+foto-zaal\.png[^>]*></span><span class="kagenda-pagina__knoppen">#', $pagina( $id ) ), array( $fd, $fa ) ) );
wp_update_post( array( 'ID' => $fd, 'post_password' => 'geheim' ) );
klopt( 'met wachtwoord geen afbeelding', false, str_contains( $pagina( $fd ), 'kagenda-pagina__foto' ) );
wp_update_post( array( 'ID' => $fd, 'post_password' => '' ) );
ob_start();
Lijstafbeelding::veld_bewerken( get_term( $term( 'kagenda_spreker' ) ) );
klopt( 'veld toont de keuze', true, str_contains( ob_get_clean(), 'name="kagenda_afbeelding" value="' . $fotos['kagenda_spreker'] . '"><img' ) );
klopt( 'kolom in de lijst', array( true, '&mdash;' ), array( str_contains( Lijstafbeelding::kolom( '', Lijstafbeelding::META, $term( 'kagenda_spreker' ) ), 'foto-spreker' ), Lijstafbeelding::kolom( '', Lijstafbeelding::META, $kerk ) ) );
wp_delete_attachment( $fotos['kagenda_medewerking'], true );
klopt( 'verwijderd uit de mediabibliotheek: alleen de naam', true, str_contains( $pagina( $fd ), '<dd>Koor</dd>' ) );
klopt( 'afbeelding weghalen', 0, $zet( 'kagenda_spreker', '' ) );
wp_delete_post( $fd, true );
wp_delete_post( $fa, true );

// Overnemen van losse teksten uit eerdere versies.
$oud = static function ( string $type, string $tekst, string $status = 'publish' ) use ( $basis ): int {
	$id = bewaar( $type, $basis, 'Oud' );
	update_post_meta( $id, '_kagenda_locatie', $tekst );
	if ( 'publish' !== $status ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => $status ) );
	}
	return $id;
};
$lang  = str_repeat( 'Lange tekst ', 20 );
$items = array(
	$oud( Diensten::TYPE, "Goede Herderkerk\r\nLomanlaan 1\r\nVoorbeeldstad" ),
	$oud( Diensten::TYPE, "Goede Herderkerk\nLomanlaan 1\nVoorbeeldstad", 'draft' ),
	$oud( Diensten::TYPE, "Goede Herderkerk\nElders 9" ),
	$oud( Diensten::TYPE, 'de Kapel aan het Plein in Voorbeeldstad.', 'trash' ),
	$oud( Activiteiten::TYPE, 'Zaal 1, boven' ),
	$oud( Activiteiten::TYPE, $lang ),
);
$tekst = static fn(): array => array_map( static fn( int $id ): string => Algemeentab::controleer_locatie( Locaties::volledig( $id ) ), $items );
$voor  = $tekst();
Locaties::neem_over();
$na = $tekst();
klopt( 'overnemen: niets verandert op de website', array( 0, 1, 3, 4, 5 ), array_keys( array_intersect_assoc( $voor, $na ) ) );
klopt( 'zelfde naam, ander adres blijft apart', 'Goede Herderkerk, Elders 9', $na[2] );
klopt( 'naam en adres gesplitst', "Lomanlaan 1\nVoorbeeldstad", get_term_meta( $term_id( 'Goede Herderkerk' ), Locaties::ADRES, true ) );
klopt( 'alleen te lange tekst blijft los staan', array( false, false, false, false, false, true ), array_map( static fn( int $id ): bool => metadata_exists( 'post', $id, '_kagenda_locatie' ), $items ) );
$namen = Locaties::namen();
Locaties::neem_over();
klopt( 'nog een keer overnemen verandert niets', array( $namen, $na ), array( Locaties::namen(), $tekst() ) );
klaar();
