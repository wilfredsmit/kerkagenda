<?php
/** Tests voor het openen van een dienst of activiteit in een venster. Draait in WordPress Playground, zie tests/test.sh. */
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require '/tests/hulp.php';

use Kerkagenda\{Instellingen, Lichtbak, Tijd};

$morgen = Tijd::nu()->modify( '+1 day' )->format( 'Y-m-d' );
$dienst = bewaar( 'kagenda_dienst', array( 'datum' => $morgen, 'begintijd' => '10:00', 'video' => 'https://youtu.be/dQw4w9WgXcQ' ), 'Proefdienst' );
bewaar( 'kagenda_activiteit', array( 'datum' => $morgen, 'begintijd' => '14:00' ), 'Proefmiddag' );

/** Klaargezet na het tonen van deze code? */
$script = static function ( string $code ): bool {
	wp_dequeue_script( 'kagenda-lichtbak' );
	do_shortcode( $code );
	return wp_script_is( 'kagenda-lichtbak' );
};
$codes = array( '[kerkagenda_agenda]', '[kerkagenda_overzicht]', '[kerkagenda_diensten]', '[kerkagenda_diensten weergave="kaart"]', '[kerkagenda_eerstvolgende_dienst]', '[kerkagenda_eerstvolgende_dienst weergave="kaart"]', '[kerkagenda_activiteiten]' );

klopt( 'staat standaard uit', false, Lichtbak::aan() );
klopt( 'uit: geen script', array_fill( 0, 7, false ), array_map( $script, $codes ) );
$html = do_shortcode( '[kerkagenda_overzicht]' );
update_option( Lichtbak::OPTIE, 1 );
klopt( 'aan: script bij elke lijst', array_fill( 0, 7, true ), array_map( $script, $codes ) );
klopt( 'niet zonder lijst', array( false, false ), array( $script( '[kerkagenda_details id="' . $dienst . '"]' ), $script( '[kerkagenda_abonneren]' ) ) );
klopt( 'de links blijven gelijk', $html, do_shortcode( '[kerkagenda_overzicht]' ) );
klopt( 'videoscript komt mee', array( 'kagenda-video' ), wp_scripts()->registered['kagenda-lichtbak']->deps );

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
	preg_match( '/<input type="checkbox"[^>]*name="kagenda_lichtbak"[^>]*>/', ob_get_clean(), $veld );
	return $veld[0] ?? '';
};
klopt( 'vinkje uit', array( true, false ), array( '' !== $vinkje(), str_contains( $vinkje(), 'checked' ) ) );
update_option( Lichtbak::OPTIE, '1' );
klopt( 'vinkje aan', true, str_contains( $vinkje(), "checked='checked'" ) );
wp_dequeue_script( 'kagenda-lichtbak' );
$vinkje();
klopt( 'voorbeeldkaarten bij Instellingen openen niets', false, wp_script_is( 'kagenda-lichtbak' ) );

// Wat lichtbak.js zoekt, moet in de HTML staan.
$js  = file_get_contents( WP_PLUGIN_DIR . '/kerkagenda/algemeen/lichtbak.js' );
$bij = static fn( string $code, string $patroon ): int => preg_match( $patroon, do_shortcode( $code ) );
klopt( 'links in JavaScript en HTML gelijk', array( true, 1, 1, 1, 1 ), array(
	str_contains( $js, "'.kagenda-kaart__titel a, .kagenda-lijst__item > a, .kagenda-dienst__titel a'" ),
	$bij( '[kerkagenda_overzicht]', '#class="kagenda-kaart__titel"><a #' ),
	$bij( '[kerkagenda_diensten]', '#<li class="kagenda-lijst__item"><span class="kagenda-lijst__moment">.*?</span><a #' ),
	$bij( '[kerkagenda_activiteiten]', '#<li class="kagenda-lijst__item"><span class="kagenda-lijst__moment">.*?</span><a #' ),
	$bij( '[kerkagenda_eerstvolgende_dienst]', '#class="kagenda-dienst__titel"><a #' ),
) );
klopt( 'detailpagina heeft het deel voor het venster', 1, $bij( '[kerkagenda_details id="' . $dienst . '"]', '#^<div class="[^"]*\bkagenda-pagina\b#' ) );
klaar();
