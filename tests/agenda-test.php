<?php
/**
 * Tests voor de agenda. Draait in WordPress Playground, zie tests/test.sh.
 */
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

use Kerkagenda\{Activiteiten, Agenda, Diensten, Tijd, Vakanties};

require '/tests/hulp.php';
update_option( 'timezone_string', 'America/New_York' );

/** Korte weergave van alle momenten in een periode. */
function rooster( string $van, string $tot, ?int $id = null ): array {
	return array_map(
		static fn( array $m ): string => $m['start']->format( 'Y-m-d H:i' ) . '-' . $m['einde']->format( 'H:i' ) . ( 'normaal' === $m['status'] ? '' : ' ' . $m['status'] ),
		Agenda::momenten( Tijd::lees( "$van 00:00" ), Tijd::lees( "$tot 00:00" ), $id )
	);
}

// Ritme en zomertijd.
$week = array( 'herhaling' => 'week', 'datum' => '2026-12-23', 'begintijd' => '19:30', 'eindtijd' => '21:00', 'locatie' => 'Zaal <b>1</b>', 'vakantiestop' => '1' );
$bid  = bewaar( Activiteiten::TYPE, $week, 'Bidstond' );
klopt( 'gepubliceerd', 'publish', get_post_status( $bid ) );
klopt( 'jaarwisseling', array( '2026-12-23 19:30-21:00', '2026-12-30 19:30-21:00', '2027-01-06 19:30-21:00' ), rooster( '2026-12-01', '2027-01-10' ) );
klopt( 'rond 28-03-2027 blijft 19:30', array( '2027-03-24 19:30-21:00', '2027-03-31 19:30-21:00' ), rooster( '2027-03-22', '2027-04-02' ) );
klopt( 'rond 31-10-2027 blijft 19:30', array( '2027-10-27 19:30-21:00', '2027-11-03 19:30-21:00' ), rooster( '2027-10-25', '2027-11-05' ) );
$utc = array_map( static fn( $m ) => gmdate( 'H:i', $m['start']->getTimestamp() ), Agenda::momenten( Tijd::lees( '2027-03-22 00:00' ), Tijd::lees( '2027-04-02 00:00' ) ) );
klopt( 'in UTC een uur verschil', array( '18:30', '17:30' ), $utc );
$zo = bewaar( Activiteiten::TYPE, array( 'herhaling' => 'week', 'datum' => '2027-03-21', 'begintijd' => '09:00' ), 'Zondag' );
klopt( 'zondag op de wisseldag zelf', array( '2027-03-28 09:00-10:30' ), rooster( '2027-03-28', '2027-03-29', $zo ) );
wp_delete_post( $zo, true );
klopt( 'lopende activiteit telt mee, afgelopen niet', array( 1, 0 ), array( count( Agenda::momenten( Tijd::lees( '2027-01-06 20:59' ), Tijd::lees( '2027-01-07 00:00' ) ) ), count( Agenda::momenten( Tijd::lees( '2027-01-06 21:00' ), Tijd::lees( '2027-01-07 00:00' ) ) ) ) );
klopt( 'jaren later', array( '2036-12-24 19:30-21:00' ), rooster( '2036-12-22', '2036-12-29' ) );

