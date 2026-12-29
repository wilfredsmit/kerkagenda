<?php
/** Tests voor de tabbladen Komend en Verlopen in het beheer. Draait in WordPress Playground, zie tests/test.sh. */
define( 'WP_ADMIN', true );
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once __DIR__ . '/hulp.php';

use Kerkagenda\Tijd;

foreach ( get_posts( array( 'post_type' => array( 'kagenda_dienst', 'kagenda_activiteit', 'kagenda_vakantie' ), 'post_status' => 'any', 'numberposts' => -1 ) ) as $p ) {
	wp_delete_post( $p->ID, true );
}

/** Opent de beheerlijst met deze gegevens in het adres; geeft de titels en de HTML erboven. */
function lijst( string $type, array $adres = array() ): array {
	$_GET     = array( 'post_type' => $type ) + $adres;
	$_REQUEST = $_GET;
	set_current_screen( 'edit-' . $type );
	$GLOBALS['typenow'] = $type;
	$tabel = _get_list_table( 'WP_Posts_List_Table', array( 'screen' => get_current_screen() ) );
	$tabel->prepare_items();
	ob_start();
	$tabel->views();
	$boven = ob_get_clean();
	ob_start();
	$tabel->display();
	$html = ob_get_clean();
	$_GET = $_REQUEST = array();
	return array( wp_list_pluck( $GLOBALS['wp_query']->posts, 'post_title' ), $boven, $html );
}
$tabs   = static fn( string $html ): array => preg_match_all( '/<a class="nav-tab[^>]*>([^<]*)</', $html, $t ) ? $t[1] : array();
$actief = static fn( string $html ): string => preg_match( '/<a class="nav-tab nav-tab-active"[^>]*aria-current="page"[^>]*>([^<(]*) \(/', $html, $t ) ? $t[1] : '';
$op     = static fn( string $wanneer ): \DateTimeImmutable => Tijd::nu()->modify( $wanneer );
$dag    = static fn( string $wanneer ): string => $op( $wanneer )->format( 'Y-m-d' );

// Diensten.
$d = 'kagenda_dienst';
bewaar( $d, array( 'datum' => $dag( '-14 days' ), 'begintijd' => '10:00', 'spreker' => 'ds. A' ), 'Lang geleden' );
bewaar( $d, array( 'datum' => $dag( '-7 days' ), 'begintijd' => '10:00' ), 'Vorige week' );
bewaar( $d, array( 'datum' => $dag( '+14 days' ), 'begintijd' => '10:00' ), 'Later' );
bewaar( $d, array( 'datum' => $dag( '+7 days' ), 'begintijd' => '10:00', 'spreker' => 'ds. A' ), 'Volgende week' );
$bezig = bewaar( $d, array( 'datum' => $dag( '+1 day' ), 'begintijd' => '10:00' ), 'Nu bezig' );
update_post_meta( $bezig, '_kagenda_start', $op( '-30 minutes' )->format( Tijd::OPSLAG ) );
update_post_meta( $bezig, '_kagenda_einde', $op( '+30 minutes' )->format( Tijd::OPSLAG ) );
wp_insert_post( array( 'post_type' => $d, 'post_status' => 'draft', 'post_title' => 'Zonder datum' ) );
$weg = bewaar( $d, array( 'datum' => $dag( '-3 days' ), 'begintijd' => '10:00' ), 'Weggegooid' );
wp_trash_post( $weg );

list( $titels, $boven, $html ) = lijst( $d );
klopt( 'eerst komend, eerstvolgende bovenaan', array( 'Zonder datum', 'Nu bezig', 'Volgende week', 'Later' ), $titels );
klopt( 'tabbladen met aantallen', array( 'Komend (4)', 'Verlopen (2)' ), $tabs( $boven ) );
klopt( 'Komend is actief', 'Komend', $actief( $boven ) );
klopt( 'geen links Alle en Gepubliceerd', false, str_contains( $boven, 'class="all"' ) || str_contains( $boven, 'class="publish"' ) );
klopt( 'concepten en prullenbak blijven bereikbaar', true, str_contains( $boven, "class='draft'" ) && str_contains( $boven, "class='trash'" ) || str_contains( $boven, 'post_status=draft' ) && str_contains( $boven, 'post_status=trash' ) );
klopt( 'tabblad onthouden', true, str_contains( $html, 'name="kagenda_lijst" value="komend"' ) );
klopt( 'pijltje oplopend', true, 1 === preg_match( '/<th[^>]*id=["\']kagenda_start["\'][^>]*sorted asc/', $html ) );

