<?php
/**
 * Tests voor de kleurinstellingen. Draait in WordPress Playground, zie tests/test.sh.
 */
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

use Kerkagenda\{Instellingen, Kleuren};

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
klopt( 'CSS', ':root{--kagenda-accent:#123456;--kagenda-vervallen-vlak:#eeeeee;}.kagenda-abonneren .wp-element-button,.kagenda-video .wp-element-button{background:#654321}', Kleuren::css() );

// Transparantie.
klopt( 'transparantie: alleen achtergronden, begrensd, en niet zonder kleur', array( 'vlak-transparant' => 25, 'kaart' => '#abc', 'kaart-transparant' => 100 ), $bewaar( array( 'vlak' => '#f4e9da', 'vlak-transparant' => '25', 'kaart' => '#abc', 'kaart-transparant' => '900', 'vervallen-vlak-transparant' => 'x', 'accent-transparant' => '50', 'knop' => '', 'knop-transparant' => '50' ) ) );
klopt( 'transparantie in CSS, ook bij de standaardkleur', ':root{--kagenda-vlak:#f4e9dabf;--kagenda-kaart:#aabbcc00;}', Kleuren::css() );
$bewaar( array( 'knop' => '#654321', 'knop-transparant' => '50', 'vlak-transparant' => '0' ) );
klopt( 'transparante knop', '.kagenda-abonneren .wp-element-button,.kagenda-video .wp-element-button{background:#65432180}', Kleuren::css() );
klopt( 'foute transparantie als array', array(), $bewaar( array( 'vlak-transparant' => array( '5' ) ) ) );

// Dikte van de rand.
klopt( 'dikte: alleen randen, begrensd, standaard niet bewaard', array( 'rand-dikte' => 10, 'activiteit-rand-dikte' => 0 ), $bewaar( array( 'rand' => '#e9e7e1', 'rand-dikte' => '99', 'activiteit-rand-dikte' => '-3', 'accent-dikte' => '5' ) ) );
klopt( 'dikte in CSS', ':root{--kagenda-rand-dikte:10px;--kagenda-activiteit-rand-dikte:0px;}', Kleuren::css() );
klopt( 'dikte 1 of onzin is de standaard', array(), $bewaar( array( 'rand-dikte' => '1', 'activiteit-rand-dikte' => array( '5' ) ) ) );
$bewaar( array( 'rand-dikte' => '4', 'rand' => '#1e73be' ) );
$bewaar( array( '_tab' => 'activiteiten', 'activiteit-rand-dikte' => '2' ) );
klopt( 'elk tabblad zijn eigen dikte', array( 'rand' => '#1e73be', 'rand-dikte' => 4, 'activiteit-rand-dikte' => 2 ), get_option( Kleuren::OPTIE ) );
klopt( 'dikte en kleur in CSS', ':root{--kagenda-rand-dikte:4px;--kagenda-rand:#1e73be;--kagenda-activiteit-rand-dikte:2px;}', Kleuren::css() );

// Titel: op de kaart, op de detailpagina en los van de omschrijving.
$bewaar( array( 'titel' => '#aa0000', 'paginatitel' => '#bb0000', 'activiteit-titel' => '#00aa00', 'activiteit-paginatitel' => '#00bb00', 'activiteit-tekst' => '#0000aa' ) );
klopt( 'titelkleuren in CSS', ':root{--kagenda-titel:#aa0000;--kagenda-activiteit-titel:#00aa00;--kagenda-activiteit-tekst:#0000aa;}.kagenda-pagina:not(.is-activiteit) .kagenda-pagina__titel{color:#bb0000}.kagenda-pagina.is-activiteit .kagenda-pagina__titel{color:#00bb00}', Kleuren::css() );
$bewaar( array( 'accent' => '#ffffff', 'paginaicoon' => '#cc0000', 'activiteit-paginaicoon' => '#00cc00' ) );
klopt( 'icoontjes op de detailpagina los van de kaart', ':root{--kagenda-accent:#ffffff;}.kagenda-pagina:not(.is-activiteit) .kagenda-pagina__zij .kagenda-icoon{color:#cc0000}.kagenda-pagina.is-activiteit .kagenda-pagina__zij .kagenda-icoon{color:#00cc00}', Kleuren::css() );
klopt( 'titel detailpagina leeg: geen regel, dus het thema', array(), $bewaar( array( 'paginatitel' => '', 'activiteit-paginatitel' => '' ) ) );

// Ook als er buiten het formulier om iets fouts in de database staat.
remove_all_filters( 'sanitize_option_' . Kleuren::OPTIE );
update_option( Kleuren::OPTIE, array( 'accent' => '#fff}</style><script>', 'vlak' => array(), 'titel' => '#000000', 'rand-dikte' => '3px;}</style>' ) );
klopt( 'foute waarde in database komt niet in CSS', ':root{--kagenda-titel:#000000;}', Kleuren::css() );