// Vakantie en uitzonderingen.
$vak = bewaar( Vakanties::TYPE, array( 'begindatum' => '2027-01-13', 'einddatum' => '2027-01-27' ), 'Test' );
klopt( 'vakantie, eerste en laatste dag inbegrepen', array( '2027-01-06 19:30-21:00', '2027-02-03 19:30-21:00' ), rooster( '2027-01-04', '2027-02-05' ) );
$uit = array(
	array( 'datum' => '2027-02-03', 'wat' => 'vervalt', 'nieuwe_datum' => '2027-09-09' ),
	array( 'datum' => '2027-01-20', 'wat' => 'verplaatst', 'nieuwe_datum' => '2027-01-21', 'nieuwe_begintijd' => '20:00' ),
	array( 'datum' => '2027-02-10', 'wat' => 'verplaatst', 'nieuwe_eindtijd' => '22:00' ),
	array( 'datum' => '2027-02-17', 'wat' => 'verplaatst', 'nieuwe_datum' => '2027-05-01' ),
	array( 'datum' => '', 'wat' => 'vervalt' ),
);
bewaar( Activiteiten::TYPE, $week + array( 'uitzonderingen' => $uit ), 'Bidstond', 'redacteur', $bid );
klopt(
	'uitval, verplaatsing, en uitzondering gaat voor vakantie',
	array( '2027-01-06 19:30-21:00', '2027-01-21 20:00-21:30 verplaatst', '2027-02-03 19:30-21:00 vervalt', '2027-02-10 19:30-22:00 verplaatst', '2027-02-24 19:30-21:00' ),
	rooster( '2027-01-04', '2027-02-28' )
);
klopt( 'verplaatst naar latere periode', array( '2027-04-28 19:30-21:00', '2027-05-01 19:30-21:00 verplaatst' ), rooster( '2027-04-26', '2027-05-03' ) );
klopt( 'lege rij genegeerd, overbodige datum bij vervalt gewist', array( 4, '' ), array( count( Activiteiten::gegevens( $bid )['uitzonderingen'] ), array_column( Activiteiten::gegevens( $bid )['uitzonderingen'], 'nieuwe_datum', 'datum' )['2027-02-03'] ) );
bewaar( Activiteiten::TYPE, array( 'vakantiestop' => '' ) + $week, 'Bidstond', 'redacteur', $bid );
klopt( 'zonder vinkje gaat vakantie niet voor', 5, count( rooster( '2027-01-04', '2027-02-05' ) ) );
bewaar( Activiteiten::TYPE, array( 'einddatum' => '2027-01-06' ) + $week, 'Bidstond', 'redacteur', $bid );
klopt( 'einddatum telt nog mee', array( '2027-01-06 19:30-21:00' ), rooster( '2027-01-01', '2027-06-01' ) );
$een = bewaar( Activiteiten::TYPE, array( 'datum' => '2027-01-15', 'begintijd' => '18:00', 'vakantiestop' => '1' ), 'Maaltijd' );
klopt( 'eenmalig, ook in vakantie, 90 minuten', array( '2027-01-15 18:00-19:30' ), rooster( '2027-01-01', '2027-12-31', $een ) );

// Foute invoer.
$fout_bij = static function ( array $velden ) use ( $week ): bool {
	$leeg = array_fill_keys( array( 'herhaling', 'datum', 'begintijd', 'eindtijd', 'einddatum', 'locatie', 'omschrijving', 'vakantiestop' ), '' ) + array( 'uitzonderingen' => array() );
	return array() !== ( new Activiteiten() )->controleer( $velden + $week + $leeg )[1];
};
klopt( 'geldige invoer', false, $fout_bij( array() ) );
foreach ( array(
	'onbekende herhaling'             => array( 'herhaling' => 'maand' ),
	'einddatum bij eenmalig'          => array( 'herhaling' => '', 'einddatum' => '2027-02-02' ),
	'einddatum voor begin'            => array( 'einddatum' => '2026-01-01' ),
	'uitzondering op verkeerde dag'   => array( 'uitzonderingen' => array( array( 'datum' => '2027-01-07', 'wat' => 'vervalt' ) ) ),
	'dubbele uitzondering'            => array( 'uitzonderingen' => array_fill( 0, 2, array( 'datum' => '2027-01-06', 'wat' => 'vervalt' ) ) ),
	'verplaatst zonder nieuwe datum'  => array( 'uitzonderingen' => array( array( 'datum' => '2027-01-06', 'wat' => 'verplaatst' ) ) ),
	'nieuwe eindtijd te vroeg'        => array( 'uitzonderingen' => array( array( 'datum' => '2027-01-06', 'wat' => 'verplaatst', 'nieuwe_begintijd' => '22:00', 'nieuwe_eindtijd' => '21:00' ) ) ),
	'onbekende uitzondering'          => array( 'uitzonderingen' => array( array( 'datum' => '2027-01-06', 'wat' => 'x' ) ) ),
	'uitzondering zonder datum'       => array( 'uitzonderingen' => array( array( 'datum' => '', 'wat' => 'verplaatst', 'nieuwe_datum' => '2027-01-08' ) ) ),
) as $naam => $velden ) {
	klopt( "geweigerd: $naam", true, $fout_bij( $velden ) );
}
klopt( 'vakantie achterstevoren wordt concept', 'draft', get_post_status( bewaar( Vakanties::TYPE, array( 'begindatum' => '2027-05-05', 'einddatum' => '2027-05-01' ), 'Fout' ) ) );
$auteur = bewaar( Activiteiten::TYPE, $week, 'Auteur', 'auteur' );
klopt( 'auteur mag niets bewaren', null, Activiteiten::gegevens( $auteur ) );
foreach ( array( Activiteiten::TYPE, Vakanties::TYPE ) as $type ) {
	klopt( "rechten $type", array( true, false ), array( user_can( get_user_by( 'login', 'redacteur' ), get_post_type_object( $type )->cap->create_posts ), user_can( get_user_by( 'login', 'auteur' ), get_post_type_object( $type )->cap->create_posts ) ) );
}
klopt( 'vakantie heeft geen openbare pagina', false, is_post_type_viewable( Vakanties::TYPE ) );

