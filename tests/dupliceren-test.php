<?php
/** Tests voor Dupliceren en de groepjes in het formulier. Draait in WordPress Playground, zie tests/test.sh. */
define( 'WP_ADMIN', true );
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

use Kerkagenda\{Activiteiten, Diensten, Locaties, Medewerking, Sprekers, Tijd, Vakanties};

require '/tests/hulp.php';
$dag   = static fn( int $n ): string => Tijd::nu()->modify( "$n days" )->format( 'Y-m-d' );
$d     = new Diensten();
$a     = new Activiteiten();
$meta  = static fn( int $id ): array => array_map( static fn( array $w ) => maybe_unserialize( $w[0] ), array_filter( get_post_meta( $id ), static fn( string $s ): bool => str_starts_with( $s, '_kagenda_' ), ARRAY_FILTER_USE_KEY ) );
$foto  = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'Foto', 'post_status' => 'inherit' ), 'foto.png' );
$velden = array( 'datum' => $dag( 3 ), 'begintijd' => '10:00', 'eindtijd' => '11:30', 'spreker' => 'ds. A & B', 'medewerking' => 'Combo', 'thema' => 'Pad \\ "licht"', 'bijzonderheden' => '<strong>Koffie</strong>', 'locatie' => locatie( 'Grote Kerk', 'Markt 1' ), 'livestream' => '1', 'video' => 'https://youtu.be/dQw4w9WgXcQ' );
$dienst = bewaar( Diensten::TYPE, $velden, 'Ochtend \\ "dienst"' );
wp_update_post( array( 'ID' => $dienst, 'post_password' => 'geheim' ) );
set_post_thumbnail( $dienst, $foto );
$voor  = array( get_post( $dienst, ARRAY_A ), $meta( $dienst ) );
$kopie = $d->dupliceer( get_post( $dienst ) );
$post  = get_post( $kopie );
klopt( 'kopie is een concept zonder wachtwoord en adres', array( 'draft', '', '', $voor[0]['post_title'] ), array( $post->post_status, $post->post_password, $post->post_name, $post->post_title ) );
klopt( 'gegevens gelijk, zonder datum en video', array_diff_key( $voor[1], array_flip( array( '_kagenda_datum', '_kagenda_start', '_kagenda_einde', '_kagenda_video' ) ) ), $meta( $kopie ) );
klopt( 'thema met leestekens', get_post_meta( $dienst, '_kagenda_thema', true ), get_post_meta( $kopie, '_kagenda_thema', true ) );
klopt( 'spreker, medewerking, locatie en afbeelding', array( Sprekers::van( $dienst ), 'Combo', "Grote Kerk\nMarkt 1", $foto ), array( Sprekers::van( $kopie ), Medewerking::van( $kopie ), Locaties::volledig( $kopie ), get_post_thumbnail_id( $kopie ) ) );
clean_post_cache( $dienst );
klopt( 'origineel onveranderd', $voor, array( get_post( $dienst, ARRAY_A ), $meta( $dienst ) ) );
wp_update_post( array( 'ID' => $dienst, 'post_password' => '' ) );
klopt( 'kopie staat niet op de website', 1, count( Diensten::zoek( true, 10 ) ) );
bewaar( Diensten::TYPE, array( 'datum' => '' ) + $velden, 'Kopie', 'redacteur', $kopie );
klopt( 'zonder datum niet te publiceren', 'draft', get_post_status( $kopie ) );
bewaar( Diensten::TYPE, array( 'datum' => $dag( 10 ) ) + $velden, 'Avonddienst', 'redacteur', $kopie );
klopt( 'met datum wel, met eigen adres', array( 'publish', 'avonddienst-' . Tijd::nu()->modify( '10 days' )->format( 'd-m-Y' ), 2 ), array( get_post_status( $kopie ), get_post( $kopie )->post_name, count( Diensten::zoek( true, 10 ) ) ) );

$week = bewaar( Activiteiten::TYPE, array( 'herhaling' => 'week', 'datum' => $dag( 1 ), 'einddatum' => $dag( 30 ), 'begintijd' => '19:00', 'omschrijving' => "Een\nTwee", 'vakantiestop' => '', 'uitzonderingen' => array( array( 'datum' => $dag( 8 ), 'wat' => 'vervalt' ) ) ), 'Kring' );
klopt( 'activiteit: ritme en tekst mee, data niet', array( '_kagenda_herhaling' => 'week', '_kagenda_begintijd' => '19:00', '_kagenda_omschrijving' => "Een\nTwee" ), $meta( $a->dupliceer( get_post( $week ) ) ) );

