<?php
/** Tests voor het webadres van activiteiten: naam met datum. Draait in WordPress Playground, zie tests/test.sh. */
define( 'WP_ADMIN', true );
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once __DIR__ . '/hulp.php';

$type = 'kagenda_activiteit';
$leeg = array( 'herhaling' => '', 'begintijd' => '10:00', 'eindtijd' => '', 'einddatum' => '', 'omschrijving' => '', 'locatie' => '', 'vakantiestop' => '' );
$zet  = static fn( string $datum, string $titel, int $id = 0, array $extra = array() ): int => bewaar( $type, array( 'datum' => $datum ) + $extra + $leeg, $titel, 'redacteur', $id );
$pad  = static fn( int $id ): string => get_post( $id )->post_name;
/** Laadt het formulier het script dat het adres laat meelopen? */
$script = static function ( int $id ) use ( $type ): array {
	wp_dequeue_script( 'kagenda-permalink' );
	wp_deregister_script( 'kagenda-permalink' );
	set_current_screen( $type );
	$GLOBALS['post'] = get_post( $id );
	( new Kerkagenda\Activiteiten() )->permalinkscript();
	return array( wp_script_is( 'kagenda-permalink' ), str_contains( (string) wp_scripts()->get_data( 'kagenda-permalink', 'data' ), '"gepubliceerd":"1"' ) );
};
/** Kopie als concept, zoals kopieerplug-ins die maken: met alle velden. */
$kopie = static function ( int $id, string $titel, string $adres ): int {
	$nieuw = wp_insert_post( array( 'post_type' => get_post_type( $id ), 'post_status' => 'draft', 'post_title' => $titel, 'post_name' => $adres ) );
	foreach ( get_post_meta( $id ) as $sleutel => $waarden ) {
		update_post_meta( $nieuw, $sleutel, wp_slash( maybe_unserialize( $waarden[0] ) ) );
	}
	return $nieuw;
};

$a = $zet( '2027-02-03', 'Koffieochtend' );
klopt( 'nieuw: naam en datum', 'koffieochtend-03-02-2027', $pad( $a ) );
klopt( 'zelfde naam en datum krijgt een nummer', 'koffieochtend-03-02-2027-2', $pad( $b = $zet( '2027-02-03', 'Koffieochtend' ) ) );
klopt( 'wekelijks: eerste datum', 'bidstond-04-02-2027', $pad( $zet( '2027-02-04', 'Bidstond', 0, array( 'herhaling' => 'week' ) ) ) );
klopt( 'script bij gepubliceerd', array( true, true ), $script( $a ) );

$zet( '2027-02-10', 'Koffieochtend', $a );
klopt( 'andere datum: adres mee', 'koffieochtend-10-02-2027', $pad( $a ) );
klopt( 'oud adres bewaard voor doorsturen', array( 'koffieochtend-03-02-2027' ), get_post_meta( $a, '_wp_old_slug' ) );
$zet( '2027-02-10', 'Koffie en thee', $a );
klopt( 'alleen andere naam: adres blijft', 'koffieochtend-10-02-2027', $pad( $a ) );
$zet( '2027-02-17', 'Koffieochtend', $b );
klopt( 'adres met nummer loopt ook mee', 'koffieochtend-17-02-2027', $pad( $b ) );

// Van vóór deze versie: adres zonder datum.
$oud = $zet( '2027-03-01', 'Kookclub' );
wp_update_post( array( 'ID' => $oud, 'post_name' => 'kookclub' ) );
$zet( '2027-03-01', 'Kookclub', $oud );
klopt( 'bestaand adres blijft bij zelfde datum', 'kookclub', $pad( $oud ) );
$zet( '2027-03-08', 'Kookclub', $oud );
klopt( 'bestaand adres krijgt datum bij wijziging', 'kookclub-08-03-2027', $pad( $oud ) );

// Zelfgekozen.
wp_update_post( array( 'ID' => $oud, 'post_name' => 'samen-koken' ) );
$zet( '2027-03-15', 'Kookclub', $oud );
klopt( 'zelfgekozen adres blijft', 'samen-koken', $pad( $oud ) );
klopt( 'geen script bij zelfgekozen adres', false, $script( $oud )[0] );

// Kopieën: adres leeg, gelijk of met nummer; ook als de naam is aangepast.
foreach ( array( '', $pad( $b ), $pad( $b ) . '-2' ) as $adres ) {
	$k = $kopie( $b, 'Koffieochtend (kopie)', $adres );
	klopt( "kopie met adres '$adres' loopt mee", array( true, false ), $script( $k ) );
	$dag = '' === $adres ? '2027-04-07' : ( str_ends_with( $adres, '-2' ) ? '2027-04-21' : '2027-04-14' );
	$zet( $dag, 'Koffieochtend', $k );
	klopt( 'kopie krijgt eigen datum', 'koffieochtend-' . implode( '-', array_reverse( explode( '-', $dag ) ) ), $pad( $k ) );
}
klopt( 'origineel blijft gelijk', 'koffieochtend-17-02-2027', $pad( $b ) );
$k = $kopie( $oud, 'Kookclub', 'samen-koken-2' );
$zet( '2027-05-05', 'Kookclub', $k );
klopt( 'kopie van item met zelfgekozen adres', 'kookclub-05-05-2027', $pad( $k ) );

$kopie( $oud, 'Kookclub', 'samen-koken' );
$zet( '2027-05-12', 'Kookclub', $oud );
klopt( 'origineel houdt zelfgekozen adres, ook met een kopie', 'samen-koken', $pad( $oud ) );

// Eerst het origineel verplaatsen, daarna pas de kopie; ook een kopie van vóór deze versie, die het adres nog deelt.
$bron = $zet( '2027-06-02', 'Wandelen' );
$nieuw = $kopie( $bron, 'Wandelen kopie', 'wandelen-02-06-2027' );
klopt( 'kopie neemt adres niet over', '', $pad( $nieuw ) );
$deelt = $kopie( $bron, 'Wandelen kopie', '' );
$wpdb->update( $wpdb->posts, array( 'post_name' => 'wandelen-02-06-2027' ), array( 'ID' => $deelt ) );
clean_post_cache( $deelt );
$zet( '2027-06-09', 'Wandelen', $bron );
klopt( 'origineel verplaatst', 'wandelen-09-06-2027', $pad( $bron ) );
klopt( 'kopieën lopen daarna nog mee', array( array( true, false ), array( true, false ) ), array( $script( $nieuw ), $script( $deelt ) ) );
$zet( '2027-06-16', 'Wandelen', $deelt );
klopt( 'gedeeld adres krijgt eigen datum', 'wandelen-16-06-2027', $pad( $deelt ) );
wp_publish_post( $nieuw );
wp_update_post( array( 'ID' => $nieuw, 'post_status' => 'publish' ) );
klopt( 'kopie zonder formulier gepubliceerd', true, str_starts_with( $pad( $nieuw ), 'wandelen-kopie' ) );

$v = bewaar( 'kagenda_vakantie', array( 'begindatum' => '2027-05-01', 'einddatum' => '2027-05-09' ), 'Meivakantie' );
klopt( 'vakantie ongemoeid', 'meivakantie', $pad( $v ) );
klaar();