// Standaardkleuren in PHP en CSS gelijk, en elke variabele heeft een instelling.
$css = implode( "\n", array_map( 'file_get_contents', glob( WP_PLUGIN_DIR . '/kerkagenda/*/stijl.css' ) ) );
preg_match_all( '/^\t--kagenda-([a-z-]+): (#[0-9a-f]{6});$/m', $css, $t );
klopt( 'standaarddikte gelijk aan stijl.css', 2, preg_match_all( '/^\t--kagenda-(activiteit-)?rand-dikte: ' . ( new ReflectionClass( Kleuren::class ) )->getConstant( 'DIKTE' ) . 'px;$/m', $css ) );
$velden = array_filter( array_map( static fn( array $v ): string => $v[1], ( new ReflectionMethod( Kleuren::class, 'velden' ) )->invoke( null ) ) );
$gelijk = array_combine( $t[1], $t[2] );
ksort( $gelijk );
ksort( $velden );
klopt( 'standaardkleuren gelijk aan stijl.css', $gelijk, $velden );
klopt( 'icoontjes op de detailpagina volgen standaard de tekst', 0, preg_match( '/\.kagenda-pagina__zij \.kagenda-icoon \{[^}]*color/', $css ) );
klopt( 'kaarttitel heeft zelf een kleur, sterker dan de koppen van een thema', true, str_contains( $css, ".kagenda-kaart .kagenda-kaart__titel {\n\tcolor: var(--kagenda-titel);" ) );
klopt( 'geen vaste kleuren buiten de variabelen', 0, preg_match( '/#[0-9a-f]{3,8}\b|rgba?\(/', preg_replace( '/^\t--kagenda-[a-z-]+: #[0-9a-f]{6};$/m', '', $css ) ) );

ob_start();
wp_set_current_user( get_user_by( 'login', 'redacteur' )->ID );
foreach ( array( 'codes', 'algemeen', 'diensten', 'activiteiten' ) as $_GET['tab'] ) {
	Instellingen::pagina();
}
$html = ob_get_clean();
klopt( 'redacteur ziet 25 kleurvelden en 10 schuiven', array( 25, 10 ), array( substr_count( $html, 'class="kagenda-kleur"' ), substr_count( $html, 'type="range"' ) ) );
$_GET['tab'] = 'codes';
ob_start();
Instellingen::pagina();
klopt( 'tabblad Codes heeft geen kleuren', array( false, false, true ), array( str_contains( $h = ob_get_clean(), 'kagenda-kleur' ), str_contains( $h, '<form' ), str_contains( $h, '[kerkagenda_agenda]' ) ) );

// Overnemen: activiteiten krijgen één keer de kleuren die ze al hadden.
$splits = array( 'accent' => '#1e73be', 'vlak-transparant' => 90, 'kop' => '#112233', 'knop' => '#445566', 'vervallen-vlak' => '#eeeeee' );
klopt( 'kleuren splitsen', $splits + array( 'activiteit-accent' => '#1e73be', 'activiteit-vlak-transparant' => 90 ), Kleuren::splits( $splits ) );
klopt( 'eigen kleur van activiteiten blijft', '#000000', Kleuren::splits( array( 'accent' => '#1e73be', 'activiteit-accent' => '#000000' ) )['activiteit-accent'] );
$start = static function ( string $van, array $kleuren ): array {
	update_option( Kleuren::OPTIE, $kleuren );
	update_option( 'kagenda_versie', $van );
	do_action( 'init' );
	return get_option( Kleuren::OPTIE );
};
klopt( 'update vanaf 1.32.0 neemt over', array( 'accent' => '#1e73be', 'activiteit-accent' => '#1e73be' ), $start( '1.32.0', array( 'accent' => '#1e73be' ) ) );
klopt( 'update vanaf 1.36.0: omschrijving houdt de kleur van de titel, een eigen kleur blijft', array( 'titel' => '#aa0000', 'activiteit-titel' => '#00aa00', 'activiteit-tekst' => '#0000aa', 'tekst' => '#aa0000' ), $start( '1.36.0', array( 'titel' => '#aa0000', 'activiteit-titel' => '#00aa00', 'activiteit-tekst' => '#0000aa' ) ) );
klopt( 'na 1.37.0 verandert de omschrijving niet meer mee', array( 'titel' => '#aa0000' ), $start( '1.37.0.0', array( 'titel' => '#aa0000' ) ) );
klopt( 'latere update laat kleuren met rust', array( 'accent' => '#1e73be' ), $start( '1.33.0.1', array( 'accent' => '#1e73be' ) ) );
do_action( 'deactivate_kerkagenda/kerkagenda.php' );
klopt( 'uit- en aanzetten ook', array( 'accent' => '#1e73be' ), $start( get_option( 'kagenda_versie' ), array( 'accent' => '#1e73be' ) ) );

ob_start();
wp_set_current_user( get_user_by( 'login', 'auteur' )->ID );
Instellingen::pagina();
klopt( 'auteur ziet niets', '', ob_get_clean() );
klaar();
