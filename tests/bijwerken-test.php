<?php
/**
 * Tests voor bijwerken via GitHub, met nagemaakte antwoorden. Draait in WordPress Playground, zie tests/test.sh.
 */
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once ABSPATH . 'wp-admin/includes/plugin-install.php';

use Kerkagenda\{Bijwerken, Instellingen};

require '/tests/hulp.php';

const PLUGIN = 'kerkagenda/kerkagenda.php';
const ZIP    = 'https://github.com/wilfredsmit/kerkagenda/releases/download/v9.9.9/kerkagenda.zip';
$github   = array();
$verzoek  = array();
$geleegd  = 0;
add_filter( 'pre_http_request', static function ( $uit, $opties, $adres ) use ( &$github, &$verzoek ) {
	if ( str_contains( $adres, 'api.github.com' ) ) {
		$verzoek = array( $adres, $opties['user-agent'] );
		return $github;
	}
	return array( 'response' => array( 'code' => 200 ), 'body' => '{"plugins":[],"translations":[],"no_update":[]}', 'headers' => array(), 'cookies' => array() );
}, 10, 3 );
add_action( 'kagenda_paginacache_legen', static function () use ( &$geleegd ): void {
	++$geleegd;
} );
function antwoord( mixed $gegevens, int $code = 200 ): array {
	return array( 'response' => array( 'code' => $code ), 'body' => is_string( $gegevens ) ? $gegevens : wp_json_encode( $gegevens ), 'headers' => array(), 'cookies' => array() );
}
function release( string $tag = 'v9.9.9', string $zip = ZIP ): array {
	return array( 'tag_name' => $tag, 'body' => "**Nieuw**\n- `code` <script>alert(1)</script>", 'assets' => array( array( 'browser_download_url' => $zip ) ) );
}
/** Laat WordPress zelf controleren en geeft het aanbod terug. */
function controle( mixed $antwoord ): array {
	$GLOBALS['github'] = $antwoord;
	delete_site_transient( 'update_plugins' );
	wp_update_plugins();
	$t = get_site_transient( 'update_plugins' );
	return array( $t->response[ PLUGIN ]->new_version ?? '', $t->response[ PLUGIN ]->package ?? '', isset( $t->no_update[ PLUGIN ] ) );
}

klopt( 'nieuwere versie wordt aangeboden', array( '9.9.9', ZIP, false ), controle( antwoord( release() ) ) );
$beelden = array( get_site_transient( 'update_plugins' )->response[ PLUGIN ]->icons['svg'] ?? '', plugins_api( 'plugin_information', array( 'slug' => 'kerkagenda' ) )->banners['low'] ?? '' );
foreach ( $beelden as $adres ) {
	$pad = str_replace( plugins_url( '/' ), WP_PLUGIN_DIR . '/', $adres );
	klopt( 'logo en banner: van de eigen website, geldig en zonder script', array( true, true, 0 ), array( str_starts_with( $adres, plugins_url( '/kerkagenda/' ) ), is_file( $pad ) && false !== simplexml_load_file( $pad ), preg_match( '/<script|\son\w+=|href|@import/i', (string) file_get_contents( $pad ) ) ) );
}
klopt( 'verzoek naar GitHub, zonder adres van de website', array( 'https://api.github.com/repos/wilfredsmit/kerkagenda/releases/latest', 'Kerkagenda/' . Kerkagenda\VERSIE ), $verzoek );
$zelfde = 'v' . Kerkagenda\VERSIE;
klopt( 'zelfde versie: bijgewerkt', array( '', '', true ), controle( antwoord( release( $zelfde, str_replace( 'v9.9.9', $zelfde, ZIP ) ) ) ) );
klopt( 'oudere versie wordt niet aangeboden', array( '', '', true ), controle( antwoord( release( 'v1.0.0', str_replace( 'v9.9.9', 'v1.0.0', ZIP ) ) ) ) );
foreach ( array(
	'geen verbinding'       => new WP_Error( 'x', 'x' ),
	'limiet bereikt'        => antwoord( array( 'message' => 'rate limit' ), 403 ),
	'geen JSON'             => antwoord( '<html>' ),
	'zip van andere plek'   => antwoord( release( 'v9.9.9', 'https://voorbeeld.nl/kerkagenda.zip' ) ),
	'zip ontbreekt'         => antwoord( array( 'assets' => array() ) + release() ),
	'vreemde tag'           => antwoord( release( 'v9.9.9/../x' ) ),
	'vreemde gegevens'      => antwoord( array( 'tag_name' => array( 1 ), 'assets' => 'x' ) ),
) as $naam => $geval ) {
	klopt( "$naam: geen aanbod, geen fout", array( '', '', false ), controle( $geval ) );
}
klopt( 'andere plug-in op GitHub blijft ongemoeid', false, Bijwerken::aanbod( false, array(), 'andere/andere.php' ) );

