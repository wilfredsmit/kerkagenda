<?php
/**
 * Tests voor de shortcodes. Draait in WordPress Playground, zie tests/test.sh.
 */
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

use Kerkagenda\{Diensten, Instellingen, Tijd};

require '/tests/hulp.php';
foreach ( array( -14, -7, 1, 8, 15 ) as $n ) {
	bewaar( Diensten::TYPE, array( 'datum' => Tijd::nu()->modify( "$n days" )->format( 'Y-m-d' ), 'begintijd' => '10:00' ), "Dienst $n" );
}
// Een volgnummer in de id mag verschillen.
$zonder_id = static fn( string $html ): string => preg_replace( '/kagenda-(agenda|abonneren)-\d+/', 'id', $html );
foreach ( array(
	'[kerkagenda_agenda]'                                 => '<!-- wp:kagenda/agenda /-->',
	'[kerkagenda_overzicht aantal="3"]'                   => '<!-- wp:kagenda/overzicht {"aantal":3} /-->',
	'[kerkagenda_eerstvolgende_dienst]'                   => '<!-- wp:kagenda/eerstvolgende-dienst /-->',
	'[kerkagenda_diensten]'                               => '<!-- wp:kagenda/dienstenlijst /-->',
	'[kerkagenda_diensten periode="afgelopen" aantal="1"]' => '<!-- wp:kagenda/dienstenlijst {"periode":"afgelopen","aantal":1} /-->',
	'[kerkagenda_diensten periode="x" aantal="x"]'        => '<!-- wp:kagenda/dienstenlijst {"aantal":1} /-->',
	'[kerkagenda_abonneren feed="diensten"]'              => '<!-- wp:kagenda/abonneren {"feed":"diensten"} /-->',
	'[kerkagenda_abonneren feed="<script>"]'              => '<!-- wp:kagenda/abonneren /-->',
) as $code => $blok ) {
	$html = do_shortcode( $code );
	klopt( "$code gelijk aan blok", $zonder_id( do_blocks( $blok ) ), $zonder_id( $html ) );
	klopt( "$code niet leeg", true, strlen( $html ) > 50 && ! str_contains( $html, '[kagenda' ) );
}
klopt( 'aantal werkt', 2, substr_count( do_shortcode( '[kerkagenda_diensten aantal="2"]' ), '<li' ) );
$kaart = do_shortcode( '[kerkagenda_eerstvolgende_dienst weergave="kaart"]' );
klopt( 'kaart: één kaart van de eerste dienst, zonder extra kop, met opmaak', array( 1, true, false, true ), array( substr_count( $kaart, '<li' ), str_contains( $kaart, '>Dienst 1</a>' ), str_contains( $kaart, 'Eerstvolgende dienst' ), wp_style_is( 'kagenda-agenda', 'enqueued' ) ) );
klopt( 'kaart gelijk aan blok', do_blocks( '<!-- wp:kagenda/eerstvolgende-dienst {"weergave":"kaart"} /-->' ), $kaart );
klopt( 'onbekende weergave wordt tekst', do_shortcode( '[kerkagenda_eerstvolgende_dienst]' ), do_shortcode( '[kerkagenda_eerstvolgende_dienst weergave="x"]' ) );
$html = apply_filters( 'the_content', "Welkom\n\n[kerkagenda_eerstvolgende_dienst weergave=\"kaart\"]\n\nTot ziens" );
$titels = static fn( string $code ): array => preg_match_all( '#<h3 class="kagenda-kaart__titel"><a[^>]*>(.*?)</a>#', do_shortcode( $code ), $t ) ? $t[1] : array();
klopt( 'diensten als kaart: komend, op volgorde', array( 'Dienst 1', 'Dienst 8', 'Dienst 15' ), $titels( '[kerkagenda_diensten weergave="kaart"]' ) );
klopt( 'diensten als kaart: aantal', array( 'Dienst 1', 'Dienst 8' ), $titels( '[kerkagenda_diensten weergave="kaart" aantal="2"]' ) );
klopt( 'diensten als kaart: afgelopen, laatste bovenaan', array( 'Dienst -7', 'Dienst -14' ), $titels( '[kerkagenda_diensten weergave="kaart" periode="afgelopen"]' ) );
klopt( 'diensten als kaart gelijk aan blok', do_blocks( '<!-- wp:kagenda/dienstenlijst {"weergave":"kaart"} /-->' ), do_shortcode( '[kerkagenda_diensten weergave="kaart"]' ) );
klopt( 'diensten: onbekende weergave wordt lijst', do_shortcode( '[kerkagenda_diensten]' ), do_shortcode( '[kerkagenda_diensten weergave="x"]' ) );
$leeg = do_shortcode( '[kerkagenda_diensten weergave="kaart" spreker="&lt;b&gt;X"]' );
klopt( 'diensten als kaart: onbekende spreker, veilige melding', array( true, true, false ), array( str_contains( $leeg, 'kagenda-leeg' ), str_contains( $leeg, 'van &lt;b&gt;X bekend' ), str_contains( $leeg, '<b>' ) ) );
klopt( 'kaart geeft geen lege alinea\'s', 0, preg_match( '#<p>\s*(<div|</p>)#', $html ) );
klopt( 'opmaak wordt geladen', true, wp_style_is( 'kagenda-stijl', 'enqueued' ) );

