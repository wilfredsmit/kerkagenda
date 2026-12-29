<?php
/**
 * Plugin Name:       Kerkagenda
 * Plugin URI:        https://github.com/wilfredsmit/kerkagenda
 * Description:       Diensten, activiteiten en agenda van een kerk beheren en tonen.
 * Version:           2.0.0
 * Requires at least: 7.1
 * Requires PHP:      8.3
 * Author:            Kerkagenda
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       kerkagenda
 * Update URI:        https://github.com/wilfredsmit/kerkagenda
 *
 * Wijzig de naam van de map niet: met een andere map ziet WordPress dit als een nieuwe plug-in.
 * Door de Update URI komen nieuwe versies van GitHub (zie Bijwerken) en kan een andere plug-in met de naam Kerkagenda deze nooit vervangen.
 * Verwijderen van de plug-in wist bewust geen gegevens: er is geen uninstall.php.
 */

namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

const VERSIE = '2.0.0';
const BESTAND = __FILE__;

// Staat Kerkagenda 1.x nog aan, dan gaat die eerst uit; vanaf het volgende verzoek start deze.
require_once __DIR__ . '/overstap/class-overstap.php';
if ( Overstap::zet_oude_uit() ) {
	return;
}

// Eerst algemeen, want de andere onderdelen bouwen daarop voort. Daarna per map alles van één onderdeel.
foreach ( array(
	'algemeen'     => array( 'tijd', 'opmaak', 'icoon', 'video', 'lichtbak', 'instellingentab', 'algemeentab', 'codestab', 'instellingen', 'kleuren', 'vorm', 'inhoudstype', 'detailpagina', 'lijstafbeelding', 'lijstbeheer', 'blokken', 'codes', 'beheermenu', 'bijwerken' ),
	'sprekers'     => array( 'sprekers' ),
	'medewerking'  => array( 'medewerking' ),
	'locaties'     => array( 'locaties' ),
	'diensten'     => array( 'dienstentab', 'diensten', 'dienstblokken', 'rooster', 'dienstimport' ),
	'vakanties'    => array( 'vakanties' ),
	'activiteiten' => array( 'activiteitentab', 'activiteiten', 'activiteitblokken' ),
	'agenda'       => array( 'agenda', 'agendablokken', 'ical', 'cache' ),
	'reservekopie' => array( 'reservekopie', 'reservekopiescherm' ),
) as $kagenda_map => $kagenda_klassen ) {
	foreach ( $kagenda_klassen as $kagenda_klasse ) {
		require_once __DIR__ . "/$kagenda_map/class-$kagenda_klasse.php";
	}
}
unset( $kagenda_map, $kagenda_klassen, $kagenda_klasse );

// De tabbladen staan op deze volgorde bij Kerkagenda > Instellingen.
Instellingen::start( new Algemeentab(), new Dienstentab(), new Activiteitentab(), new Codestab() );
Overstap::start();
Kleuren::start();
Vorm::start();
Blokken::start();
Codes::start();
Lichtbak::start();
Detailpagina::start();
Beheermenu::start();
Bijwerken::start();

Sprekers::start();
Medewerking::start();
Locaties::start();
Lijstafbeelding::start();
Lijstbeheer::start();
( new Diensten() )->start();
( new Dienstblokken() )->start();
( new Dienstimport() )->start();
( new Activiteiten() )->start();
( new Activiteitblokken() )->start();
( new Vakanties() )->start();
( new Agendablokken() )->start();
( new Ical() )->start();
Cache::start();
( new Reservekopiescherm() )->start();

// Na installatie of update één keer de webadressen verversen, oude locaties, medewerking en kleuren overnemen en de paginacache legen.
add_action(
	'init',
	static function (): void {
		if ( VERSIE !== get_option( 'kagenda_versie' ) && Overstap::gelukt() ) {
			flush_rewrite_rules();
			Locaties::neem_over();
			if ( version_compare( (string) get_option( 'kagenda_versie' ), '1.29.0', '<' ) ) {
				Diensten::neem_medewerking_over();
			}
			if ( version_compare( (string) get_option( 'kagenda_versie' ), '1.33.0', '<' ) ) {
				Kleuren::neem_over( Kleuren::splits( ... ) );
			}
			if ( version_compare( (string) get_option( 'kagenda_versie' ), '1.37.0', '<' ) ) {
				Kleuren::neem_over( Kleuren::splits_tekst( ... ) );
			}
			update_option( 'kagenda_versie', VERSIE );
			Cache::leeg();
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
		update_option( 'kagenda_versie', VERSIE . '.0' ); // Bij aanzetten weer de webadressen verversen, maar niets opnieuw overnemen.
	}
);
