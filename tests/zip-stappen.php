<?php
/** Stappen voor zip-test.sh; elke stap is een eigen verzoek. */
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
require_once __DIR__ . '/hulp.php';

$plugin = 'baptistengemeente-de-schutse/baptistengemeente-de-schutse.php';
wp_set_current_user( 1 );

/** Alles wat van de plug-in in de database staat, behalve de versie voor de webadressen. */
function gegevens(): array {
	global $wpdb;
	return array(
		$wpdb->get_results( "SELECT ID, post_type, post_title, post_name, post_status FROM $wpdb->posts WHERE post_type LIKE 'bgds\\_%' ORDER BY ID", ARRAY_A ),
		$wpdb->get_results( "SELECT m.post_id, m.meta_key, m.meta_value FROM $wpdb->postmeta m JOIN $wpdb->posts p ON p.ID = m.post_id WHERE p.post_type LIKE 'bgds\\_%' ORDER BY m.meta_id", ARRAY_A ),
		$wpdb->get_results( "SELECT t.name, r.object_id FROM $wpdb->terms t JOIN $wpdb->term_taxonomy x ON x.term_id = t.term_id JOIN $wpdb->term_relationships r ON r.term_taxonomy_id = x.term_taxonomy_id WHERE x.taxonomy LIKE 'bgds\\_%' ORDER BY r.object_id", ARRAY_A ),
		$wpdb->get_results( "SELECT term_id, meta_key, meta_value FROM $wpdb->termmeta WHERE meta_key LIKE 'bgds\\_%' ORDER BY meta_id", ARRAY_A ),
		get_option( 'bgds_livestream_url' ),
	);
}

switch ( $stap ) {
	case 'installeer':
		$upgrader = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
		klopt( 'zip installeert', true, $upgrader->install( '/zip/plugin.zip' ) );
		klopt( 'activeert', null, activate_plugin( $plugin ) );
		break;
	case 'vul':
		$zondag = ( new DateTimeImmutable( 'next sunday' ) )->format( 'Y-m-d' );
		bewaar( 'bgds_dienst', array( 'datum' => $zondag, 'begintijd' => '10:00', 'spreker' => 'ds. Test', 'thema' => 'Hoop', 'livestream' => '1' ), 'Ochtenddienst' );
		bewaar( 'bgds_activiteit', array( 'herhaling' => 'week', 'datum' => $zondag, 'begintijd' => '19:30', 'locatie' => locatie( 'Grote Kerk', 'Markt 1' ) ), 'Bidstond' );
		bewaar( 'bgds_vakantie', array( 'begindatum' => '2027-07-10', 'einddatum' => '2027-08-22' ), 'Zomer' );
		update_option( 'bgds_livestream_url', 'https://voorbeeld.nl/live' );
		$g = gegevens();
		klopt( 'drie items', 3, count( $g[0] ) );
		klopt( 'spreker en locatie', 2, count( $g[2] ) );
		update_option( 'zip_test', $g );
		update_option( 'zip_test_ical', DeSchutse\Ical::kalender( 'alles' ) );
		break;
	case 'verwijder':
		deactivate_plugins( $plugin );
		klopt( 'verwijderd', true, delete_plugins( array( $plugin ) ) );
		break;
	case 'weg':
		klopt( 'bestanden weg', false, file_exists( WP_PLUGIN_DIR . '/baptistengemeente-de-schutse' ) );
		klopt( 'plug-in niet geladen', false, class_exists( 'DeSchutse\Ical' ) );
		klopt( 'gegevens bewaard na verwijderen', get_option( 'zip_test' ), gegevens() );
		break;
	case 'terug':
		klopt( 'gegevens gelijk na herinstallatie', get_option( 'zip_test' ), gegevens() );
		$ics = DeSchutse\Ical::kalender( 'alles' );
		klopt( 'feed gelijk na herinstallatie', get_option( 'zip_test_ical' ), $ics );
		klopt( 'feed gevuld', array( true, true ), array( str_contains( $ics, 'Ochtenddienst - ds. Test' ), str_contains( $ics, 'Bidstond' ) ) );
		klopt( 'webadres feed actief', true, isset( get_option( 'rewrite_rules' )['^kalender/de\-schutse\-agenda\.ics$'] ) );
		$log = WP_CONTENT_DIR . '/debug.log';
		$log = file_exists( $log ) ? (string) file_get_contents( $log ) : '';
		klopt( 'geen PHP-meldingen van de plug-in', false, str_contains( $log, 'plugins/baptistengemeente-de-schutse' ) );
		break;
}
if ( $fout ) {
	throw new Exception( 'Stap mislukt: ' . $stap );
}
if ( 'terug' === $stap ) {
	echo "Klaar: gegevens terug\n";
}
