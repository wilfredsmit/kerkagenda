<?php
/** Tests voor het importeren van diensten uit Word. Alle namen zijn verzonnen. Draait in WordPress Playground, zie tests/test.sh. */
define( 'WP_ADMIN', true );
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require '/tests/hulp.php';
update_option( 'kagenda_livestream_url', 'https://www.voorbeeld.nl/live' );

use Kerkagenda\{Dienstimport, Diensten, Rooster, Sprekers, Tijd};

/** Rij van cellen; een cel is tekst (| is een nieuwe alinea) of [tekst, breedte]. */
$rij  = static function ( ...$cellen ): string {
	$xml = '';
	foreach ( $cellen as $cel ) {
		list( $tekst, $breed ) = (array) $cel + array( '', 1 );
		$xml .= '<w:tc><w:tcPr><w:gridSpan w:val="' . $breed . '"/></w:tcPr>';
		foreach ( explode( '|', $tekst ) as $regel ) {
			// Word knipt tekst vaak op in losse stukjes.
			$xml .= '<w:p>' . implode( '', array_map( static fn( $s ) => '<w:r><w:t xml:space="preserve">' . htmlspecialchars( $s, ENT_XML1 ) . '</w:t></w:r>', mb_str_split( $regel, 5 ) ) ) . '</w:p>';
		}
		$xml .= '</w:tc>';
	}
	return "<w:tr>$xml</w:tr>";
};
$docx = static function ( string $inhoud, string $kop = '' ): string {
	$pad = wp_tempnam( 'rooster' );
	$zip = new ZipArchive();
	$zip->open( $pad, ZipArchive::CREATE | ZipArchive::OVERWRITE );
	$zip->addFromString( 'word/document.xml', '<?xml version="1.0"?>' . $kop . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>' . $inhoud . '</w:body></w:document>' );
	$zip->close();
	return $pad;
};
$mis  = static function ( callable $f ): bool {
	try {
		$f();
	} catch ( RuntimeException $e ) {
		return true;
	}
	return false;
};
$scherm = static function ( Dienstimport $import ): string {
	ob_start();
	$import->pagina();
	return ob_get_clean();
};
wp_set_current_user( get_user_by( 'login', 'redacteur' )->ID );
wp_insert_term( 'ds. Bekende Naam', Sprekers::TAXONOMIE );

// Volgend jaar, zodat de datums altijd in de toekomst liggen: 3 zondagen en een donderdag.
$z   = new DateTimeImmutable( 'first sunday of march ' . ( (int) gmdate( 'Y' ) + 1 ) );
$dag = static fn( int $n, string $f = 'd-m-Y' ): string => $z->modify( "+$n days" )->format( $f );
$goed = $docx(
	'<w:p/><w:tbl>'
	. $rij( array( 'Datum', 2 ), "Zondag {$dag(0)}|Avondmaal", "Zondag {$dag(7)}|", "Zondag {$dag(14)}|Uitzenddienst, zangdienst", "Donderdag {$dag(18)}|Witte <Donderdag> & meer", 'Volgt nog' )
	. $rij( array( 'Voorganger', 2 ), 'ds.Timo van ‘t Proef', "DS. bekende\u{a0}naam ", 'x', 'br. Test', '' )
	. $rij( array( 'Medewerking', 2 ), '', 'Combo', '?', '', '' )
	. $rij( array( 'Koster', 2 ), 'Vrijwilliger Een', 'Vrijwilliger Twee', 'Vrijwilliger Drie', '', '' )
	. $rij( 'MMT', 'Video', 'Vrijwilliger Vier', '', '?', 'x', '' )
	. $rij( array( 'Schoolvakantie', 2 ), array( 'Vakantie', 5 ) )
	. '</w:tbl><w:tbl>' . $rij( 'Iets anders', 'Tekst' ) . '</w:tbl>'
);
$r = Rooster::lees( $goed );
klopt( 'datums', array( $dag( 0, 'Y-m-d' ), $dag( 7, 'Y-m-d' ), $dag( 14, 'Y-m-d' ), $dag( 18, 'Y-m-d' ) ), array_column( $r['diensten'], 'datum' ) );
klopt( 'soort dienst', array( 'Avondmaal', '', 'Uitzenddienst, zangdienst', 'Witte <Donderdag> & meer' ), array_column( $r['diensten'], 'soort' ) );
klopt( 'voorganger: spatie na ds., bekende naam, x is leeg', array( 'ds. Timo van ‘t Proef', 'ds. Bekende Naam', '', 'br. Test' ), array_column( $r['diensten'], 'spreker' ) );
klopt( 'medewerking', array( '', 'Combo', '', '' ), array_column( $r['diensten'], 'medewerking' ) );
klopt( 'uitzending alleen uit bij x', array( '1', '1', '1', '' ), array_column( $r['diensten'], 'uitzending' ) );
klopt( 'geen namen van vrijwilligers', false, str_contains( wp_json_encode( $r ), 'Vrijwilliger' ) );
klopt( 'kolom zonder datum gemeld', array( 1, true ), array( count( $r['meldingen'] ), str_contains( $r['meldingen'][0], 'Volgt nog' ) ) );

$r = Rooster::lees( $docx( '<w:tbl>' . $rij( 'Datum', "Maandag {$dag(0)}", 'Zondag 31-02-2027' ) . '</w:tbl>' ) );
klopt( 'verkeerde dag, ongeldige datum en ontbrekende rij gemeld', array( 1, 3 ), array( count( $r['diensten'] ), count( $r['meldingen'] ) ) );

$tekst = wp_tempnam( 'tekst' );
file_put_contents( $tekst, 'geen zip' );
klopt( 'geen Word-bestand', true, $mis( static fn() => Rooster::lees( $tekst ) ) );
klopt( 'Word zonder rooster', true, $mis( static fn() => Rooster::lees( $docx( '<w:p/>' ) ) ) );
klopt( 'kapotte XML', true, $mis( static fn() => Rooster::lees( $docx( '<w:tbl>' ) ) ) );
klopt( 'DOCTYPE geweigerd', true, $mis( static fn() => Rooster::lees( $docx( '<w:tbl>' . $rij( 'Datum', "Zondag {$dag(0)}" ) . '</w:tbl>', '<!DOCTYPE x [<!ENTITY a "b">]>' ) ) ) );

// Controlescherm.
bewaar( Diensten::TYPE, array( 'datum' => $dag( 7, 'Y-m-d' ), 'begintijd' => '10:00', 'spreker' => 'ds. Anders' ), 'Bestaand' );
$import = new Dienstimport();
$import->lees( $goed );
$rijen = ( new ReflectionProperty( $import, 'rijen' ) )->getValue( $import );
$html  = $scherm( $import );
klopt( 'bestaande dienst staat uit', array( '1', '', '1', '1' ), array_column( $rijen, 'mee' ) );
klopt( 'bestaande dienst genoemd', true, str_contains( $html, 'Staat er al:' ) && str_contains( $html, '10:00, Bestaand, ds. Anders' ) );
klopt( 'tijd alleen op zondag ingevuld', array( '10:00', '10:00', '10:00', '' ), array_column( $rijen, 'begintijd' ) );
klopt( 'naam: soort, anders Dienst', array( 'Avondmaal', 'Dienst' ), array_slice( array_column( $rijen, 'titel' ), 0, 2 ) );
klopt( 'uitvoer veilig', array( true, false, false ), array( str_contains( $html, 'Witte &lt;Donderdag&gt; &amp; meer' ), str_contains( $html, '<Donderdag>' ), str_contains( $html, 'Vrijwilliger' ) ) );
$aantal = static fn(): int => count( get_posts( array( 'post_type' => Diensten::TYPE, 'post_status' => 'any', 'posts_per_page' => -1 ) ) );
klopt( 'lezen slaat niets op', 1, $aantal() );

// Opslaan.
$import = new Dienstimport();
klopt( 'zonder tijd: niets opgeslagen', array( null, 1 ), array( $import->importeer( $rijen, true ), $aantal() ) );
klopt( 'fout noemt de dag, invoer blijft staan', array( true, true ), array( str_contains( $scherm( $import ), 'donderdag ' . Tijd::toon( Tijd::lees( $dag( 18, 'Y-m-d' ) . ' 12:00' ), 'j F' ) . ': Vul een geldige begintijd in.' ), str_contains( $scherm( $import ), 'ds. Timo van ‘t Proef' ) ) );
klopt( 'niets aangevinkt', null, ( new Dienstimport() )->importeer( array( array( 'mee' => '' ) + $rijen[0] ), true ) );
klopt( 'rare invoer', array( null, null ), array( ( new Dienstimport() )->importeer( 'x', true ), ( new Dienstimport() )->importeer( array( 'x', array( 'mee' => '1', 'datum' => array( 'x' ) ) ), true ) ) );

$rijen[3]['begintijd'] = '19:30';
$rijen[3]['titel']     = 'Witte Donderdag \\ "avond"';
$bestand = wp_upload_bits( 'proef.png', null, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' ) );
$beeld   = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'Proef', 'post_status' => 'inherit' ), $bestand['file'] );
$tekst   = wp_insert_attachment( array( 'post_mime_type' => 'text/plain', 'post_title' => 'Tekst', 'post_status' => 'inherit' ), 'tekst.txt' );
foreach ( array( 'geen afbeelding' => (string) $tekst, 'onbekend nummer' => '999999', 'geen nummer' => '1 x' ) as $wat => $onjuist ) {
	$import = new Dienstimport();
	klopt( "afbeelding geweigerd: $wat", array( null, 1, true ), array( $import->importeer( array( array( 'afbeelding' => $onjuist ) + $rijen[0] ), true ), $aantal(), str_contains( $scherm( $import ), 'afbeelding bestaat niet meer' ) ) );
}
$rijen[0]['afbeelding'] = (string) $beeld;
$import = new Dienstimport();
$import->importeer( array( array( 'begintijd' => '' ) + $rijen[0] ), true );
klopt( 'afbeelding blijft staan na een fout', true, str_contains( $scherm( $import ), '[afbeelding]" value="' . $beeld . '"><img alt="" src="' ) );
klopt( 'publiceren', array( 'gemaakt' => 3, 'bestond' => 0 ), ( new Dienstimport() )->importeer( $rijen, true ) );
klopt( 'nog een keer: niets dubbel', array( array( 'gemaakt' => 0, 'bestond' => 3 ), 4 ), array( ( new Dienstimport() )->importeer( $rijen, true ), $aantal() ) );
$d = Diensten::op_datum( $dag( 0, 'Y-m-d' ) )[0];
klopt( 'gegevens', array( 'Avondmaal', 'ds. Timo van ‘t Proef', '10:00', '11:15', true ), array( $d['titel'], $d['spreker'], $d['start']->format( 'H:i' ), $d['einde']->format( 'H:i' ), $d['livestream'] ) );
klopt( 'afbeelding alleen bij gekozen dienst', array( $beeld, 0 ), array( get_post_thumbnail_id( $d['id'] ), (int) get_post_thumbnail_id( Diensten::op_datum( $dag( 14, 'Y-m-d' ) )[0]['id'] ) ) );
klopt( 'webadres met datum', array( 'publish', 'avondmaal-' . $dag( 0, 'd-m-Y' ) ), array( get_post_status( $d['id'] ), get_post( $d['id'] )->post_name ) );
$d = Diensten::op_datum( $dag( 18, 'Y-m-d' ) )[0];
klopt( 'avonddienst, titel letterlijk, niet online', array( 'Witte Donderdag \\ "avond"', '19:30', false ), array( get_post( $d['id'] )->post_title, $d['start']->format( 'H:i' ), $d['livestream'] ) );
klopt( 'spreker niet dubbel', 1, count( array_filter( Sprekers::namen(), static fn( $n ) => 0 === strcasecmp( $n, 'ds. bekende naam' ) ) ) );

