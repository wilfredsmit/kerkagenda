<?php
/** Tests voor de detailpagina in een klassiek thema en een blokthema. Draait in WordPress Playground, zie tests/test.sh. */
define( 'WP_ADMIN', true );
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require '/tests/hulp.php';

use DeSchutse\{Activiteiten, Blokken, Detailpagina, Diensten, Tijd};

$dag      = Tijd::nu()->modify( '+2 days' )->format( 'Y-m-d' );
$items    = array(
	bewaar( Diensten::TYPE, array( 'datum' => $dag, 'begintijd' => '10:00', 'thema' => 'Proefthema' ), 'Proefdienst' ),
	bewaar( Activiteiten::TYPE, array( 'datum' => $dag, 'begintijd' => '12:00', 'omschrijving' => 'Proeftekst' ), 'Proefactiviteit' ),
);
$sjabloon = 'baptistengemeente-de-schutse//single-bgds_dienst';
$eigen    = WP_PLUGIN_DIR . '/baptistengemeente-de-schutse/algemeen/detailpagina.php';
$open     = static function ( int $id ): void {
	query_posts( array( 'p' => $id, 'post_type' => get_post_type( $id ) ) );
};

// Via de haken: WordPress laadt header.php en footer.php zelf maar één keer per verzoek.
add_action( 'get_header', static function (): void { echo 'KOP-THEMA'; } );
add_action( 'get_footer', static function (): void { echo 'VOET-THEMA'; } );

$open( $items[0] );
klopt( 'blokthema: bloksjabloon, geen eigen bestand', array( true, true, 'x.php' ), array( wp_is_block_theme(), WP_Block_Templates_Registry::get_instance()->is_registered( $sjabloon ), Detailpagina::sjabloon( 'x.php' ) ) );

// Klassiek thema, met theme.json zoals veel moderne klassieke thema's.
$map = get_theme_root() . '/bgds-klassiek';
wp_mkdir_p( $map );
file_put_contents( "$map/style.css", "/*\nTheme Name: Klassiek\n*/" );
file_put_contents( "$map/theme.json", '{"version":3}' );
file_put_contents( "$map/index.php", '<?php' );
file_put_contents( "$map/header.php", '<html><head><?php wp_head(); ?></head><body>' );
file_put_contents( "$map/footer.php", '<?php wp_footer(); ?></body></html>' );
wp_clean_themes_cache();
switch_theme( 'bgds-klassiek' );
WP_Block_Templates_Registry::get_instance()->unregister( $sjabloon );
Blokken::sjabloon( Diensten::TYPE, 'Dienst', '', '' );
klopt( 'klassiek thema: geen bloksjabloon', array( false, false ), array( wp_is_block_theme(), WP_Block_Templates_Registry::get_instance()->is_registered( $sjabloon ) ) );
klopt( 'eigen sjabloon van thema gaat voor', '/t/single-bgds_dienst.php', Detailpagina::sjabloon( '/t/single-bgds_dienst.php' ) );

foreach ( array( 'Proefthema', 'Proeftekst' ) as $nr => $tekst ) {
	$open( $items[ $nr ] );
	klopt( "$tekst: eigen pagina", $eigen, Detailpagina::sjabloon( '/t/single.php' ) );
	ob_start();
	load_template( $eigen, false );
	$html  = ob_get_clean();
	$plek  = array_map( static fn( string $s ) => strpos( $html, $s ), array( 'KOP-THEMA', 'bgds-pagina__titel', $tekst, 'VOET-THEMA' ) );
	$orde  = $plek;
	sort( $orde );
	klopt( "$tekst: knop Terug naast de titel, zonder script naar de startpagina", array( 1, true ), array( preg_match( '#</h1><a class="bgds-pagina__terug" href="' . preg_quote( home_url( '/' ), '#' ) . '">.*?Terug</a></div>#', $html ), wp_script_is( 'bgds-terug', 'enqueued' ) ) );
	klopt( "$tekst: tussen kop en voet van thema, één titel", array( true, true, 1 ), array( ! in_array( false, $plek, true ), $plek === $orde, substr_count( $html, '<h1' ) ) );
}
query_posts( array( 'post_type' => 'page' ) );
klopt( 'andere pagina ongemoeid', '/t/page.php', Detailpagina::sjabloon( '/t/page.php' ) );
klopt( 'code op andere pagina: geen knop Terug', array( true, false ), array( str_contains( $html = do_shortcode( '[bgds_details id="' . $items[0] . '"]' ), 'bgds-pagina__titel' ), str_contains( $html, 'pagina__terug' ) ) );
klaar();