// Wie, waar en met welke controle.
$vak   = bewaar( Vakanties::TYPE, array( 'begindatum' => $dag( 5 ), 'einddatum' => $dag( 6 ) ), 'Vrij' );
$pag   = wp_insert_post( array( 'post_type' => 'page', 'post_title' => 'Pagina', 'post_status' => 'publish' ) );
$heeft = static fn( int $id ): bool => isset( apply_filters( 'post_row_actions', array( 'edit' => 'x', 'trash' => 'y' ), get_post( $id ) )['kagenda_dupliceren'] );
klopt( 'link bij dienst en activiteit, niet bij vakantie en pagina', array( true, true, false, false ), array_map( $heeft, array( $dienst, $week, $vak, $pag ) ) );
klopt( 'link staat na Bewerken', array( 'edit', 'kagenda_dupliceren', 'trash' ), array_keys( apply_filters( 'post_row_actions', array( 'edit' => 'x', 'trash' => 'y' ), get_post( $dienst ) ) ) );
$knop = static function ( int $id ): int {
	ob_start();
	do_action( 'post_submitbox_misc_actions', get_post( $id ) );
	return substr_count( ob_get_clean(), '>Dupliceren</a>' );
};
klopt( 'knop bij het bewerken, niet bij nieuw', array( 1, 1, 0, 0 ), array_map( $knop, array( $dienst, $week, $vak, get_default_post_to_edit( Diensten::TYPE, true )->ID ) ) );
class Gestopt extends Exception {}
add_filter( 'wp_die_handler', static fn() => static function ( $m, $t = '', $x = array() ) { throw new Gestopt( 'die ' . ( is_array( $x ) ? $x['response'] ?? '' : '' ) ); } );
add_filter( 'wp_redirect', static function ( string $u ) { throw new Gestopt( $u ); } );
$doe = static function ( int $id, string $nonce, string $type = Diensten::TYPE ): string {
	$_GET = $_REQUEST = array( 'post' => (string) $id, '_wpnonce' => $nonce );
	try {
		do_action( "admin_action_kagenda_dupliceren_$type" );
	} catch ( Gestopt $e ) {
		return $e->getMessage();
	} finally {
		$_GET = $_REQUEST = array();
	}
	return 'niets';
};
$aantal = static fn(): int => count( get_posts( array( 'post_type' => array( Diensten::TYPE, Activiteiten::TYPE, 'page' ), 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ) ) );
$n      = static fn( int $id, string $type = Diensten::TYPE ): string => wp_create_nonce( "kagenda_dupliceren_{$type}_$id" );
$begin  = $aantal();
klopt( 'zonder of met verkeerde nonce niets', array( 'die 403', 'die 403' ), array( $doe( $dienst, '' ), $doe( $dienst, $n( $week ) ) ) );
klopt( 'geen ander type, ook niet met nonce', array( 'die 403', 'die 403' ), array( $doe( $pag, $n( $pag ) ), $doe( 999999, $n( 999999 ) ) ) );
wp_set_current_user( get_user_by( 'login', 'auteur' )->ID );
klopt( 'auteur: geen link en geen toegang', array( false, 'die 403', $begin ), array( $heeft( $dienst ), $doe( $dienst, $n( $dienst ) ), $aantal() ) );
wp_set_current_user( get_user_by( 'login', 'redacteur' )->ID );
$naar = $doe( $dienst, $n( $dienst ) );
klopt( 'redacteur komt in de kopie', array( 1, $begin + 1 ), array( preg_match( '#/post\.php\?post=\d+&action=edit&kagenda_dupliceren=1$#', $naar ), $aantal() ) );
wp_trash_post( $week );
klopt( 'niet vanuit de prullenbak', array( false, 'die 403' ), array( $heeft( $week ), $doe( $week, $n( $week, Activiteiten::TYPE ), Activiteiten::TYPE ) ) );

// Groepjes.
$groepen = static function ( $type, int $id ): array {
	ob_start();
	$type->formulier( get_post( $id ) );
	$html = ob_get_clean();
	preg_match_all( '#<h3 class="kagenda-groep"[^>]*>([^<]+)</h3>|name="kagenda\[([a-z]+)\]#', $html, $t, PREG_SET_ORDER );
	klopt( 'tabellen kloppen', substr_count( $html, '<table' ), substr_count( $html, '</table>' ) );
	return array_map( static fn( array $x ): string => $x[2] ?? $x[1], $t );
};
klopt( 'formulier in groepjes', array( 'Wanneer', 'datum', 'begintijd', 'eindtijd', 'Wie', 'spreker', 'medewerking', 'Inhoud', 'thema', 'bijzonderheden', 'Waar', 'locatie', 'Online', 'livestream', 'video' ), $groepen( $d, $dienst ) );
klaar();
