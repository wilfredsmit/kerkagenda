<?php
/**
 * Tests voor de iCal-feeds. Draait in WordPress Playground, zie tests/test.sh.
 */
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

use Kerkagenda\{Activiteiten, Diensten, Ical, Tijd, Vakanties};

require '/tests/hulp.php';
update_option( 'kagenda_livestream_url', 'https://www.voorbeeld.nl/live' );
update_option( 'timezone_string', 'America/New_York' );
$nu = Tijd::lees( '2027-01-01 12:00' );

/** Afspraken als lijst van eigenschappen, met de afgebroken regels weer aan elkaar. */
function afspraken( string $feed ): array {
	global $nu;
	$ics = str_replace( "\r\n ", '', Ical::kalender( $feed, $nu ) );
	preg_match_all( '/BEGIN:VEVENT\r\n(.*?)\r\nEND:VEVENT/s', $ics, $blokken );
	$uit = array();
	foreach ( $blokken[1] as $blok ) {
		$afspraak = array();
		foreach ( explode( "\r\n", $blok ) as $regel ) {
			list( $naam, $waarde ) = explode( ':', $regel, 2 );
			$afspraak[ $naam ]     = $waarde;
		}
		$uit[] = $afspraak;
	}
	return $uit;
}

$dienst = array( 'datum' => '2027-03-28', 'begintijd' => '10:00', 'spreker' => "ds. Jansen, em. & zn.", 'thema' => 'Hoop; troost \\ moed', 'bijzonderheden' => "Avondmaal\nBEGIN:VEVENT", 'livestream' => '1' );
$d      = bewaar( Diensten::TYPE, $dienst, 'Doop & "belijdenis" é' );
bewaar( Diensten::TYPE, array( 'datum' => '2027-03-21' ) + $dienst, 'Winter' );
bewaar( Diensten::TYPE, array( 'datum' => '2026-09-01' ) + $dienst, 'Te oud' );
bewaar( Diensten::TYPE, array( 'datum' => '2028-02-01' ) + $dienst, 'Te ver' );
bewaar( Vakanties::TYPE, array( 'begindatum' => '2027-01-18', 'einddatum' => '2027-01-24' ), 'Vakantie' );
$a = bewaar(
	Activiteiten::TYPE,
	array(
		'herhaling' => 'week', 'datum' => '2027-01-06', 'einddatum' => '2027-02-03', 'begintijd' => '19:30', 'eindtijd' => '21:00', 'locatie' => 'Zaal 1, boven', 'vakantiestop' => '1',
		'uitzonderingen' => array( array( 'datum' => '2027-01-13', 'wat' => 'vervalt' ), array( 'datum' => '2027-01-27', 'wat' => 'verplaatst', 'nieuwe_datum' => '2027-01-28' ) ),
	),
	'Bidstond'
);

// Diensten.
$diensten = afspraken( 'diensten' );
klopt( 'alleen binnen 3 maanden terug en 12 vooruit', 2, count( $diensten ) );
klopt( 'wintertijd in UTC', array( '20270321T090000Z', '20270321T101500Z' ), array( $diensten[0]['DTSTART'], $diensten[0]['DTEND'] ) );
klopt( 'zomertijd in UTC', array( '20270328T080000Z', '20270328T091500Z' ), array( $diensten[1]['DTSTART'], $diensten[1]['DTEND'] ) );
klopt( 'titel met spreker, leesbare tekens', true, 1 === preg_match( '/^Doop & .belijdenis. é - ds\. Jansen\\\\, em\. & zn\.$/u', $diensten[1]['SUMMARY'] ) );
klopt( 'tekst ge-escaped, geen ingesmokkelde afspraak', 'Thema: Hoop\; troost \\\\ moed\nSpreker: ds. Jansen\, em. & zn.\nAvondmaal\nBEGIN:VEVENT\nBekijk de dienst online: https://www.voorbeeld.nl/live', $diensten[1]['DESCRIPTION'] );
klopt( 'vaste UID', 0, strpos( $diensten[1]['UID'], "dienst-$d@" ) );