list( $titels, $boven, $html ) = lijst( $d, array( 'kagenda_lijst' => 'verlopen' ) );
klopt( 'verlopen, laatste bovenaan', array( 'Vorige week', 'Lang geleden' ), $titels );
klopt( 'Verlopen is actief', 'Verlopen', $actief( $boven ) );
klopt( 'verlopen onthouden', true, str_contains( $html, 'name="kagenda_lijst" value="verlopen"' ) );
klopt( 'verlopen andersom', array( 'Lang geleden', 'Vorige week' ), lijst( $d, array( 'kagenda_lijst' => 'verlopen', 'orderby' => 'kagenda_start', 'order' => 'asc' ) )[0] );
klopt( 'verlopen op titel', array( 'Lang geleden', 'Vorige week' ), lijst( $d, array( 'kagenda_lijst' => 'verlopen', 'orderby' => 'title', 'order' => 'asc' ) )[0] );
klopt( 'komend andersom', array( 'Later', 'Volgende week', 'Nu bezig', 'Zonder datum' ), lijst( $d, array( 'orderby' => 'kagenda_start', 'order' => 'desc' ) )[0] );
klopt( 'onbekend tabblad is komend', 'Komend', $actief( lijst( $d, array( 'kagenda_lijst' => '"><script>' ) )[1] ) );

list( $titels, $boven ) = lijst( $d, array( 's' => 'week', 'kagenda_lijst' => 'komend' ) );
sort( $titels );
klopt( 'zoeken gaat door allebei', array( 'Volgende week', 'Vorige week' ), $titels );
klopt( 'bij zoeken geen actief tabblad', '', $actief( $boven ) );
klopt( 'prullenbak ongemoeid', array( 'Weggegooid' ), lijst( $d, array( 'post_status' => 'trash' ) )[0] );
klopt( 'concepten ongemoeid', array( 'Zonder datum' ), lijst( $d, array( 'post_status' => 'draft' ) )[0] );
$term = get_terms( array( 'taxonomy' => Kerkagenda\Sprekers::TAXONOMIE, 'hide_empty' => false ) )[0];
klopt( 'alles van één spreker', array( 'Volgende week', 'Lang geleden' ), lijst( $d, array( Kerkagenda\Sprekers::TAXONOMIE => $term->slug ) )[0] );

// Activiteiten.
$a    = 'kagenda_activiteit';
$leeg = array( 'herhaling' => '', 'eindtijd' => '', 'einddatum' => '', 'omschrijving' => '', 'locatie' => '', 'vakantiestop' => '', 'begintijd' => '10:00' );
bewaar( $a, array( 'datum' => $dag( '-10 days' ) ) + $leeg, 'Eenmalig voorbij' );
bewaar( $a, array( 'datum' => $dag( '+10 days' ) ) + $leeg, 'Eenmalig komend' );
bewaar( $a, array( 'herhaling' => 'week', 'datum' => $dag( '-70 days' ) ) + $leeg, 'Elke week' );
bewaar( $a, array( 'herhaling' => 'week', 'datum' => $dag( '-70 days' ), 'einddatum' => $dag( '-20 days' ) ) + $leeg, 'Reeks voorbij' );
bewaar( $a, array( 'herhaling' => 'week', 'datum' => $dag( '-70 days' ), 'einddatum' => $dag( '+20 days' ) ) + $leeg, 'Reeks loopt' );
bewaar( $a, array( 'datum' => $dag( '-5 days' ), 'uitzonderingen' => array( array( 'datum' => $dag( '-5 days' ), 'wat' => 'verplaatst', 'nieuwe_datum' => $dag( '+5 days' ) ) ) ) + $leeg, 'Verplaatst' );
list( $titels, $boven ) = lijst( $a );
sort( $titels );
klopt( 'komende activiteiten', array( 'Eenmalig komend', 'Elke week', 'Reeks loopt', 'Verplaatst' ), $titels );
klopt( 'aantallen activiteiten', array( 'Komend (4)', 'Verlopen (2)' ), $tabs( $boven ) );
klopt( 'verlopen activiteiten', array( 'Eenmalig voorbij', 'Reeks voorbij' ), lijst( $a, array( 'kagenda_lijst' => 'verlopen' ) )[0] );

// Niets verlopen: een lege lijst, niet alles.
foreach ( get_posts( array( 'post_type' => $a, 'numberposts' => -1 ) ) as $p ) {
	if ( str_contains( $p->post_title, 'voorbij' ) ) {
		wp_delete_post( $p->ID, true );
	}
}
klopt( 'niets verlopen', array(), lijst( $a, array( 'kagenda_lijst' => 'verlopen' ) )[0] );

// Vakanties houden de gewone lijst.
bewaar( 'kagenda_vakantie', array( 'begindatum' => $dag( '-20 days' ), 'einddatum' => $dag( '-10 days' ) ), 'Herfst' );
list( $titels, $boven ) = lijst( 'kagenda_vakantie' );
klopt( 'vakanties zonder tabbladen', array( array( 'Herfst' ), array() ), array( $titels, $tabs( $boven ) ) );
klaar();