// Diensten en activiteiten samen.
$groep  = bewaar( Kerkagenda\Activiteiten::TYPE, array( 'herhaling' => 'week', 'datum' => Tijd::nu()->modify( '-12 days' )->format( 'Y-m-d' ), 'begintijd' => '19:00' ), 'Groep' );
klopt( 'overzicht: samen, op volgorde, niets van eerder', array( 'Dienst 1', 'Groep', 'Dienst 8', 'Groep', 'Dienst 15' ), $titels( '[kerkagenda_overzicht aantal="5"]' ) );
klopt( 'overzicht: aantal, standaard en grenzen', array( 2, 10, 1, 50 ), array( count( $titels( '[kerkagenda_overzicht aantal="2"]' ) ), count( $titels( '[kerkagenda_overzicht]' ) ), count( $titels( '[kerkagenda_overzicht aantal="x"]' ) ), count( $titels( '[kerkagenda_overzicht aantal="999"]' ) ) ) );
wp_update_post( array( 'ID' => $groep, 'post_status' => 'draft' ) );
klopt( 'overzicht: concept niet zichtbaar', array( 'Dienst 1', 'Dienst 8', 'Dienst 15' ), $titels( '[kerkagenda_overzicht]' ) );
wp_delete_post( $groep, true );

// Tussen gewone tekst op een pagina, zonder kapotte alinea's.
$html = apply_filters( 'the_content', "Welkom\n\n[kerkagenda_agenda]\n\nTot ziens" );
klopt( 'code tussen tekst', array( true, false ), array( (bool) preg_match( '#<p>Welkom</p>\s*<div [^>]*kagenda-maand.*</div>\s*<p>Tot ziens</p>#s', $html ), str_contains( $html, '<p><div' ) ) );

$html = apply_filters( 'the_content', "Welkom\n\n[kerkagenda_details]\n\nTot ziens" );
klopt( 'details tussen tekst', array( 0, 0 ), array( substr_count( $html, '<p><div' ), substr_count( $html, '<div' ) - substr_count( $html, '</div>' ) ) );

