<?php
/** Tests voor het openen van een dienst of activiteit in een venster. Draait in WordPress Playground, zie tests/test.sh. */
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require '/tests/hulp.php';

use DeSchutse\{Instellingen, Lichtbak, Tijd};

$morgen = Tijd::nu()->modify( '+1 day' )->format( 'Y-m-d' );
$dienst = bewaar( 'bgds_dienst', array( 'datum' => $morgen, 'begintijd' => '10:00', 'video' => 'https://youtu.be/dQw4w9WgXcQ' ), 'Proefdienst' );
bewaar( 'bgds_activiteit', array( 'datum' => $morgen, 'begintijd' => '14:00' ), 'Proefmiddag' );

/** Klaargezet na het tonen van deze code? */
$script = static function ( string $code ): bool {
	wp_dequeue_script( 'bgds-lichtbak' );
	do_shortcode( $code );
	return wp_script_is( 'bgds-lichtbak' );
};
$codes = array( '[bgds_agenda]', '[bgds_overzicht]', '[bgds_diensten]', '[bgds_diensten weergave="kaart"]', '[bgds_eerstvolgende_dienst]', '[bgds_eerstvolgende_dienst weergave="kaart"]', '[bgds_activiteiten]' );

klopt( 'staat standaard uit', false, Lichtbak::aan() );
klopt( 'uit: geen script', array_fill( 0, 7, false ), array_map( $script, $codes ) );
$html = do_shortcode( '[bgds_overzicht]' );
update_option( Lichtbak::OPTIE, 1 );
klopt( 'aan: script bij elke lijst', array_fill( 0, 7, true ), array_map( $script, $codes ) );
klopt( 'niet zonder lijst', array( false, false ), array( $script( '[bgds_details id="' . $dienst . '"]' ), $script( '[bgds_abonneren]' ) ) );
klopt( 'de links blijven gelijk', $html, do_shortcode( '[bgds_overzicht]' ) );
klopt( 'videoscript komt mee', array( 'bgds-video' ), wp_scripts()->registered['bgds-lichtbak']->deps );

// Alleen een echt vinkje zet het aan.
klopt( 'controle', array( 1, 1, 0, 0, 0, 0, 0, 0 ), array_map( array( Lichtbak::class, 'controleer' ), array( '1', 1, null, '', '0', 'x', array( '1' ), '1<script>' ) ) );
update_option( Lichtbak::OPTIE, array( 'x' ) );
klopt( 'foute waarde in database is uit', false, Lichtbak::aan() );

// Het vinkje op het tabblad Algemeen.
wp_set_current_user( get_user_by( 'login', 'redacteur' )->ID );
$_GET['tab'] = 'algemeen';
$vinkje      = static function (): string {
	ob_start();
	Instellingen::pagina();
	preg_match( '/<input type="checkbox"[^>]*name="bgds_lichtbak"[^>]*>/', ob_get_clean(), $veld );
	return $veld[0] ?? '';
};
klopt( 'vinkje uit', array( true, false ), array( '' !== $vinkje(), str_contains( $vinkje(), 'checked' ) ) );
update_option( Lichtbak::OPTIE, '1' );
klopt( 'vinkje aan', true, str_contains( $vinkje(), "checked='checked'" ) );
wp_dequeue_script( 'bgds-lichtbak' );
$vinkje();
klopt( 'voorbeeldkaarten bij Instellingen openen niets', false, wp_script_is( 'bgds-lichtbak' ) );

// Wat lichtbak.js zoekt, moet in de HTML staan.
$js  = file_get_contents( WP_PLUGIN_DIR . '/baptistengemeente-de-schutse/algemeen/lichtbak.js' );
$bij = static fn( string $code, string $patroon ): int => preg_match( $patroon, do_shortcode( $code ) );
klopt( 'links in JavaScript en HTML gelijk', array( true, 1, 1, 1, 1 ), array(
	str_contains( $js, "'.bgds-kaart__titel a, .bgds-lijst__item > a, .bgds-dienst__titel a'" ),
	$bij( '[bgds_overzicht]', '#class="bgds-kaart__titel"><a #' ),
	$bij( '[bgds_diensten]', '#<li class="bgds-lijst__item"><span class="bgds-lijst__moment">.*?</span><a #' ),
	$bij( '[bgds_activiteiten]', '#<li class="bgds-lijst__item"><span class="bgds-lijst__moment">.*?</span><a #' ),
	$bij( '[bgds_eerstvolgende_dienst]', '#class="bgds-dienst__titel"><a #' ),
) );
klopt( 'detailpagina heeft het deel voor het venster', 1, $bij( '[bgds_details id="' . $dienst . '"]', '#^<div class="[^"]*\bbgds-pagina\b#' ) );
klaar();
