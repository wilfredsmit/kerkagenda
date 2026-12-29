<?php
/** Tests voor de ronding van de hoeken en de sterkte van de schaduw. Draait in WordPress Playground, zie tests/test.sh. */
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

use Kerkagenda\{Algemeentab, Instellingen, Lichtbak, Vorm};

require '/tests/hulp.php';
do_action( 'admin_init' );
$bewaar = static function ( string $optie, mixed $waarde ): mixed {
	update_option( $optie, $waarde );
	return get_option( $optie );
};

klopt( 'zonder keuze geen extra CSS', '', Vorm::css() );
klopt( 'rechte hoeken', ':root{--kagenda-ronding:0;}', $bewaar( Vorm::RONDING, '0' ) === 0 ? Vorm::css() : 'niet bewaard' );
klopt( 'half rond', ':root{--kagenda-ronding:0.5;}', $bewaar( Vorm::RONDING, '50' ) === 50 ? Vorm::css() : 'niet bewaard' );
klopt( 'begrensd', array( 100, 0, 300, 0 ), array( $bewaar( Vorm::RONDING, '900' ), $bewaar( Vorm::RONDING, '-5' ), $bewaar( Vorm::SCHADUW, '900' ), $bewaar( Vorm::SCHADUW, '-5' ) ) );
klopt( 'recht en geen schaduw', ':root{--kagenda-ronding:0;--kagenda-schaduw-rust:0%;--kagenda-schaduw-zweef:0%;}', Vorm::css() );
$bewaar( Vorm::RONDING, 100 );
$bewaar( Vorm::SCHADUW, 110 );
klopt( 'schaduw 110%', ':root{--kagenda-schaduw-rust:9.9%;--kagenda-schaduw-zweef:17.6%;}', Vorm::css() );
foreach ( array( '', 'x', '5;}</style>', array( '5' ), null ) as $fout_in ) {
	klopt( 'ongeldig, oude waarde blijft: ' . wp_json_encode( $fout_in ), 110, $bewaar( Vorm::SCHADUW, $fout_in ) );
}

// Zo komt het op de website, ook in een taal met een komma in getallen.
remove_all_actions( 'wp_enqueue_scripts' );
wp_styles()->registered['kagenda-stijl']->extra = array();
Vorm::stijl();
klopt( 'achter de stylesheet', array( ':root{--kagenda-schaduw-rust:9.9%;--kagenda-schaduw-zweef:17.6%;}' ), wp_styles()->get_data( 'kagenda-stijl', 'after' ) );

$_GET['tab'] = 'algemeen';
wp_set_current_user( get_user_by( 'login', 'redacteur' )->ID );
ob_start();
Instellingen::pagina();
$html = ob_get_clean();
klopt( 'schuiven met de gekozen waarde', array( 1, 1 ), array( preg_match( '/max="100"[^>]*name="kagenda_ronding" value="100"/', $html ), preg_match( '/max="300"[^>]*name="kagenda_schaduw" value="110"/', $html ) ) );
klopt( 'voorbeeld met een dienst en activiteiten', array( 1, 3, 2 ), array( substr_count( $html, 'id="kagenda-voorbeeld"' ), substr_count( $html, '<li class="kagenda-kaart' ), substr_count( $html, 'is-activiteit' ) ) );

// Buiten het formulier om iets fouts in de database.
remove_all_filters( 'sanitize_option_' . Vorm::RONDING );
remove_all_filters( 'sanitize_option_' . Vorm::SCHADUW );
update_option( Vorm::RONDING, '0}</style><script>' );
update_option( Vorm::SCHADUW, array( 5 ) );
klopt( 'foute waarde in database komt niet in CSS', '', Vorm::css() );

// Standaard in PHP, CSS en JavaScript gelijk; geen vaste ronding of schaduw buiten de variabelen.
$map = WP_PLUGIN_DIR . '/kerkagenda';
$css = implode( "\n", array_map( 'file_get_contents', glob( "$map/*/stijl.css" ) ) );
$js  = file_get_contents( "$map/algemeen/kleuren.js" );
$c   = ( new ReflectionClass( Vorm::class ) )->getConstants();
klopt( 'standaard gelijk aan stijl.css', array( 1, 1, 1 ), array( preg_match( '/^\t--kagenda-ronding: 1;$/m', $css ), preg_match( "/^\t--kagenda-schaduw-rust: {$c['RUST']}%;$/m", $css ), preg_match( "/^\t--kagenda-schaduw-zweef: {$c['ZWEEF']}%;$/m", $css ) ) );
klopt( 'standaard gelijk aan kleuren.js', array( true, true ), array( str_contains( $js, "rust', {$c['RUST']} * deel" ), str_contains( $js, "zweef', {$c['ZWEEF']} * deel" ) ) );
klopt( 'elke ronding volgt de instelling, of is recht', 0, preg_match( '/border-radius: (?!0;|calc\([\d.]+(px|em) \* var\(--kagenda-ronding\)\);)/', $css ) );
klopt( 'elke schaduw volgt de instelling', 0, preg_match( '/box-shadow: (?!.*var\(--kagenda-schaduw-(rust|zweef)\))/', $css ) );
klopt( 'in de lijst van instellingen, dus ook in reservekopie en cache', array( Algemeentab::NAAM, Algemeentab::LOCATIE, Lichtbak::OPTIE, Vorm::RONDING, Vorm::SCHADUW ), array_keys( ( new Algemeentab() )->opties() ) );
klaar();