// Abonneerknoppen direct na elkaar komen in één rij, hoe de codes ook onder elkaar staan.
$alles    = '[kerkagenda_abonneren]';
$diensten = '[kerkagenda_abonneren feed="diensten"]';
$rijen    = static fn( string $inhoud ): array => array( substr_count( $h = apply_filters( 'the_content', $inhoud ), 'wp-block-kagenda-abonneren' ), substr_count( $h, 'class="kagenda-mini"' ), substr_count( $h, '<div' ) - substr_count( $h, '</div>' ), substr_count( $h, '<p>' ) + substr_count( $h, '<p ' ) - substr_count( $h, '</p>' ) );
foreach ( array(
	'aparte codeblokken' => "<!-- wp:shortcode -->\n$alles\n<!-- /wp:shortcode -->\n\n<!-- wp:shortcode -->\n$diensten\n<!-- /wp:shortcode -->",
	'op één regel'       => "$alles $diensten",
	'op twee regels'     => "$alles\n$diensten",
	'met witregel'       => "$alles\n\n$diensten",
	'als blokken'        => '<!-- wp:kagenda/abonneren /-->' . "\n\n" . '<!-- wp:kagenda/abonneren {"feed":"diensten"} /-->',
) as $naam => $inhoud ) {
	klopt( "knoppen naast elkaar: $naam", array( 1, 2, 0, 0 ), $rijen( $inhoud ) );
}
klopt( 'tekst ertussen: twee rijen', array( 2, 2, 0, 0 ), $rijen( "$alles\n\nof\n\n$diensten" ) );
klopt( 'uitlijning', array( 1, 1, 0 ), array( substr_count( do_shortcode( '[kerkagenda_abonneren uitlijning="rechts"]' ), 'class="kagenda-mini is-rechts"' ), substr_count( do_blocks( '<!-- wp:kagenda/abonneren {"uitlijning":"midden"} /-->' ), 'class="kagenda-mini is-midden"' ), substr_count( do_shortcode( '[kerkagenda_abonneren uitlijning="x\'><b>"]' ), 'is-' ) ) );
klopt( 'uitlijning blijft bij samenvoegen', array( 1, 1 ), array( substr_count( $h = apply_filters( 'the_content', "$alles\n" . '[kerkagenda_abonneren feed="diensten" uitlijning="midden"]' ), 'wp-block-kagenda-abonneren' ), substr_count( $h, 'is-midden' ) ) );
preg_match_all( '/ id="([^"]+)"/', apply_filters( 'the_content', "$alles $diensten" ), $ids );
klopt( 'unieke ids', count( $ids[1] ), count( array_unique( $ids[1] ) ) );

// Detailpagina als code.
$dienst = Diensten::zoek( true, 1 )[0]['id'];
$act    = bewaar( Kerkagenda\Activiteiten::TYPE, array( 'datum' => Tijd::nu()->modify( '+3 days' )->format( 'Y-m-d' ), 'begintijd' => '18:00', 'omschrijving' => 'Samen eten' ), 'Maaltijd' );
$pagina = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Gewone pagina' ) );
$GLOBALS['post'] = get_post( $pagina );
setup_postdata( $GLOBALS['post'] );
$html = do_shortcode( '[kerkagenda_details]' );
klopt( 'details zonder nummer: eerstvolgende dienst', array( true, false ), array( str_contains( $html, '<h2 class="kagenda-pagina__titel">Dienst 1</h2>' ), str_contains( $html, '<h1' ) ) );
klopt( 'details met nummer van dienst', $html, do_shortcode( "[kerkagenda_details id=\"$dienst\"]" ) );
$html = do_shortcode( "[kerkagenda_details id=$act breedte=breed]" );
klopt( 'details van activiteit, breed, koppen kloppen', array( true, true, true ), array( str_contains( $html, '>Maaltijd</h2>' ), str_contains( $html, '<h3>Details</h3><p>Samen eten</p>' ), str_contains( $html, 'alignwide' ) ) );
klopt( 'huidige pagina blijft ongemoeid', $pagina, get_the_ID() );
wp_set_current_user( 0 );
wp_update_post( array( 'ID' => $act, 'post_password' => 'proef' ) );
$concept = wp_insert_post( array( 'post_type' => Diensten::TYPE, 'post_status' => 'draft', 'post_title' => 'Geheim' ) );
foreach ( array( $act, $concept, $pagina, 999999, 0, -1, 'x' ) as $id ) {
	klopt( "details: niets voor bezoekers bij $id", '', do_shortcode( "[kerkagenda_details id=\"$id\"]" ) );
}
wp_set_current_user( get_user_by( 'login', 'redacteur' )->ID );
klopt( 'details: redacteur krijgt uitleg, geen inhoud', array( true, false ), array( str_contains( $h = do_shortcode( "[kerkagenda_details id=\"$concept\"]" ), 'Alleen zichtbaar voor redacteuren' ), str_contains( $h, 'Geheim' ) ) );
ob_start();
Kerkagenda\Codes::code_bij_item( get_post( $dienst ) );
Kerkagenda\Codes::code_bij_item( get_post( $pagina ) );
klopt( 'code staat bij de dienst, niet bij een pagina', 1, substr_count( ob_get_clean(), '[kerkagenda_details id="' ) );
ob_start();
$_GET['tab'] = 'codes';
Instellingen::pagina();
klopt( 'uitleg bij instellingen', true, str_contains( ob_get_clean(), '<code>[kerkagenda_agenda]</code>' ) );
klaar();