$rijen[1] = array( 'mee' => '1', 'datum' => $dag( 21, 'Y-m-d' ), 'titel' => '', 'spreker' => '' ) + $rijen[1];
klopt( 'concept', 1, ( new Dienstimport() )->importeer( array( $rijen[1] ), false )['gemaakt'] );
$d = Diensten::op_datum( $dag( 21, 'Y-m-d' ) )[0];
klopt( 'concept: medewerking, lege naam, niet zichtbaar', array( 'draft', 'Dienst', 'Combo', '', false ), array( get_post_status( $d['id'] ), $d['titel'], $d['medewerking'], $d['bijzonderheden'], in_array( $d['id'], array_column( Diensten::zoek( true, 50 ), 'id' ), true ) ) );

wp_set_current_user( get_user_by( 'login', 'auteur' )->ID );
klopt( 'auteur ziet niets', '', $scherm( new Dienstimport() ) );
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST                     = array( 'kagenda_import' => $rijen );
add_filter( 'wp_die_handler', static fn() => static function ( $m ) { throw new RuntimeException( 'gestopt' ); } );
klopt( 'auteur mag niet versturen', true, $mis( static fn() => ( new Dienstimport() )->verwerk() ) );
wp_set_current_user( get_user_by( 'login', 'redacteur' )->ID );
klopt( 'zonder nonce geweigerd', true, $mis( static fn() => ( new Dienstimport() )->verwerk() ) );
klaar();