// Venster met details.
$github  = antwoord( release() );
$details = plugins_api( 'plugin_information', array( 'slug' => 'kerkagenda' ) );
klopt( 'details: versie en veilige tekst', array( '9.9.9', true, false ), array( $details->version, str_contains( $details->sections['changelog'], 'code &lt;script&gt;' ), str_contains( $details->sections['changelog'], '<script' ) ) );
$github = antwoord( '', 500 );
klopt( 'details zonder verbinding: nette melding', true, is_wp_error( plugins_api( 'plugin_information', array( 'slug' => 'kerkagenda' ) ) ) );

// Regel op de instellingenpagina.
controle( antwoord( release() ) );
wp_set_current_user( get_user_by( 'login', 'redacteur' )->ID );
klopt( 'redacteur ziet geen updateknop', '', Bijwerken::regel() );
wp_set_current_user( 1 );
$regel = Bijwerken::regel();
klopt( 'beheerder: knop met controlecode', array( true, true, true ), array( str_contains( $regel, 'Bijwerken naar versie 9.9.9' ), str_contains( $regel, 'action=upgrade-plugin' ), str_contains( $regel, '_wpnonce=' ) ) );
ob_start();
Instellingen::pagina();
klopt( 'knop staat op de instellingenpagina', true, str_contains( ob_get_clean(), 'Bijwerken naar versie 9.9.9' ) );
controle( antwoord( '', 500 ) );
klopt( 'geen update: link om te zoeken', true, str_contains( Bijwerken::regel(), 'update-core.php?force-check=1' ) );

// Cache legen bij een nieuwe versie, en alleen dan. Alleen de stap van de plug-in zelf draait hier.
$stap = static function (): void {
	foreach ( $GLOBALS['wp_filter']['init']->callbacks[99] as $haak ) {
		if ( $haak['function'] instanceof Closure && str_contains( ( new ReflectionFunction( $haak['function'] ) )->getFileName(), 'kerkagenda.php' ) ) {
			$haak['function']();
		}
	}
};
$stap();
klopt( 'zelfde versie: cache blijft', 0, $geleegd );
update_option( 'kagenda_versie', '2.0.0' );
// Van 2.0.0 is nog een oud adres van een abonnement bewaard.
update_option( 'rewrite_rules', array( '^kalender/oud\.ics$' => 'index.php?kagenda_ical=alles' ) + (array) get_option( 'rewrite_rules' ) );
$stap();
$stap();
klopt( 'na een update één keer geleegd', array( 1, Kerkagenda\VERSIE ), array( $geleegd, get_option( 'kagenda_versie' ) ) );
$regels = array_keys( (array) get_option( 'rewrite_rules' ) );
klopt( 'na een update alleen de huidige adressen', array( false, 3 ), array( in_array( '^kalender/oud\.ics$', $regels, true ), count( preg_grep( '/^\^kalender/', $regels ) ) ) );
klaar();