// Weergave per maand, met een vaste "vandaag".
wp_delete_post( $vak, true );
bewaar( Activiteiten::TYPE, array( 'datum' => '2027-06-02', 'uitzonderingen' => array( array( 'datum' => '2027-06-09', 'wat' => 'vervalt' ), array( 'datum' => '2027-06-16', 'wat' => 'verplaatst', 'nieuwe_datum' => '2027-06-17' ) ) ) + $week, 'Bidstond & <i>meer</i>', 'redacteur', $bid );
$dienst = array( 'datum' => '2027-06-23', 'begintijd' => '10:00', 'spreker' => 'ds. Jansen & zn.', 'thema' => 'Hoop <b>nu</b>', 'bijzonderheden' => 'Koffie na afloop' );
$d1     = bewaar( Diensten::TYPE, $dienst, 'Ochtenddienst' );
bewaar( Diensten::TYPE, array( 'begintijd' => '20:00' ) + $dienst, 'Avonddienst' );
bewaar( Diensten::TYPE, array( 'datum' => '2027-07-04' ) + $dienst, 'Verre dienst' );
bewaar( Diensten::TYPE, array( 'datum' => '2027-06-01' ) + $dienst, 'Oude dienst' );
$blokken = new Kerkagenda\Agendablokken();
$maand   = static fn( string $m, string $nu = '2027-06-03 12:00' ): string => $blokken->weergave( $m, Tijd::lees( $nu ) );
$rijen   = static function ( string $html ): array {
	preg_match_all( '#<li.*?</li>#s', $html, $items );
	return $items[0];
};
$kop  = static fn( string $html ): string => preg_match( '#<h2[^>]*>(.*?)</h2>#', $html, $t ) ? $t[1] : '';
$html = $maand( '' );
$delen = static fn( string $html ): array => explode( 'kagenda-maand__eerder', $html ) + array( 1 => '' );
klopt( 'huidige maand, eerst wat nog komt', array( 'Juni 2027', 6 ), array( $kop( $html ), count( $rijen( $delen( $html )[0] ) ) ) );
klopt( 'daaronder alleen voorbije diensten, geen activiteiten', array( 1, true ), array( count( $rijen( $delen( $html )[1] ) ), str_contains( $delen( $html )[1], 'Oude dienst' ) ) );
$bezig = $delen( $maand( '', '2027-06-23 11:00' ) );
klopt( 'dienst die bezig is hoort nog bij komend', array( true, false ), array( str_contains( $bezig[0], 'Ochtenddienst' ), str_contains( $bezig[1], 'Ochtenddienst' ) ) );
$na = $rijen( $delen( $maand( '', '2027-06-23 11:15' ) )[1] );
klopt( 'na afloop bij eerder, laatste bovenaan', array( 2, true ), array( count( $na ), str_contains( $na[0], 'Ochtenddienst' ) ) );
klopt( 'andere maanden zonder tussenkop', array( '', '' ), array( $delen( $maand( '2027-07' ) )[1], $delen( $maand( '2027-06', '2027-07-10 12:00' ) )[1] ) );
klopt( 'titel veilig', 4, substr_count( $html, 'Bidstond &#038; meer</a>' ) );
klopt( 'vervalt en verplaatst zichtbaar', array( 1, 1 ), array( substr_count( $html, '>Vervalt<' ), substr_count( $html, '>Verplaatst van woensdag 16 juni, ' ) ) );
klopt( 'opmaak uit locatie verwijderd', true, str_contains( $html, '>Zaal 1<' ) );
klopt( 'op tijd gesorteerd', array( 'Ochtenddienst', 'Bidstond', 'Avonddienst' ), array_map( static fn( string $li ): string => preg_match( '/Ochtenddienst|Avonddienst|Bidstond/', $li, $t ) ? $t[0] : $li, array_slice( $rijen( $html ), 2, 3 ) ) );
$rij = $rijen( $html )[2];
klopt( 'dienst met datum, standaardduur, link en spreker', array( true, true, true, true ), array( (bool) preg_match( '#>23</span> <span[^>]*>jun<#', $rij ), str_contains( $rij, '>woensdag 10:00–11:15 uur<' ), str_contains( $rij, 'href="' . esc_url( get_permalink( $d1 ) ) . '"' ), str_contains( $rij, '>ds. Jansen &amp; zn.<' ) ) );
klopt( 'thema op de kaart, bijzonderheden niet', array( true, false ), array( str_contains( $rij, '>Thema: Hoop nu</p>' ), str_contains( $rij, 'Koffie' ) ) );
$leeg = static fn( string $html ): string => preg_match( '#class="kagenda-leeg">.*<span>([^<]*)</span></div>#', $html, $t ) ? $t[1] : '';
klopt( 'lege maand: tekst per tijdvak', array( 'Er stond in deze maand niets gepland.', 'Er staat in deze maand nog niets gepland.', 'Er staat deze maand niets meer gepland.' ), array( $leeg( $maand( '2026-10', '2026-11-03 12:00' ) ), $leeg( $maand( '2026-12', '2026-11-03 12:00' ) ), $leeg( $maand( '2026-11', '2026-11-03 12:00' ) ) ) );
klopt( 'pijlen naar vorige en volgende maand', array( true, true ), array( str_contains( $html, 'kagenda_maand=2027-05"' ), str_contains( $html, 'kagenda_maand=2027-07"' ) ) );
klopt( 'bladeren naar juli', array( 'Juli 2027', true ), array( $kop( $maand( '2027-07' ) ), str_contains( $maand( '2027-07' ), 'Verre dienst' ) ) );
klopt( 'vorige maand is compleet', array( 'Juni 2027', 8 ), array( $kop( $maand( '2027-06', '2027-07-10 12:00' ) ), count( $rijen( $maand( '2027-06', '2027-07-10 12:00' ) ) ) ) );
klopt( 'einde van de maand begint bij de volgende', 'Juli 2027', $kop( $maand( '', '2027-06-30 23:59' ) ) );
klopt( 'zelf teruggebladerd: maand blijft staan met eerdere diensten', array( 'Juni 2027', 3 ), array( $kop( $maand( '2027-06', '2027-06-30 23:59' ) ), count( $rijen( $maand( '2027-06', '2027-06-30 23:59' ) ) ) ) );
klopt( 'grenzen: geen pijl voorbij 12 maanden', array( 1, 1 ), array( substr_count( $maand( '2026-06' ), 'href="' ) - substr_count( $maand( '2026-06' ), '<li' ), substr_count( $maand( '2028-06' ), 'href="' ) - substr_count( $maand( '2028-06' ), '<li' ) ) );
foreach ( array( '2030-01', '2027-13', 'x"><script>', '2027-06-01', '0000-00' ) as $m ) {
	klopt( "ongeldige maand $m wordt de huidige", 'Juni 2027', $kop( $maand( $m ) ) );
}
$_GET['kagenda_maand'] = array( '2027-07' );
klopt( 'array als maand geeft geen fout', true, str_contains( do_blocks( '<!-- wp:kagenda/agenda {"weken":3} /-->' ), 'kagenda-maand__titel' ) );
unset( $_GET['kagenda_maand'] );
wp_update_post( array( 'ID' => $d1, 'post_status' => 'draft' ) );
klopt( 'concept niet in de agenda', false, str_contains( $maand( '' ), 'Ochtenddienst' ) );
$GLOBALS['post'] = get_post( $bid );
setup_postdata( $GLOBALS['post'] );
$html = zonder_icoon( do_blocks( '<!-- wp:kagenda/activiteit-details /-->' ) );
klopt( 'detailpagina: alleen de eerstvolgende keer', array( 1, true ), array( substr_count( $html, 'kagenda-pagina__moment' ), str_contains( $html, '<dt>Eerstvolgende keer</dt>' ) ) );
klopt( 'detailpagina: titel veilig', true, str_contains( $html, 'Bidstond &#038; meer</h1>' ) );
klopt( 'detailpagina: zaal zonder kaart', array( true, false ), array( str_contains( $html, '<dt>Locatie</dt><dd>Zaal 1</dd>' ), str_contains( $html, 'google.com/maps' ) ) );
update_option( Kerkagenda\Algemeentab::LOCATIE, "De Voorbeeldkerk\nVoorbeeldstad" );
$een = bewaar( Activiteiten::TYPE, array( 'datum' => '2027-01-15', 'begintijd' => '18:00', 'omschrijving' => "Neem & deel\n\nTot dan" ), 'Maaltijd' );
$GLOBALS['post'] = get_post( $een );
setup_postdata( $GLOBALS['post'] );
$html = zonder_icoon( do_blocks( '<!-- wp:kagenda/activiteit-details /-->' ) );
klopt( 'eenmalig: kerkadres met kaart, alinea\'s, geen datalijst', array( true, 2, false ), array( str_contains( $html, 'maps/search/?api=1&#038;query=De%20Voorbeeldkerk%2C%20Voorbeeldstad"' ), substr_count( substr( $html, strpos( $html, '<h2>' ) ), '<p>' ), str_contains( $html, 'Eerstvolgende keer' ) ) );
// Hier telt de echte datum van vandaag, dus rekenen we vooruit.
$dag    = static fn( int $n ): string => Tijd::nu()->modify( "+$n days" )->format( 'Y-m-d' );
$keer   = static function ( array $velden, int $id ): string {
	bewaar( Activiteiten::TYPE, $velden + array( 'begintijd' => '18:00' ), 'Maaltijd', 'redacteur', $id );
	return do_blocks( '<!-- wp:kagenda/activiteit-details /-->' );
};
$html = $keer( array( 'herhaling' => 'week', 'datum' => $dag( 3 ), 'uitzonderingen' => array( array( 'datum' => $dag( 3 ), 'wat' => 'vervalt' ) ) ), $een );
klopt( 'vervallen datum wordt overgeslagen', array( true, false ), array( str_contains( $html, '__moment">' . Tijd::toon( Tijd::nu()->modify( '+10 days' ), 'l j F Y' ) ), str_contains( $html, 'Vervalt' ) ) );
$html = $keer( array( 'datum' => $dag( 3 ), 'uitzonderingen' => array( array( 'datum' => $dag( 3 ), 'wat' => 'vervalt' ) ) ), $een );
klopt( 'eenmalige activiteit die vervalt blijft zichtbaar', array( true, true ), array( str_contains( $html, 'kagenda-pagina__moment is-vervallen' ), str_contains( $html, '>Vervalt<' ) ) );
// Kleine afbeelding op de kaart, alleen bij een dienst die er een heeft.
$foto = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => 'Foto', 'post_status' => 'inherit' ), '2027/06/foto.jpg' );
wp_update_attachment_metadata( $foto, array( 'width' => 1600, 'height' => 900, 'file' => '2027/06/foto.jpg', 'sizes' => array( 'medium_large' => array( 'file' => 'foto-768x432.jpg', 'width' => 768, 'height' => 432, 'mime-type' => 'image/jpeg' ) ) ) );
$met    = bewaar( 'kagenda_dienst', array( 'datum' => '2027-08-08', 'begintijd' => '10:00' ), 'Met foto' );
$zonder = bewaar( 'kagenda_dienst', array( 'datum' => '2027-08-15', 'begintijd' => '10:00' ), 'Zonder foto' );
set_post_thumbnail( $met, $foto );
$kaarten = array_values( array_filter( explode( '<li ', $maand( '2027-08' ) ), static fn( string $k ): bool => str_contains( $k, ' foto</a>' ) ) );
klopt( 'afbeelding alleen op kaart van dienst met foto', array( 2, true, true, false ), array( count( $kaarten ), str_contains( $kaarten[0], 'met-beeld' ), str_contains( $kaarten[0], 'foto-768x432.jpg' ), str_contains( $kaarten[1], '<img' ) || str_contains( $kaarten[1], 'met-beeld' ) ) );

