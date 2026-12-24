<?php
/** Tests voor locaties. Draait in WordPress Playground, zie tests/test.sh. */
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

use DeSchutse\{Activiteiten, Algemeentab, Diensten, Ical, Locaties, Tijd};

require '/tests/hulp.php';
$dag    = Tijd::nu()->modify( '+5 days' )->format( 'Y-m-d' );
$basis  = array( 'datum' => $dag, 'begintijd' => '10:00' );
$pagina = static function ( int $id ): string {
	$GLOBALS['post'] = get_post( $id );
	setup_postdata( $GLOBALS['post'] );
	return do_blocks( Diensten::TYPE === get_post_type( $id ) ? '<!-- wp:bgds/dienst-details /-->' : '<!-- wp:bgds/activiteit-details /-->' );
};
$term_id = static fn( string $naam ): int => (int) ( term_exists( $naam, Locaties::TAXONOMIE )['term_id'] ?? 0 );
update_option( Algemeentab::LOCATIE, "De Schutse\nKerkstraat 1" );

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
klopt( 'waarde in het formulier', true, str_contains( $form, 'name="bgds[locatie]" value="Grote Kerk &amp; toren"' ) );

// Adres opslaan via het scherm Locaties.
$kerk = $term_id( 'Grote Kerk & toren' );
$bewaar_adres = static function ( string $adres, ?string $nonce = null, string $naam = 'Grote Kerk & toren' ) use ( $kerk ): string {
	$_POST = wp_slash( array( 'bgds_adres' => $adres, 'bgds_adres_nonce' => $nonce ?? wp_create_nonce( 'bgds_adres' ) ) );
	wp_update_term( $kerk, Locaties::TAXONOMIE, array( 'name' => $naam ) );
	$_POST = array();
	return (string) get_term_meta( $kerk, Locaties::ADRES, true );
};
klopt( 'adres opgeschoond', "Markt 1 & 2\nHoogeveen", $bewaar_adres( " Markt 1 & 2\n\n <b>Hoogeveen</b> " ) );
klopt( 'zonder geldige nonce geen wijziging', "Markt 1 & 2\nHoogeveen", $bewaar_adres( 'Anders', 'fout' ) );
wp_set_current_user( get_user_by( 'login', 'auteur' )->ID );
klopt( 'auteur mag adres niet wijzigen', "Markt 1 & 2\nHoogeveen", $bewaar_adres( 'Anders' ) );
wp_set_current_user( get_user_by( 'login', 'redacteur' )->ID );

// Op de website.
$zoek = 'query=Grote%20Kerk%20%26%20toren%2C%20Markt%201%20%26%202%2C%20Hoogeveen"';
foreach ( array( 'dienst' => $d, 'activiteit' => $a ) as $naam => $id ) {
	klopt( "$naam: naam, adres en kaart", array( true, true, false ), array( (bool) preg_match( '#Grote Kerk &(amp|\#038); toren<br />\s*Markt 1 &(amp|\#038); 2<br />\s*Hoogeveen#', $h = $pagina( $id ) ), str_contains( $h, $zoek ), str_contains( $h, 'Kerkstraat' ) ) );
}
klopt( 'zaal zonder adres heeft geen kaart', array( true, false ), array( str_contains( $h = $pagina( $z ), '<dd>Grote zaal</dd>' ), str_contains( $h, 'google.com/maps' ) ) );
klopt( 'iCal: naam en adres bij beide', 2, preg_match_all( '/LOCATION:Grote Kerk & toren\\\\, Markt 1 & 2\\\\, Hoogeveen/', str_replace( "\r\n ", '', Ical::kalender( 'alles' ) ) ) );
klopt( 'lijst toont alleen de naam', array( true, false ), array( str_contains( $h = do_shortcode( '[bgds_activiteiten]' ), '>Grote Kerk &amp; toren<' ), str_contains( $h, 'Markt' ) ) );
$bewaar_adres( 'Plein 2', null, 'Oude Kerk' );
klopt( 'andere naam en adres gelden overal', array( "Oude Kerk\nPlein 2", 'Oude Kerk', 'Plein 2' ), array( Diensten::gegevens( $d )['locatie'], Activiteiten::gegevens( $a )['locatie'], Activiteiten::gegevens( $a )['adres'] ) );

// Overzicht en verwijderen.
klopt( 'gebruikt bij', '1 dienst, 1 activiteit', Locaties::kolom( '', 'bgds_gebruikt', $kerk ) );
klopt( 'in gebruik: niet te verwijderen', array( false, true ), array( current_user_can( 'delete_term', $kerk ), current_user_can( 'edit_term', $kerk ) ) );
bewaar( Diensten::TYPE, $basis, 'Dienst', 'redacteur', $d );
bewaar( Activiteiten::TYPE, $basis, 'Kring', 'redacteur', $a );
klopt( 'leeg veld: adres van de kerk', array( '', true, true ), array( Diensten::gegevens( $d )['locatie'], str_contains( $pagina( $d ), 'Kerkstraat 1' ), str_contains( $pagina( $a ), 'Kerkstraat 1' ) ) );
klopt( 'niet meer in gebruik: wel te verwijderen', true, current_user_can( 'delete_term', $kerk ) );
klopt( 'auteur mag niets', array( false, false ), array( user_can( get_user_by( 'login', 'auteur' ), 'delete_term', $kerk ), user_can( get_user_by( 'login', 'auteur' ), 'edit_term', $kerk ) ) );

// Overnemen van losse teksten uit eerdere versies.
$oud = static function ( string $type, string $tekst, string $status = 'publish' ) use ( $basis ): int {
	$id = bewaar( $type, $basis, 'Oud' );
	update_post_meta( $id, '_bgds_locatie', $tekst );
	if ( 'publish' !== $status ) {
		wp_update_post( array( 'ID' => $id, 'post_status' => $status ) );
	}
	return $id;
};
$lang  = str_repeat( 'Lange tekst ', 20 );
$items = array(
	$oud( Diensten::TYPE, "Goede Herderkerk\r\nLomanlaan 1\r\nHoogeveen" ),
	$oud( Diensten::TYPE, "Goede Herderkerk\nLomanlaan 1\nHoogeveen", 'draft' ),
	$oud( Diensten::TYPE, "Goede Herderkerk\nElders 9" ),
	$oud( Diensten::TYPE, 'de Kapel aan het Plein in Hoogeveen.', 'trash' ),
	$oud( Activiteiten::TYPE, 'Zaal 1, boven' ),
	$oud( Activiteiten::TYPE, $lang ),
);
$tekst = static fn(): array => array_map( static fn( int $id ): string => Algemeentab::controleer_locatie( Locaties::volledig( $id ) ), $items );
$voor  = $tekst();
Locaties::neem_over();
$na = $tekst();
klopt( 'overnemen: niets verandert op de website', array( 0, 1, 3, 4, 5 ), array_keys( array_intersect_assoc( $voor, $na ) ) );
klopt( 'zelfde naam, ander adres blijft apart', 'Goede Herderkerk, Elders 9', $na[2] );
klopt( 'naam en adres gesplitst', "Lomanlaan 1\nHoogeveen", get_term_meta( $term_id( 'Goede Herderkerk' ), Locaties::ADRES, true ) );
klopt( 'alleen te lange tekst blijft los staan', array( false, false, false, false, false, true ), array_map( static fn( int $id ): bool => metadata_exists( 'post', $id, '_bgds_locatie' ), $items ) );
$namen = Locaties::namen();
Locaties::neem_over();
klopt( 'nog een keer overnemen verandert niets', array( $namen, $na ), array( Locaties::namen(), $tekst() ) );
klaar();
