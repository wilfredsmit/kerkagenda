<?php
/** Tests voor beveiliging. Draait in WordPress Playground, zie tests/test.sh. */
define( 'WP_ADMIN', true );
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require '/tests/hulp.php';

use DeSchutse\{Activiteiten, Diensten, Ical, Tijd};

$dag  = Tijd::nu()->modify( '+2 days' )->format( 'Y-m-d' );
$code = '&lt;script&gt;alert(1)&lt;/script&gt; " onclick="x';
$d    = bewaar( Diensten::TYPE, array( 'datum' => $dag, 'begintijd' => '10:00', 'spreker' => $code, 'medewerking' => $code, 'thema' => $code, 'bijzonderheden' => $code, 'locatie' => locatie( $code . ' kerk', $code ), 'livestream' => '1' ), $code );
$a    = bewaar( Activiteiten::TYPE, array( 'datum' => $dag, 'begintijd' => '12:00', 'locatie' => $code, 'omschrijving' => $code ), $code );
// Ook als er langs het formulier om iets in de database is gekomen.
foreach ( array( array( $d, '_bgds_thema' ), array( $d, '_bgds_bijzonderheden' ), array( $a, '_bgds_omschrijving' ) ) as list( $id, $sleutel ) ) {
	update_post_meta( $id, $sleutel, '<script>alert(2)</script><img src=x onerror=alert(3)>' );
}
$html = '';
foreach ( array( '[bgds_agenda]', '[bgds_overzicht]', '[bgds_eerstvolgende_dienst]', '[bgds_diensten]', '[bgds_details]', "[bgds_details id=$a]", '[bgds_abonneren]' ) as $kort ) {
	$html .= do_shortcode( $kort );
}
foreach ( array( array( new Diensten(), $d ), array( new Activiteiten(), $a ) ) as list( $type, $id ) ) {
	ob_start();
	$type->formulier( get_post( $id ) );
	$html .= ob_get_clean();
}
$plek = get_the_terms( $d, 'bgds_locatie' )[0];
update_term_meta( $plek->term_id, 'bgds_adres', '</textarea><script>alert(4)</script>' );
ob_start();
DeSchutse\Locaties::veld_bewerken( $plek );
$html .= ob_get_clean() . DeSchutse\Locaties::kolom( '', 'bgds_adres', $plek->term_id ) . do_shortcode( "[bgds_details id=$d]" );
$gevonden = array();
$lezer    = new WP_HTML_Tag_Processor( $html );
while ( $lezer->next_tag() ) {
	if ( 'SCRIPT' === $lezer->get_tag() || $lezer->get_attribute_names_with_prefix( 'on' ) ) {
		$gevonden[] = $lezer->get_tag();
	}
}
klopt( 'nergens scripts of on-attributen', array(), $gevonden );

$_SERVER['REQUEST_URI'] = '//ander-domein.nl/pagina/';
preg_match_all( '/href="([^"]*bgds_maand[^"]*)"/', do_shortcode( '[bgds_agenda]' ), $links );
klopt( 'bladerlinks blijven op de eigen site', array( 2, 0 ), array( count( $links[1] ), count( preg_grep( '#^//#', $links[1] ) ) ) );

// Andere locatie overal zichtbaar.
$e = bewaar( Diensten::TYPE, array( 'datum' => $dag, 'begintijd' => '08:00', 'locatie' => locatie( 'Grote Kerk', 'Markt 1' ) ), 'Elders' );
foreach ( array( '[bgds_agenda]', '[bgds_overzicht]', '[bgds_eerstvolgende_dienst]' ) as $kort ) {
	$_GET['bgds_maand'] = substr( $dag, 0, 7 );
	klopt( "andere locatie in $kort", true, str_contains( str_replace( 'Locatie: ', '', do_shortcode( $kort ) ), 'Grote Kerk, Markt 1</' ) );
}
klopt( 'andere locatie in iCal', true, str_contains( Ical::kalender( 'diensten' ), 'LOCATION:Grote Kerk\, Markt 1' ) );

// Bulkacties en snel bewerken.
$leeg = wp_insert_post( array( 'post_type' => Diensten::TYPE, 'post_status' => 'draft', 'post_title' => 'Zonder datum' ) );
$bulk = static function ( int $id ): string {
	$_REQUEST = array( 'bulk_edit' => 'x' );
	bulk_edit_posts( array( 'post_type' => Diensten::TYPE, 'post' => array( $id ), '_status' => 'publish', 'post_author' => -1 ) );
	$_REQUEST = array();
	return get_post_status( $id );
};
wp_update_post( array( 'ID' => $e, 'post_status' => 'draft' ) );
klopt( 'bulk publiceren kan alleen met datum', array( 'draft', 'publish' ), array( $bulk( $leeg ), $bulk( $e ) ) );
$_REQUEST = array( 'action' => 'inline-save' );
wp_update_post( array( 'ID' => $leeg, 'post_status' => 'publish' ) );
$_REQUEST = array();
klopt( 'snel bewerken publiceert niets zonder datum', 'draft', get_post_status( $leeg ) );

// Wachtwoord.
wp_update_post( array( 'ID' => $e, 'post_password' => 'proef' ) );
$GLOBALS['post'] = get_post( $e );
setup_postdata( $GLOBALS['post'] );
$html = do_blocks( '<!-- wp:bgds/dienst-details /-->' );
klopt( 'met wachtwoord: wel een veld, geen gegevens', array( true, false ), array( str_contains( $html, 'name="post_password"' ), str_contains( $html, 'Grote Kerk' ) ) );

// Auteur, met een nonce die voor die gebruiker klopt.
wp_set_current_user( get_user_by( 'login', 'auteur' )->ID );
$_POST = array( 'bgds' => array( 'datum' => '2030-01-01', 'begintijd' => '10:00' ), 'bgds_nonce' => wp_create_nonce( Diensten::TYPE . '_opslaan_' . $d ) );
( new Diensten() )->opslaan( $d );
$_POST = array();
klopt( 'auteur kan niets wijzigen', array( $dag, false, false ), array( get_post_meta( $d, '_bgds_datum', true ), current_user_can( 'edit_post', $d ), current_user_can( 'delete_post', $d ) ) );
klopt( 'vakanties niet openbaar', array( false, false ), array( is_post_type_viewable( 'bgds_vakantie' ), is_taxonomy_viewable( 'bgds_spreker' ) ) );
klaar();