$groep = bewaar( 'kagenda_activiteit', array( 'herhaling' => 'week', 'datum' => '2027-08-04', 'begintijd' => '20:00', 'einddatum' => '2027-08-11' ), 'Groep' );
set_post_thumbnail( $groep, $foto );
$kaarten = array_filter( explode( '<li ', $maand( '2027-08' ) ), static fn( string $k ): bool => str_contains( $k, '>Groep</a>' ) );
klopt( 'afbeelding op elke kaart van een activiteit', array( 2, 2 ), array( count( $kaarten ), count( preg_grep( '/met-beeld.*foto-768x432/s', $kaarten ) ) ) );

// Kleuren: een activiteit is overal te herkennen aan zijn eigen klasse.
$kaart = static fn( bool $activiteit ): string => ( new Kerkagenda\Agendablokken() )->voorbeeld( $activiteit );
klopt( 'kaart van dienst en activiteit', array( 0, 2, 1 ), array( substr_count( $kaart( false ), 'is-activiteit' ), substr_count( $kaart( true ), 'is-activiteit' ), substr_count( $kaart( true ), 'is-vervallen' ) ) );
klopt( 'abonneerknop en venster', array( 2, 0, 0 ), array_map( static fn( string $feed ): int => substr_count( do_shortcode( "[kerkagenda_abonneren feed=\"$feed\"]" ), 'is-activiteit' ), array( 'agenda', 'diensten', 'alles' ) ) );
klopt( 'agenda: alleen activiteiten met eigen klasse', array( 'dienst' => false, 'activiteit' => true ), ( static function (): array {
	$dag = Kerkagenda\Tijd::nu()->modify( '+1 day' )->format( 'Y-m-d' );
	bewaar( 'kagenda_dienst', array( 'datum' => $dag, 'begintijd' => '10:00' ), 'Kleurdienst' );
	bewaar( 'kagenda_activiteit', array( 'datum' => $dag, 'begintijd' => '12:00' ), 'Kleuractiviteit' );
	preg_match_all( '#<li class="([^"]*)".*?</li>#s', do_shortcode( '[kerkagenda_overzicht aantal="50"]' ), $m );
	$uit = array();
	foreach ( $m[0] as $i => $li ) {
		foreach ( array( 'dienst', 'activiteit' ) as $soort ) {
			if ( str_contains( $li, "Kleur$soort<" ) ) {
				$uit[ $soort ] = str_contains( $m[1][ $i ], 'is-activiteit' );
			}
		}
	}
	return $uit;
} )() );
klaar();
