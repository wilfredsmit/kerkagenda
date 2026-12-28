<?php
/**
 * Tests voor het legen van de paginacache. Draait in WordPress Playground, zie tests/test.sh.
 */
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

use DeSchutse\{Activiteiten, Activiteitentab, Algemeentab, Cache, Diensten, Kleuren, Tijd, Vakanties};

require '/tests/hulp.php';
update_option( 'timezone_string', 'America/New_York' );

/** Nagemaakte WP-Optimize: telt hoe vaak de cache wordt geleegd. */
final class Nep_Optimize {
	public int $keer = 0;
	public function get_page_cache(): self {
		return $this;
	}
	public function purge(): bool {
		++$this->keer;
		return true;
	}
}
$nep = new Nep_Optimize();
function WP_Optimize(): Nep_Optimize {
	return $GLOBALS['nep'];
}
function volgende( string $na ): string {
	return Cache::volgende( Tijd::lees( $na ) )->format( 'Y-m-d H:i T' );
}
function gepland(): string {
	$op = wp_next_scheduled( Cache::TAAK );
	return $op ? ( new DateTimeImmutable( "@$op" ) )->setTimezone( Tijd::zone() )->format( 'Y-m-d H:i' ) : '';
}

klopt( 'na installatie staat er een taak klaar', true, '' !== gepland() );
klopt( 'niets gepland: nieuwe maand', '2028-02-01 00:00 CET', volgende( '2028-01-31 12:00' ) );

$dienst = bewaar( Diensten::TYPE, array( 'datum' => '2028-01-09', 'begintijd' => '10:00' ), 'Ochtend' );
klopt( 'einde van de dienst, standaard 75 minuten', '2028-01-09 11:15 CET', volgende( '2028-01-07 12:00' ) );
klopt( 'tijdens de dienst', '2028-01-09 11:15 CET', volgende( '2028-01-09 11:14' ) );
klopt( 'na de dienst', '2028-02-01 00:00 CET', volgende( '2028-01-09 11:15' ) );
$week = bewaar( Activiteiten::TYPE, array( 'herhaling' => 'week', 'datum' => '2028-01-05', 'begintijd' => '19:30', 'eindtijd' => '21:00' ), 'Bidstond' );
klopt( 'activiteit eerder dan dienst', '2028-01-05 21:00 CET', volgende( '2028-01-03 00:00' ) );
klopt( 'dienst eerder dan activiteit', '2028-01-09 11:15 CET', volgende( '2028-01-05 21:00' ) );
klopt( 'wekelijks loopt door', '2028-01-12 21:00 CET', volgende( '2028-01-09 11:15' ) );
klopt( 'zomertijd', '2028-07-05 21:00 CEST', volgende( '2028-07-01 00:00' ) );
bewaar( Vakanties::TYPE, array( 'begindatum' => '2028-01-01', 'einddatum' => '2028-01-10' ), 'Vakantie' );
klopt( 'dag na de vakantie', '2028-01-11 00:00 CET', volgende( '2028-01-09 11:15' ) );
$concept = bewaar( Diensten::TYPE, array( 'datum' => '2028-01-04', 'begintijd' => '10:00' ), 'Concept' );
wp_update_post( array( 'ID' => $concept, 'post_status' => 'draft' ) );
klopt( 'concept telt niet mee', '2028-01-05 21:00 CET', volgende( '2028-01-03 00:00' ) );

// Plannen: één taak, een minuut na het einde.
Cache::stop();
Cache::plan( Tijd::lees( '2028-01-07 12:00' ) );
klopt( 'taak een minuut na de dienst', '2028-01-09 11:16', gepland() );
Cache::plan( Tijd::lees( '2028-01-09 11:15' ) );
klopt( 'opslaan vlak na het einde slaat de taak niet over', '2028-01-09 11:16', gepland() );
Cache::plan( Tijd::lees( '2028-01-20 09:00' ) );
klopt( 'gemiste taak blijft staan', '2028-01-09 11:16', gepland() );
klopt( 'steeds één taak', 1, count( array_filter( _get_cron_array(), static fn( $t ) => isset( $t[ Cache::TAAK ] ) ) ) );

// Wijzigen plant opnieuw, aan het eind van het verzoek.
$straks = Tijd::nu()->modify( '+2 days' );
$snel   = bewaar( Diensten::TYPE, array( 'datum' => $straks->format( 'Y-m-d' ), 'begintijd' => '10:00', 'eindtijd' => '11:00' ), 'Snel' );
Cache::na_wijziging();
$verwacht = min( $straks->setTime( 11, 1 ), Tijd::nu()->modify( 'first day of next month' )->setTime( 0, 1 ) )->format( 'Y-m-d H:i' );
klopt( 'nieuwe dienst wordt ingepland', $verwacht, gepland() );
wp_trash_post( $snel );
Cache::na_wijziging();
klopt( 'prullenbak: weer het begin van de maand', Tijd::nu()->modify( 'first day of next month' )->setTime( 0, 1 )->format( 'Y-m-d H:i' ), gepland() );
Cache::stop();
wp_update_post( array( 'ID' => 1, 'post_title' => 'Gewoon bericht' ) );
Cache::na_wijziging();
klopt( 'gewoon bericht plant niets', '', gepland() );
update_option( Activiteitentab::DUUR, 45 );
Cache::na_wijziging();
klopt( 'andere standaardduur plant opnieuw', true, '' !== gepland() );

// Het script en het uitvoeren door WordPress zelf.
Cache::stop();
wp_schedule_single_event( time() - 5, Cache::TAAK );
ob_start();
Cache::script();
$script = ob_get_clean();
klopt( 'script noemt het moment', true, str_contains( $script, 'Date.now()>' . wp_next_scheduled( Cache::TAAK ) * 1000 ) );
klopt( 'script roept wp-cron.php aan', true, str_contains( $script, 'fetch("' . site_url( 'wp-cron.php' ) . '"' ) );
$eigen = 0;
add_action( 'bgds_paginacache_legen', static function () use ( &$eigen ): void {
	++$eigen;
} );
$nep->keer = $eigen = 0;
foreach ( wp_get_ready_cron_jobs() as $tijd => $taken ) {
	if ( isset( $taken[ Cache::TAAK ] ) ) {
		wp_unschedule_event( $tijd, Cache::TAAK );
		do_action( Cache::TAAK );
	}
}
klopt( 'cache van WP-Optimize één keer geleegd', 1, $nep->keer );
klopt( 'actie voor andere cacheplug-ins', 1, $eigen );
// Instellingen opslaan leegt de cache, één keer per verzoek.
$nep->keer = 0;
update_option( Kleuren::OPTIE, array( 'accent' => '#123456' ) );
update_option( Algemeentab::LOCATIE, 'Kerkstraat 1' );
Cache::na_wijziging();
klopt( 'andere kleur en adres: één keer geleegd', 1, $nep->keer );
update_option( Kleuren::OPTIE, array( 'accent' => '#123456' ) );
Cache::na_wijziging();
klopt( 'zonder wijziging niet geleegd', 1, $nep->keer );
delete_option( Kleuren::OPTIE );
Cache::na_wijziging();
klopt( 'terug naar de standaard: geleegd', 2, $nep->keer );
klopt( 'volgende taak staat klaar', true, wp_next_scheduled( Cache::TAAK ) > time() );
do_action( 'deactivate_baptistengemeente-de-schutse/kerkagenda.php' );
klopt( 'uitzetten ruimt de taak op', '', gepland() );
klaar();
