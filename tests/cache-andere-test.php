<?php
/** Tests voor het legen van de cache zonder WP-Optimize, en met andere cacheplug-ins. Draait in WordPress Playground, zie tests/test.sh. */
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

use Kerkagenda\{Activiteiten, Algemeentab, Cache, Diensten, Vakanties};

require '/tests/hulp.php';
Cache::na_wijziging();

// Zonder cacheplug-in: niets te legen, en alles blijft werken.
klopt( 'geen cacheplug-in aanwezig', array( false, false, false ), array( function_exists( 'WP_Optimize' ), function_exists( 'wp_cache_clear_cache' ), class_exists( 'VarnishPurger' ) ) );
$fouten = array();
set_error_handler( static function ( int $soort, string $tekst ) use ( &$fouten ): bool {
	$fouten[] = $tekst;
	return true;
} );
Cache::leeg();
klopt( 'legen zonder cacheplug-in geeft geen fout', array(), $fouten );
klopt( 'taak wordt ook dan gepland', true, false !== wp_next_scheduled( Cache::TAAK ) );

// Nagemaakte cacheplug-ins, met de namen uit hun echte broncode.
$geleegd = array();
if ( ! function_exists( 'wp_cache_clear_cache' ) ) { // Binnen een voorwaarde: anders bestaan ze al aan het begin van dit bestand.
	function wp_cache_clear_cache( $blog_id = 0 ): void {
		$GLOBALS['geleegd'][] = 'WP Super Cache ' . $blog_id;
	}
	function w3tc_flush_posts( $extras = null ): void {
		throw new Error( 'kapotte plug-in' );
	}
	function rocket_clean_domain( $lang = '' ): void {
		$GLOBALS['geleegd'][] = 'WP Rocket';
	}
	function sg_cachepress_purge_cache( $url = false ): void {
		$GLOBALS['geleegd'][] = 'SiteGround';
	}
}
eval( 'class VarnishPurger { public static function purge_url( $url ) { $GLOBALS["geleegd"][] = "Varnish " . $url; } }' );
$acties = array( 'litespeed_purge_all', 'wpfc_clear_all_cache', 'cache_enabler_clear_site_cache', 'breeze_clear_all_cache', 'wphb_clear_page_cache', 'rt_nginx_helper_purge_all', 'kagenda_paginacache_legen' );
foreach ( $acties as $actie ) {
	add_action( $actie, static function ( $eerste = '' ) use ( $actie ): void {
		$GLOBALS['geleegd'][] = $actie . ( $eerste ? ' met iets' : '' );
	} );
}
$alles = array_merge( array( 'WP Super Cache 0', 'WP Rocket', 'SiteGround', 'Varnish ' . home_url( '/?vhp-regex' ) ), $acties );
Cache::leeg();
klopt( 'elke bekende cache één keer, ook na een fout in een andere plug-in', $alles, $geleegd );
klopt( 'de fout is wel gemeld', array( true ), array_map( static fn( string $f ): bool => str_contains( $f, 'kapotte plug-in' ), $fouten ) );
restore_error_handler();
set_error_handler( static fn(): bool => true, E_USER_NOTICE );

/** Voert iets uit en telt hoe vaak de cache daarna wordt geleegd. */
$keer = static function ( callable $doe ): int {
	Cache::na_wijziging();
	$GLOBALS['geleegd'] = array();
	$doe();
	Cache::na_wijziging();
	Cache::na_wijziging();
	return count( array_keys( $GLOBALS['geleegd'], 'kagenda_paginacache_legen', true ) );
};
$velden = array( 'datum' => '2028-01-09', 'begintijd' => '10:00' );
$id     = 0;
klopt( 'nieuwe dienst', 1, $keer( static function () use ( &$id, $velden ): void { $id = bewaar( Diensten::TYPE, $velden, 'Ochtend' ); } ) );
klopt( 'dienst wijzigen', 1, $keer( static fn() => bewaar( Diensten::TYPE, $velden, 'Avond', 'redacteur', $id ) ) );
klopt( 'dienst naar concept', 1, $keer( static fn() => wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) ) ) );
klopt( 'concept wijzigen leegt niets', 0, $keer( static fn() => wp_update_post( array( 'ID' => $id, 'post_title' => 'Middag' ) ) ) );
klopt( 'dienst weer publiceren', 1, $keer( static fn() => wp_publish_post( $id ) ) );
klopt( 'dienst naar prullenbak', 1, $keer( static fn() => wp_trash_post( $id ) ) );
klopt( 'uit de prullenbak wissen leegt niets', 0, $keer( static fn() => wp_delete_post( $id, true ) ) );
klopt( 'activiteit', 1, $keer( static fn() => bewaar( Activiteiten::TYPE, array( 'herhaling' => '' ) + $velden, 'Kring' ) ) );
$id = 0;
klopt( 'vakantie', 1, $keer( static function () use ( &$id ): void { $id = bewaar( Vakanties::TYPE, array( 'begindatum' => '2028-01-01', 'einddatum' => '2028-01-10' ), 'Vakantie' ); } ) );
klopt( 'vakantie direct wissen', 1, $keer( static fn() => wp_delete_post( $id, true ) ) );
klopt( 'gewone pagina laten we aan de cacheplug-in', 0, $keer( static fn() => wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Pagina' ) ) ) );
klopt( 'instelling', 1, $keer( static fn() => update_option( Algemeentab::LOCATIE, 'Kerkstraat 9' ) ) );

// Bij een doorverwijzing gebeurt het al vóór het antwoord, en het adres blijft gelijk.
$geleegd = array();
update_option( Algemeentab::LOCATIE, 'Kerkstraat 10' );
klopt( 'doorverwijzing ongewijzigd', 'https://voorbeeld.test/?a=1', apply_filters( 'wp_redirect', 'https://voorbeeld.test/?a=1', 302 ) );
klopt( 'en dan al geleegd', true, in_array( 'litespeed_purge_all', $geleegd, true ) );
klaar();