// Activiteiten.
$agenda = afspraken( 'agenda' );
klopt( 'vakantiedatum ontbreekt, verplaatste datum op nieuwe dag', array( '20270106T183000Z', '20270113T183000Z', '20270128T183000Z', '20270203T183000Z' ), array_column( $agenda, 'DTSTART' ) );
klopt( 'uitval', array( 'CANCELLED', 'Vervalt: Bidstond' ), array( $agenda[1]['STATUS'], $agenda[1]['SUMMARY'] ) );
klopt( 'verplaatst houdt UID van geplande dag', 0, strpos( $agenda[2]['UID'], "activiteit-$a-20270127@" ) );
klopt( 'verplaatst vermeldt oude datum', 'Verplaatst van woensdag 27 januari\, 19:30 uur', $agenda[2]['DESCRIPTION'] );
klopt( 'locatie', 'Zaal 1\, boven', $agenda[0]['LOCATION'] );
klopt( 'alles samen, unieke UIDs', 6, count( array_unique( array_column( afspraken( 'alles' ), 'UID' ) ) ) );

// Naam van de kerk.
$naam = static fn(): string => preg_match( '/X-WR-CALNAME:(.*)\r/', Ical::kalender( 'diensten', $GLOBALS['nu'] ), $m ) ? $m[1] : '';
update_option( 'blogname', 'Kerk &amp; Co, Voorbeeldstad' );
klopt( 'zonder naam die van de website', 'Kerk & Co\, Voorbeeldstad: diensten', $naam() );
do_action( 'admin_init' );
update_option( 'kagenda_naam', " <b>Voorbeeld</b>kerk\r\nBEGIN:VEVENT " );
klopt( 'eigen naam, op één regel en zonder opmaak', 'Voorbeeldkerk BEGIN:VEVENT: diensten', $naam() );
update_option( 'kagenda_naam', array( 'x' ) );
klopt( 'onzin als naam', 'Kerk & Co\, Voorbeeldstad: diensten', $naam() );

// Vorm.
$ics    = Ical::kalender( 'alles', $nu );
$regels = explode( "\r\n", rtrim( $ics ) );
klopt( 'regels maximaal 75 bytes', true, max( array_map( 'strlen', $regels ) ) <= 75 );
klopt( 'geen losse regeleinden, geldige UTF-8', array( false, true ), array( str_contains( str_replace( "\r\n", '', $ics ), "\n" ), mb_check_encoding( implode( '', $regels ), 'UTF-8' ) ) );
klopt( 'gelijke uitvoer zonder wijziging', $ics, Ical::kalender( 'alles', $nu ) );
wp_update_post( array( 'ID' => $d, 'post_status' => 'draft' ) );
klopt( 'concept niet in feed', 1, count( afspraken( 'diensten' ) ) );

// Adres en blok.
klopt( 'adres', home_url( '/kalender/agenda.ics' ), Ical::url( 'alles' ) );
klopt( 'adres diensten', home_url( '/kalender/diensten.ics' ), Ical::url( 'diensten' ) );
klopt( 'adres activiteiten', home_url( '/kalender/activiteiten.ics' ), Ical::url( 'agenda' ) );
$html = do_blocks( '<!-- wp:kagenda/abonneren {"feed":"diensten"} /-->' );
klopt( 'blok met webcal en Google', array( true, true ), array( str_contains( $html, 'href="webcal://' ), str_contains( $html, 'cid=webcal%3A%2F%2F' ) ) );
klopt( 'onbekende feed wordt alles', true, str_contains( do_blocks( '<!-- wp:kagenda/abonneren {"feed":"x\"><script>"} /-->' ), '/kalender/agenda.ics' ) );
klaar();
