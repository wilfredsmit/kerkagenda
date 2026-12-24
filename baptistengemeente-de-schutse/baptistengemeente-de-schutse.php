<?php
/**
 * Plugin Name:       Baptistengemeente de Schutse
 * Description:       Diensten en agenda van Baptistengemeente de Schutse in Hoogeveen beheren en tonen.
 * Version:           1.14.1
 * Requires at least: 7.1
 * Requires PHP:      8.3
 * Author:            Baptistengemeente de Schutse
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       baptistengemeente-de-schutse
 *
 * Verwijderen van de plug-in wist bewust geen gegevens: er is geen uninstall.php.
 */

namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

const VERSIE = '1.14.1';
const BESTAND = __FILE__;

require_once __DIR__ . '/includes/class-tijd.php';
require_once __DIR__ . '/includes/class-video.php';
require_once __DIR__ . '/includes/class-beheermenu.php';
require_once __DIR__ . '/includes/class-instellingen.php';
require_once __DIR__ . '/includes/class-kleuren.php';
require_once __DIR__ . '/includes/class-inhoudstype.php';
require_once __DIR__ . '/includes/class-sprekers.php';
require_once __DIR__ . '/includes/class-diensten.php';
require_once __DIR__ . '/includes/class-vakanties.php';
require_once __DIR__ . '/includes/class-activiteiten.php';
require_once __DIR__ . '/includes/class-agenda.php';
require_once __DIR__ . '/includes/class-detailpagina.php';
require_once __DIR__ . '/includes/class-blokken.php';
require_once __DIR__ . '/includes/class-agendablokken.php';
require_once __DIR__ . '/includes/class-ical.php';
require_once __DIR__ . '/includes/class-codes.php';

( new Diensten() )->start();
( new Activiteiten() )->start();
( new Vakanties() )->start();
Sprekers::start();
Beheermenu::start();
Instellingen::start();
Kleuren::start();
( new Blokken() )->start();
( new Agendablokken() )->start();
( new Ical() )->start();
Codes::start();
Detailpagina::start();

// Na installatie of update één keer de webadressen verversen.
add_action(
	'init',
	static function (): void {
		if ( VERSIE !== get_option( 'bgds_versie' ) ) {
			flush_rewrite_rules();
			update_option( 'bgds_versie', VERSIE );
		}
	},
	99
);
register_deactivation_hook(
	__FILE__,
	static function (): void {
		unregister_post_type( Diensten::TYPE );
		unregister_post_type( Activiteiten::TYPE );
		flush_rewrite_rules();
		delete_option( 'bgds_versie' );
	}
);
