<?php
/** Tests voor de lijst met medewerking. Draait in WordPress Playground, zie tests/test.sh. */
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

use Kerkagenda\{Diensten, Medewerking, Sprekers, Tijd};

require '/tests/hulp.php';
$t    = Medewerking::TAXONOMIE;
$slug = static fn( int $id, string $lijst = Medewerking::TAXONOMIE ): string => get_term( $id, $lijst )->slug;
$wijzig = static function ( int $id, array $velden ) use ( $t, $slug ): string {
	$r = wp_update_term( $id, $t, wp_slash( $velden ) );
	return is_wp_error( $r ) ? $r->get_error_code() : $slug( $id );
};

$koor = wp_insert_term( 'Gospelkoor Één & Al', $t, array( 'slug' => '' ) )['term_id'];
klopt( 'nieuwe naam krijgt een slug', 'gospelkoor-een-al', $slug( $koor ) );
klopt( 'slug loopt mee met de naam', 'combo-noord', $wijzig( $koor, array( 'name' => 'Combo Noord', 'slug' => 'gospelkoor-een-al' ) ) );
klopt( 'zonder wijziging blijft de slug gelijk', 'combo-noord', $wijzig( $koor, array( 'name' => 'Combo Noord', 'slug' => 'combo-noord' ) ) );
klopt( 'eigen slug telt niet', 'combo-noord', $wijzig( $koor, array( 'name' => 'Combo Noord', 'slug' => 'iets-anders' ) ) );
klopt( 'aanhalingsteken en &', 't-koor-co', $wijzig( $koor, array( 'name' => "'t Koor & Co", 'slug' => 'combo-noord' ) ) );
klopt( 'naam blijft goed bewaard', "'t Koor &amp; Co", get_term( $koor, $t )->name );

// Twee namen met dezelfde slug blijven uit elkaar, ook bij nog een keer opslaan.
$ander = wp_insert_term( 'Band', $t )['term_id'];
klopt( 'bezette slug krijgt een nummer', 't-koor-co-2', $wijzig( $ander, array( 'name' => 'T Koor Co!', 'slug' => 'band' ) ) );
klopt( 'nummer blijft gelijk', 't-koor-co-2', $wijzig( $ander, array( 'name' => 'T Koor Co!', 'slug' => 't-koor-co-2' ) ) );
klopt( 'naam zonder letters houdt de oude slug', 't-koor-co-2', $wijzig( $ander, array( 'name' => '!!!', 'slug' => 't-koor-co-2' ) ) );

// De koppeling met diensten blijft, en andere lijsten veranderen niet.
$d = bewaar( Diensten::TYPE, array( 'datum' => Tijd::nu()->modify( '+5 days' )->format( 'Y-m-d' ), 'begintijd' => '10:00', 'medewerking' => 'Jeugdkoor' ), 'Dienst' );
$j = term_exists( 'Jeugdkoor', $t );
$wijzig( (int) $j['term_id'], array( 'name' => 'Jongerenkoor', 'slug' => 'jeugdkoor' ) );
clean_object_term_cache( $d, Diensten::TYPE );
klopt( 'dienst toont de nieuwe naam', 'Jongerenkoor', Medewerking::van( $d ) );
$s = wp_insert_term( 'Jan Voorbeeld', Sprekers::TAXONOMIE )['term_id'];
wp_update_term( $s, Sprekers::TAXONOMIE, array( 'name' => 'Piet Voorbeeld' ) );
klopt( 'ook bij sprekers loopt de slug mee', 'piet-voorbeeld', $slug( $s, Sprekers::TAXONOMIE ) );

// Een oude naam is weer vrij, in alle drie de lijsten.
foreach ( array( 'spreker' => 'kagenda_spreker', 'medewerking' => $t, 'locatie' => 'kagenda_locatie' ) as $veld => $lijst ) {
	$oud = wp_insert_term( 'Oude Naam', $lijst )['term_id'];
	wp_update_term( $oud, $lijst, array( 'name' => 'Andere Naam', 'slug' => 'oude-naam' ) );
	$d2 = bewaar( Diensten::TYPE, array( 'datum' => Tijd::nu()->modify( '+6 days' )->format( 'Y-m-d' ), 'begintijd' => '10:00', $veld => 'Oude Naam' ), 'Dienst' );
	klopt( "$veld: oude naam is een nieuwe naam", 'Oude Naam', get_the_terms( $d2, $lijst )[0]->name );
	klopt( "$veld: geen kolommen slug en beschrijving", array(), array_intersect( array( 'slug', 'description' ), array_keys( apply_filters( "manage_edit-{$lijst}_columns", array( 'cb' => '', 'name' => 'Naam', 'description' => 'B', 'slug' => 'S', 'posts' => 'A' ) ) ) ) );
}
$cat = wp_insert_term( 'Nieuws', 'category' )['term_id'];
wp_update_term( $cat, 'category', array( 'name' => 'Anders' ) );
klopt( 'gewone categorie ongewijzigd', 'nieuws', get_term( $cat )->slug );

foreach ( array( $t . '_add_form_fields' => $t, $t . '_edit_form_fields' => get_term( $koor, $t ) ) as $actie => $waarde ) {
	ob_start();
	do_action( $actie, $waarde, $t );
	klopt( "slug en beschrijving verborgen: $actie", true, str_contains( ob_get_clean(), '.term-slug-wrap,.term-description-wrap' ) );
}
klaar();
