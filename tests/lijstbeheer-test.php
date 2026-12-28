<?php
/** Tests voor verwijderen uit de lijsten, de beheerlijst en het aantal databasevragen. Draait in WordPress Playground, zie tests/test.sh. */
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

use DeSchutse\{Activiteiten, Cache, Diensten, Ical, Lijstafbeelding, Tijd, Vakanties};

require '/tests/hulp.php';
$dag = static fn( int $n ): string => Tijd::nu()->modify( "$n days" )->format( 'Y-m-d' );

// Verwijderen.
$velden = array( 'datum' => $dag( 3 ), 'begintijd' => '10:00', 'spreker' => 'ds. A', 'medewerking' => 'Combo', 'locatie' => locatie( 'Grote Kerk', 'Markt 1' ) );
$dienst = bewaar( Diensten::TYPE, $velden, 'Dienst' );
$mag    = static fn(): array => array_map( static fn( string $l ): bool => current_user_can( 'delete_term', get_terms( array( 'taxonomy' => $l, 'hide_empty' => false, 'fields' => 'ids' ) )[0] ), Lijstafbeelding::lijsten() );
klopt( 'in gebruik: niet te verwijderen', array( false, false, false ), $mag() );
wp_trash_post( $dienst );
klopt( 'in de prullenbak: nog steeds niet', array( false, false, false ), $mag() );
wp_delete_post( $dienst, true );
klopt( 'niet meer in gebruik: wel', array( true, true, true ), $mag() );
$ander = wp_insert_term( 'Nieuws', 'category' )['term_id'];
klopt( 'andere lijsten van WordPress ongemoeid', true, current_user_can( 'delete_term', $ander ) );
Cache::na_wijziging();
$geleegd = 0;
add_action( 'bgds_paginacache_legen', static function () use ( &$geleegd ): void { ++$geleegd; } );
foreach ( Lijstafbeelding::lijsten() as $lijst ) {
	$geleegd = 0;
	wp_delete_term( get_terms( array( 'taxonomy' => $lijst, 'hide_empty' => false, 'fields' => 'ids' ) )[0], $lijst );
	Cache::na_wijziging();
	klopt( "cache leeg na verwijderen: $lijst", 1, $geleegd );
}
wp_delete_term( $ander, 'category' );
Cache::na_wijziging();
klopt( 'niet bij een gewone categorie', 1, $geleegd );

// Beheerlijst.
foreach ( array( Diensten::TYPE, Activiteiten::TYPE, Vakanties::TYPE ) as $type ) {
	klopt( "$type: geen snel bewerken en datumfilter", array( false, true ), array( apply_filters( 'quick_edit_enabled_for_post_type', true, $type ), apply_filters( 'disable_months_dropdown', false, $type ) ) );
}
klopt( 'berichten en pagina\'s houden beide', array( true, false ), array( apply_filters( 'quick_edit_enabled_for_post_type', true, 'page' ), apply_filters( 'disable_months_dropdown', false, 'post' ) ) );

// Databasevragen: niet meer bij meer items.
$foto = static function ( int $n ): int {
	$id = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => "Foto $n", 'post_status' => 'inherit' ), "foto-$n.png" );
	wp_update_attachment_metadata( $id, array( 'width' => 800, 'height' => 600, 'file' => "foto-$n.png", 'sizes' => array() ) );
	return $id;
};
$maak = static function ( int $van, int $tot ) use ( $dag, $foto ): void {
	for ( $i = $van; $i < $tot; $i++ ) {
		$plek = locatie( "Kerk $i", "Straat $i" );
		set_post_thumbnail( bewaar( Diensten::TYPE, array( 'datum' => $dag( $i + 1 ), 'begintijd' => '10:00', 'spreker' => "ds. $i", 'medewerking' => "Koor $i", 'locatie' => $plek, 'livestream' => '1' ), "Dienst $i" ), $foto( $i ) );
		set_post_thumbnail( bewaar( Activiteiten::TYPE, array( 'herhaling' => $i % 2 ? 'week' : '', 'datum' => $dag( $i + 1 ), 'begintijd' => '19:00', 'locatie' => $plek ), "Kring $i" ), $foto( 100 + $i ) );
		bewaar( Vakanties::TYPE, array( 'begindatum' => $dag( 100 + $i ), 'einddatum' => $dag( 100 + $i ) ), "Vrij $i" );
	}
};
$tel = static function () use ( $dag ): array {
	$aantallen = array();
	foreach ( array(
		'overzicht'          => static fn() => do_shortcode( '[bgds_overzicht aantal="50"]' ),
		'agenda'             => static fn() => do_shortcode( '[bgds_agenda]' ),
		'diensten'           => static fn() => do_shortcode( '[bgds_diensten aantal="50"]' ),
		'activiteiten'       => static fn() => do_shortcode( '[bgds_activiteiten aantal="50"]' ),
		'vakanties'          => static fn() => do_shortcode( '[bgds_vakanties aantal="50"]' ),
		'agenda-app'         => static fn() => Ical::kalender( 'alles' ),
		'tabblad Verlopen'   => static fn() => ( new ReflectionMethod( Activiteiten::class, 'verlopen' ) )->invoke( new Activiteiten() ),
	) as $naam => $toon ) {
		wp_cache_flush();
		$voor = $GLOBALS['wpdb']->num_queries;
		$toon();
		$aantallen[ $naam ] = $GLOBALS['wpdb']->num_queries - $voor;
	}
	return $aantallen;
};
$maak( 0, 6 );
$weinig = $tel();
$maak( 6, 24 );
$veel = $tel();
foreach ( $veel as $naam => $aantal ) {
	klopt( "$naam: $aantal databasevragen bij 24 items, {$weinig[ $naam ]} bij 6", true, $aantal <= $weinig[ $naam ] + 3 && $aantal <= 40 );
}
klaar();
