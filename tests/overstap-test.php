<?php
/** Onderbroken, dubbele en mislukte omzetting vanaf 1.x. De volledige overstap staat in overstap.sh. Draait in WordPress Playground, zie tests/test.sh. */
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once __DIR__ . '/hulp.php';

use Kerkagenda\{Activiteiten, Algemeentab, Codes, Dienstentab, Diensten, Ical, Overstap, Reservekopie};

$dag = ( new DateTimeImmutable( '+3 days' ) )->format( 'Y-m-d' );
$d   = bewaar( Diensten::TYPE, array( 'datum' => $dag, 'begintijd' => '10:00', 'spreker' => 'ds. Test', 'locatie' => locatie( 'Zaal', 'Markt 1' ), 'livestream' => '1' ), 'Ochtenddienst' );
$a   = bewaar( Activiteiten::TYPE, array( 'herhaling' => 'week', 'datum' => $dag, 'begintijd' => '19:30' ), 'Bidstond' );
update_option( Dienstentab::LIVESTREAM, 'https://www.voorbeeld.nl/live' );
update_option( Algemeentab::NAAM, 'Voorbeeldkerk' );
update_option( Dienstentab::DUUR, 80 );
$beeld = static function (): array {
	global $wpdb;
	return array(
		$wpdb->get_results( "SELECT ID, post_type FROM $wpdb->posts ORDER BY ID", ARRAY_A ),
		$wpdb->get_results( "SELECT meta_id, meta_key, meta_value FROM $wpdb->postmeta ORDER BY meta_id", ARRAY_A ),
		$wpdb->get_results( "SELECT meta_id, meta_key, meta_value FROM $wpdb->termmeta ORDER BY meta_id", ARRAY_A ),
		$wpdb->get_results( "SELECT term_taxonomy_id, taxonomy FROM $wpdb->term_taxonomy ORDER BY term_taxonomy_id", ARRAY_A ),
		array( (string) get_option( 'kagenda_dienst_duur' ), get_option( 'kagenda_naam' ), get_option( 'kagenda_livestream_url' ) ),
		Ical::kalender( 'alles' ),
	);
};
/** Geeft een deel weer de oude namen, alsof de omzetting halverwege is gestopt. */
$terug = static function ( string ...$delen ): void {
	global $wpdb;
	foreach ( array( 'posts' => 'post_type', 'postmeta' => 'meta_key', 'termmeta' => 'meta_key', 'term_taxonomy' => 'taxonomy', 'options' => 'option_name' ) as $tabel => $kolom ) {
		if ( in_array( $tabel, $delen, true ) ) {
			$wpdb->query( "UPDATE {$wpdb->$tabel} SET $kolom = REPLACE( $kolom, 'kagenda_', 'bgds_' ) WHERE $kolom LIKE 'kagenda\\_%' OR $kolom LIKE '\\_kagenda\\_%'" );
		}
	}
	wp_cache_flush();
	delete_option( 'kagenda_versie' );
	update_option( 'bgds_versie', '1.39.0' );
};
$voor = $beeld();
klopt( 'zonder oude gegevens verandert er niets', $voor, ( static function () use ( $beeld ): array {
	delete_option( 'kagenda_versie' );
	Overstap::zet_over();
	return $beeld();
} )() );
foreach ( array( array( 'posts', 'postmeta', 'termmeta', 'term_taxonomy', 'options' ), array( 'postmeta', 'termmeta', 'term_taxonomy', 'options' ), array( 'termmeta', 'options' ), array( 'options' ) ) as $delen ) {
	$terug( ...$delen );
	klopt( 'vooraf echt anders', false, $beeld() === $voor );
	Overstap::zet_over();
	klopt( 'verder na onderbreking bij ' . $delen[0], $voor, $beeld() );
	klopt( 'oude versie telt mee voor eerdere omzettingen', '1.39.0', get_option( 'kagenda_versie' ) );
	Overstap::zet_over();
	klopt( 'nog een keer verandert niets', $voor, $beeld() );
}

