<?php
/**
 * Plugin Name:       Kerkagenda
 * Plugin URI:        https://github.com/wilfredsmit/kerkagenda
 * Description:       Diensten en agenda van Baptistengemeente de Schutse in Hoogeveen beheren en tonen.
 * Version:           1.24.0
 * Requires at least: 7.1
 * Requires PHP:      8.3
 * Author:            Baptistengemeente de Schutse
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       baptistengemeente-de-schutse
 * Update URI:        false
 *
 * De map en de text domain houden de oude naam: met een andere map ziet WordPress dit als een nieuwe plug-in.
 * Update URI staat uit, zodat een andere plug-in met de naam Kerkagenda deze nooit kan vervangen.
 * Verwijderen van de plug-in wist bewust geen gegevens: er is geen uninstall.php.
 */

namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

const VERSIE = '1.24.0';
const BESTAND = __FILE__;

// Eerst algemeen, want de andere onderdelen bouwen daarop voort. Daarna per map alles van één onderdeel.
foreach ( array(
	'algemeen'     => array( 'tijd', 'video', 'instellingentab', 'algemeentab', 'instellingen', 'kleuren', 'inhoudstype', 'detailpagina', 'blokken', 'codes', 'beheermenu' ),
	'sprekers'     => array( 'sprekers' ),
	'locaties'     => array( 'locaties' ),
	'diensten'     => array( 'dienstentab', 'diensten', 'dienstblokken', 'rooster', 'dienstimport' ),
	'vakanties'    => array( 'vakantietab', 'vakanties', 'vakantieblokken' ),
	'activiteiten' => array( 'activiteitentab', 'activiteiten', 'activiteitblokken' ),
	'agenda'       => array( 'agendatab', 'agenda', 'agendablokken', 'ical', 'cache' ),
) as $bgds_map => $bgds_klassen ) {
	foreach ( $bgds_klassen as $bgds_klasse ) {
		require_once __DIR__ . "/$bgds_map/class-$bgds_klasse.php";
	}
}
unset( $bgds_map, $bgds_klassen, $bgds_klasse );

// De tabbladen staan op deze volgorde bij Kerkagenda > Instellingen.
Instellingen::start( new Algemeentab(), new Agendatab(), new Dienstentab(), new Activiteitentab(), new Vakantietab() );
Kleuren::start();
Blokken::start();
Codes::start();
Detailpagina::start();
Beheermenu::start();

Sprekers::start();
Locaties::start();
( new Diensten() )->start();
( new Dienstblokken() )->start();
( new Dienstimport() )->start();
( new Activiteiten() )->start();
( new Activiteitblokken() )->start();
( new Vakanties() )->start();
( new Vakantieblokken() )->start();
( new Agendablokken() )->start();
( new Ical() )->start();
Cache::start();

// Na installatie of update één keer de webadressen verversen en oude locaties overnemen.
add_action(
	'init',
	static function (): void {
		if ( VERSIE !== get_option( 'bgds_versie' ) ) {
			flush_rewrite_rules();
			Locaties::neem_over();
			update_option( 'bgds_versie', VERSIE );
		}
	},
	99
);
register_deactivation_hook(
	__FILE__,
	static function (): void {
		Cache::stop();
		unregister_post_type( Diensten::TYPE );
		unregister_post_type( Activiteiten::TYPE );
		flush_rewrite_rules();
		delete_option( 'bgds_versie' );
	}
);
