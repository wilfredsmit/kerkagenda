<?php
/** Tests voor de icoontjes en "Live online". Draait in WordPress Playground, zie tests/test.sh. */
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

use Kerkagenda\{Activiteiten, Algemeentab, Dienstentab, Diensten, Icoon, Tijd};

require '/tests/hulp.php';
update_option( 'kagenda_livestream_url', 'https://www.voorbeeld.nl/live' );
$dag = static fn( int $n ): string => Tijd::nu()->modify( "$n days" )->format( 'Y-m-d' );
/** Welke icoontjes er staan, op volgorde. */
$iconen = static function ( string $html ): array {
	preg_match_all( '#<svg class="kagenda-icoon".*?</svg> #s', $html, $gevonden );
	$namen = array();
	foreach ( ( new ReflectionClass( Icoon::class ) )->getConstant( 'LIJNEN' ) as $naam => $lijn ) {
		$namen[ Icoon::html( $naam ) ] = $naam;
	}
	return array_map( static fn( string $svg ): string => $namen[ $svg ] ?? 'onbekend', $gevonden[0] );
};
$pagina = static function ( int $id, string $blok ): string {
	$GLOBALS['post'] = get_post( $id );
	setup_postdata( $GLOBALS['post'] );
	return do_blocks( "<!-- wp:kagenda/$blok /-->" );
};
$kaart = static fn(): string => do_shortcode( '[kerkagenda_eerstvolgende_dienst weergave="kaart"]' );

$basis  = array( 'datum' => $dag( 3 ), 'begintijd' => '10:00' );
$velden = $basis + array( 'spreker' => 'ds. A & B', 'medewerking' => 'Combo', 'thema' => 'Licht', 'locatie' => locatie( 'Grote Kerk', "Markt 1\nVoorbeeldstad" ), 'livestream' => '1' );
$id     = bewaar( Diensten::TYPE, $velden, 'Dienst' );
klopt( 'kaart: alle icoontjes', array( 'tijd', 'spreker', 'locatie', 'live', 'medewerking' ), $iconen( $kaart() ) );
klopt( 'kaart: teksten veilig', array( true, true, true, true ), array( str_contains( $kaart(), '<span>ds. A &amp; B</span>' ), str_contains( $kaart(), '<span>Grote Kerk, Markt 1, Voorbeeldstad</span>' ), str_contains( $kaart(), 'Live online</span>' ), str_contains( $kaart(), "Thema: Licht\n" ) ) );
klopt( 'icoontjes zijn verborgen voor schermlezers', substr_count( $kaart(), '<svg' ), substr_count( $kaart(), 'focusable="false"' ) );
klopt( 'tekstblok', array( 'spreker', 'medewerking', 'locatie' ), $iconen( do_shortcode( '[kerkagenda_eerstvolgende_dienst]' ) ) );
klopt( 'lijst', array( 'spreker' ), $iconen( do_shortcode( '[kerkagenda_diensten]' ) ) );
klopt( 'detailpagina', array( 'live', 'spreker', 'medewerking', 'locatie' ), $iconen( $pagina( $id, 'dienst-details' ) ) );
klopt( 'detailpagina: knop boven de spreker, niet in de tekst', 1, preg_match( '#<strong>Thema: Licht</strong></p>\s*</div><div class="kagenda-pagina__kolom"><a class="kagenda-pagina__knop is-live" href="https://[^"]+" rel="noopener">Bekijk de dienst online</a><dl class="kagenda-pagina__zij"><div><dt>Spreker</dt>#', zonder_icoon( $pagina( $id, 'dienst-details' ) ) ) );

// Live alleen met het vinkje, met een adres en zolang de dienst niet voorbij is.
bewaar( Diensten::TYPE, array( 'livestream' => '' ) + $velden, 'Dienst', 'redacteur', $id );
klopt( 'detailpagina zonder vinkje: geen knop', false, str_contains( $pagina( $id, 'dienst-details' ), 'is-live' ) );
klopt( 'zonder vinkje niet live', array( 'tijd', 'spreker', 'locatie', 'medewerking' ), $iconen( $kaart() ) );
bewaar( Diensten::TYPE, array( 'livestream' => '', 'video' => 'https://youtu.be/abcdefghijk' ) + $velden, 'Dienst', 'redacteur', $id );
klopt( 'alleen een opname is niet live', false, in_array( 'live', $iconen( $kaart() ), true ) );
bewaar( Diensten::TYPE, $basis + array( 'livestream' => '1' ), 'Dienst', 'redacteur', $id );
klopt( 'detailpagina met alleen de knop', array( true, false, false ), array( str_contains( $pagina( $id, 'dienst-details' ), 'is-live' ), str_contains( $pagina( $id, 'dienst-details' ), '<dl' ), str_contains( $pagina( $id, 'dienst-details' ), '<h2>' ) ) );
klopt( 'zonder spreker en locatie wel live', array( 'tijd', 'live' ), $iconen( $kaart() ) );
update_option( Dienstentab::LIVESTREAM, '' );
klopt( 'zonder adres niet live', array( array( 'tijd' ), array() ), array( $iconen( $kaart() ), $iconen( $pagina( $id, 'dienst-details' ) ) ) );
delete_option( Dienstentab::LIVESTREAM );
wp_delete_post( $id, true );
bewaar( Diensten::TYPE, array( 'datum' => $dag( -2 ), 'livestream' => '1', 'spreker' => 'ds. C' ) + $basis, 'Voorbij' );
klopt( 'na afloop niet meer live', array( 'tijd', 'spreker' ), $iconen( do_shortcode( '[kerkagenda_diensten periode="afgelopen" weergave="kaart"]' ) ) );

$act = bewaar( Activiteiten::TYPE, $basis + array( 'herhaling' => '', 'locatie' => locatie( 'Grote zaal', '' ) ), 'Kring' );
klopt( 'activiteit: kaart, lijst en pagina', array( array( 'tijd', 'locatie' ), array( 'locatie' ), array( 'locatie' ) ), array( $iconen( do_shortcode( '[kerkagenda_overzicht]' ) ), $iconen( do_shortcode( '[kerkagenda_activiteiten]' ) ), $iconen( $pagina( $act, 'activiteit-details' ) ) ) );
update_option( Algemeentab::LOCATIE, "De Voorbeeldkerk\nVoorbeeldstad" );
bewaar( Activiteiten::TYPE, $basis + array( 'herhaling' => '' ), 'Kring', 'redacteur', $act );
klopt( 'activiteit zonder locatie: adres van de kerk', array( array( 'tijd' ), array( 'locatie' ) ), array( $iconen( do_shortcode( '[kerkagenda_overzicht]' ) ), $iconen( $pagina( $act, 'activiteit-details' ) ) ) );
klaar();