// Oude en nieuwe instelling allebei: de nieuwe gaat voor.
update_option( 'bgds_dienst_duur', 45 );
Overstap::zet_over();
klopt( 'nieuwe instelling gaat voor, oude weg', array( '80', false ), array( (string) get_option( 'kagenda_dienst_duur' ), get_option( 'bgds_dienst_duur' ) ) );

// Een fout in de database: niet als klaar noteren.
klopt( 'gelukt', true, Overstap::gelukt() );
$stuk = static fn( string $vraag ): string => str_contains( $vraag, 'UPDATE' ) && str_contains( $vraag, 'bgds_locatie' ) ? 'UPDATE bestaat_niet SET x = 1' : $vraag;
$terug( 'term_taxonomy' );
add_filter( 'query', $stuk );
$wpdb->suppress_errors();
Overstap::zet_over();
remove_filter( 'query', $stuk );
$wpdb->suppress_errors( false );
klopt( 'fout gemerkt', false, Overstap::gelukt() );
Overstap::zet_over();
klopt( 'volgende poging maakt het af', $voor, $beeld() );
update_option( 'kagenda_versie', Kerkagenda\VERSIE );

// Codes, blokken en adressen.
$schoon = static fn( string $html ): string => (string) preg_replace( '/((?:id|popovertarget|aria-labelledby|href)="[^"]*?)-?\d+/', '$1', $html );
foreach ( Codes::namen() as $code ) {
	$oud = str_replace( 'kerkagenda_', 'bgds_', $code );
	klopt( "$oud werkt nog", array( true, true ), array( shortcode_exists( $oud ), $schoon( do_shortcode( "[$oud]" ) ) === $schoon( do_shortcode( "[$code]" ) ) ) );
}
$register = WP_Block_Type_Registry::get_instance();
$nieuw    = array_filter( array_keys( $register->get_all_registered() ), static fn( string $n ): bool => str_starts_with( $n, 'kagenda/' ) );
foreach ( $nieuw as $naam ) {
	$oud = $register->get_registered( str_replace( 'kagenda/', 'bgds/', $naam ) );
	klopt( "oud blok voor $naam", array( true, false, $register->get_registered( $naam )->uses_context ), array( (bool) $oud, $oud->supports['inserter'] ?? true, $oud->uses_context ?? null ) );
}
klopt( 'acht blokken', 8, count( $nieuw ) );
klopt( 'oud adres', array( 'kagenda_ical' => 'agenda' ), Overstap::oude_vraag( array( 'bgds_ical' => 'agenda' ) ) );
klopt( 'oude dienst, opgeschoond', array( 'post_type' => 'kagenda_dienst', 'name' => 'bx' ), Overstap::oude_vraag( array( 'bgds_dienst' => "<b>b'x" ) ) );
klopt( 'onzin genegeerd', array( 'p' => 1 ), Overstap::oude_vraag( array( 'p' => 1, 'bgds_dienst' => array( 'x' ) ) ) );
klopt( 'andere vragen ongemoeid', array( 'pagename' => 'agenda' ), Overstap::oude_vraag( array( 'pagename' => 'agenda' ) ) );
$gemeld = 0;
add_action( 'bgds_paginacache_legen', static function () use ( &$gemeld ): void {
	++$gemeld;
} );
Kerkagenda\Cache::leeg();
klopt( 'oude actie voor andere caches', 1, $gemeld );

// Oude reservekopie met kapotte inhoud.
klopt( 'kapotte reservekopie geeft geen fout', array( 'items' => array( 'x', array( 'type' => array() ), array( 'type' => 'kagenda_dienst' ) ), 'lijstbeelden' => 'x', 'instellingen' => 7 ), Overstap::reservekopie( array( 'items' => array( 'x', array( 'type' => array() ), array( 'type' => 'bgds_dienst' ) ), 'lijstbeelden' => 'x', 'instellingen' => 7 ) ) );
klopt( 'alleen het begin van een naam', array( 'kagenda_a_bgds_b', '_kagenda_x', 'mijn_bgds_x' ), array_map( array( Overstap::class, 'nieuw' ), array( 'bgds_a_bgds_b', '_bgds_x', 'mijn_bgds_x' ) ) );
klaar();
