<?php
/**
 * Tests voor de kleurinstellingen. Draait in WordPress Playground, zie tests/test.sh.
 */
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

use DeSchutse\{Instellingen, Kleuren};

require '/tests/hulp.php';
do_action( 'admin_init' );
$bewaar = static function ( mixed $kleuren ): array {
	update_option( Kleuren::OPTIE, $kleuren );
	return get_option( Kleuren::OPTIE, array() );
};

klopt( 'zonder keuze geen extra CSS', '', Kleuren::css() );
klopt( 'standaard en leeg worden niet bewaard', array( 'kop' => '#112233' ), $bewaar( array( 'accent' => '#8A5D22', 'vlak' => '', 'kop' => '#112233' ) ) );
klopt( 'hoofdletters, kort en zonder hekje', array( 'accent' => '#aabbcc', 'vlak' => '#abc' ), $bewaar( array( 'accent' => 'AABBCC', 'vlak' => ' #ABC ' ) ) );
klopt( 'ongeldig: oude kleur blijft, onbekende naam niet', array( 'accent' => '#aabbcc', 'vlak' => '#abc' ), $bewaar( array( 'accent' => 'red;}</style><script>', 'vlak' => array( 'x' ), 'onzin' => '#000000' ) ) );
klopt( 'twee foutmeldingen', 2, count( get_settings_errors( Kleuren::OPTIE ) ) );
klopt( 'geen array: alles blijft', array( 'accent' => '#aabbcc', 'vlak' => '#abc' ), $bewaar( 'x' ) );
$bewaar( array( 'accent' => '#123456', 'vervallen-vlak' => '#eeeeee', 'knop' => '#654321' ) );
klopt( 'CSS', ':root{--bgds-accent:#123456;--bgds-vervallen-vlak:#eeeeee;}.bgds-abonneren .wp-element-button,.bgds-video .wp-element-button{background:#654321}', Kleuren::css() );

// Transparantie.
klopt( 'transparantie: alleen achtergronden, begrensd, en niet zonder kleur', array( 'vlak-transparant' => 25, 'kaart' => '#abc', 'kaart-transparant' => 100 ), $bewaar( array( 'vlak' => '#f4e9da', 'vlak-transparant' => '25', 'kaart' => '#abc', 'kaart-transparant' => '900', 'vervallen-vlak-transparant' => 'x', 'accent-transparant' => '50', 'knop' => '', 'knop-transparant' => '50' ) ) );
klopt( 'transparantie in CSS, ook bij de standaardkleur', ':root{--bgds-vlak:#f4e9dabf;--bgds-kaart:#aabbcc00;}', Kleuren::css() );
$bewaar( array( 'knop' => '#654321', 'knop-transparant' => '50', 'vlak-transparant' => '0' ) );
klopt( 'transparante knop', '.bgds-abonneren .wp-element-button,.bgds-video .wp-element-button{background:#65432180}', Kleuren::css() );
klopt( 'foute transparantie als array', array(), $bewaar( array( 'vlak-transparant' => array( '5' ) ) ) );

// Ook als er buiten het formulier om iets fouts in de database staat.
remove_all_filters( 'sanitize_option_' . Kleuren::OPTIE );
update_option( Kleuren::OPTIE, array( 'accent' => '#fff}</style><script>', 'vlak' => array(), 'titel' => '#000000' ) );
klopt( 'foute waarde in database komt niet in CSS', ':root{--bgds-titel:#000000;}', Kleuren::css() );

// Standaardkleuren in PHP en CSS gelijk, en elke variabele heeft een instelling.
$css = implode( "\n", array_map( 'file_get_contents', glob( WP_PLUGIN_DIR . '/baptistengemeente-de-schutse/*/stijl.css' ) ) );
preg_match_all( '/^\t--bgds-([a-z-]+): (#[0-9a-f]{6});$/m', $css, $t );
$velden = array_filter( array_map( static fn( array $v ): string => $v[1], ( new ReflectionMethod( Kleuren::class, 'velden' ) )->invoke( null ) ) );
klopt( 'standaardkleuren gelijk aan stijl.css', array_combine( $t[1], $t[2] ), $velden );
klopt( 'geen vaste kleuren buiten de variabelen', 0, preg_match( '/#[0-9a-f]{3,8}\b|rgba?\(/', preg_replace( '/^\t--bgds-[a-z-]+: #[0-9a-f]{6};$/m', '', $css ) ) );

ob_start();
wp_set_current_user( get_user_by( 'login', 'redacteur' )->ID );
foreach ( array( 'agenda', 'algemeen' ) as $_GET['tab'] ) {
	Instellingen::pagina();
}
$html = ob_get_clean();
klopt( 'redacteur ziet 12 kleurvelden en 4 schuiven', array( 12, 4 ), array( substr_count( $html, 'class="bgds-kleur"' ), substr_count( $html, 'type="range"' ) ) );
ob_start();
wp_set_current_user( get_user_by( 'login', 'auteur' )->ID );
Instellingen::pagina();
klopt( 'auteur ziet niets', '', ob_get_clean() );
klaar();
