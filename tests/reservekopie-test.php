<?php
/** Tests voor exporteren, importeren en alles verwijderen. Draait in WordPress Playground, zie tests/test.sh. */
define( 'WP_ADMIN', true );
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once __DIR__ . '/hulp.php';

use Kerkagenda\{Algemeentab, Dienstentab, Kleuren, Lijstafbeelding, Locaties, Medewerking, Reservekopie, Reservekopiescherm, Sprekers};

do_action( 'admin_init' );
wp_set_current_user( 1 );
Reservekopie::wis();

/** Alles van Kerkagenda in de database, los van de nummers van lijsten en afbeeldingen. */
function alles(): array {
	global $wpdb;
	$items = array();
	foreach ( $wpdb->get_results( "SELECT ID, post_type, post_title, post_name, post_status, post_password, post_date FROM $wpdb->posts WHERE post_type LIKE 'kagenda\\_%' AND post_status NOT IN ('trash','auto-draft') ORDER BY ID" ) as $p ) {
		$meta = array_map( static fn( array $w ) => maybe_unserialize( $w[0] ), array_filter( get_post_meta( $p->ID ), static fn( string $s ): bool => str_starts_with( $s, '_kagenda' ), ARRAY_FILTER_USE_KEY ) );
		ksort( $meta );
		$beeld   = get_post_thumbnail_id( $p->ID );
		$items[] = array( (array) $p, $meta, Sprekers::van( $p->ID ), Medewerking::van( $p->ID ), Locaties::volledig( $p->ID ), $beeld ? sha1_file( get_attached_file( $beeld ) ) . get_post_meta( $beeld, '_wp_attachment_image_alt', true ) : '' );
	}
	$opties = array();
	foreach ( array( 'kagenda_locatie', 'kagenda_kleuren', 'kagenda_livestream_url', 'kagenda_dienst_begintijd', 'kagenda_dienst_duur', 'kagenda_activiteit_duur' ) as $o ) {
		$opties[ $o ] = get_option( $o, 'leeg' );
	}
	return array( 'items' => $items, 'sprekers' => Sprekers::namen(), 'medewerking' => Medewerking::namen(), 'locaties' => Locaties::namen(), 'beelden' => beelden(), 'opties' => $opties );
}
/** Naam => kenmerk van de afbeelding bij een spreker, medewerking of locatie. */
function beelden(): array {
	$beelden = array();
	foreach ( get_terms( array( 'taxonomy' => Lijstafbeelding::lijsten(), 'hide_empty' => false ) ) as $t ) {
		$nummer = Lijstafbeelding::nummer( $t->term_id );
		if ( $nummer ) {
			$beelden[ $t->taxonomy . $t->name ] = sha1_file( get_attached_file( $nummer ) );
		}
	}
	ksort( $beelden );
	return $beelden;
}
$melding = static function ( callable $f ): string {
	try {
		$f();
	} catch ( RuntimeException $e ) {
		return $e->getMessage();
	}
	return '';
};
$mis  = static function ( string $pad ) use ( $melding ): string {
	return $melding( static fn() => Reservekopie::importeer( $pad, true ) );
};
/** Zip met eigen inhoud. */
$maak = static function ( array $bestanden ): string {
	$pad = wp_tempnam( 'proef' );
	$zip = new ZipArchive();
	$zip->open( $pad, ZipArchive::CREATE | ZipArchive::OVERWRITE );
	foreach ( $bestanden as $naam => $inhoud ) {
		$zip->addFromString( $naam, is_array( $inhoud ) ? wp_json_encode( $inhoud ) : $inhoud );
	}
	$zip->close();
	return $pad;
};
$json = static function ( string $pad ): array {
	$zip = new ZipArchive();
	$zip->open( $pad );
	return array( json_decode( $zip->getFromName( 'kerkagenda.json' ), true ), array_map( static fn( int $i ): string => $zip->getNameIndex( $i ), range( 0, $zip->numFiles - 1 ) ) );
};

// Vullen.
$png    = base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' );
$upload = wp_upload_bits( 'kerk foto.png', null, $png );
$foto   = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'Kerk & toren', 'post_status' => 'inherit' ), $upload['file'] );
update_post_meta( $foto, '_wp_attachment_image_alt', 'De "kerk"' );
update_option( 'kagenda_locatie', "Voorbeeldkerk\nKerkstraat 1" );
update_option( 'kagenda_dienst_duur', 80 );
update_option( 'kagenda_kleuren', array( 'accent' => '#123456', 'kaart-transparant' => 20 ) );
locatie( 'Grote Kerk & zaal', "Markt 1\nVoorbeeldstad" );
wp_insert_term( 'ds. Nooit Gebruikt', Sprekers::TAXONOMIE );
wp_insert_term( 'Orgel & fluit', Medewerking::TAXONOMIE );
$d1 = bewaar( 'kagenda_dienst', array( 'datum' => '2027-03-28', 'begintijd' => '10:00', 'spreker' => "ds. O'Neill & zn.", 'thema' => 'Hoop \\ "troost" é', 'medewerking' => "Combo 'Hoop' & zn.", 'bijzonderheden' => "<b>Avondmaal</b>\n<i>Koffie</i>", 'locatie' => 'Grote Kerk & zaal', 'livestream' => '1', 'video' => 'https://youtu.be/dQw4w9WgXcQ' ), "Doop & 'feest' \"é\"" );
set_post_thumbnail( $d1, $foto );
$d2 = bewaar( 'kagenda_dienst', array( 'datum' => '2026-01-04', 'begintijd' => '10:00', 'eindtijd' => '11:30' ), 'Voorbij' );
wp_update_post( array( 'ID' => $d2, 'post_name' => 'eigen-adres', 'post_password' => 'geheim' ) );
bewaar( 'kagenda_dienst', array( 'datum' => '2027-04-04', 'begintijd' => '10:00' ), 'Dubbel' );
bewaar( 'kagenda_dienst', array( 'datum' => '2027-04-04', 'begintijd' => '10:00' ), 'Dubbel' );
$a1 = bewaar( 'kagenda_activiteit', array( 'herhaling' => 'week', 'datum' => '2027-01-06', 'begintijd' => '19:30', 'eindtijd' => '21:00', 'einddatum' => '2027-06-30', 'locatie' => 'Zaal 2', 'omschrijving' => 'Welkom & tot dan', 'vakantiestop' => '1', 'uitzonderingen' => array( array( 'datum' => '2027-01-13', 'wat' => 'vervalt' ), array( 'datum' => '2027-01-20', 'wat' => 'verplaatst', 'nieuwe_datum' => '2027-01-21', 'nieuwe_begintijd' => '20:00', 'nieuwe_eindtijd' => '22:00' ) ) ), 'Bidstond' );
set_post_thumbnail( $a1, $foto );
bewaar( 'kagenda_vakantie', array( 'begindatum' => '2027-05-01', 'einddatum' => '2027-05-09' ), 'Meivakantie' );
$png2  = $png . 'x';
$foto2 = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'Koor', 'post_status' => 'inherit' ), wp_upload_bits( 'koor.png', null, $png2 )['file'] );
foreach ( array( 'kagenda_spreker' => $foto, 'kagenda_locatie' => $foto, 'kagenda_medewerking' => $foto2 ) as $lijst => $nummer ) {
	update_term_meta( get_the_terms( $d1, $lijst )[0]->term_id, Lijstafbeelding::META, $nummer );
}
wp_set_current_user( 1 );
wp_insert_post( array( 'post_type' => 'kagenda_dienst', 'post_status' => 'draft', 'post_title' => 'Nog zonder datum' ) );
$prive = bewaar( 'kagenda_activiteit', array( 'datum' => '2027-02-02', 'begintijd' => '09:00' ), 'Privé' );
wp_update_post( array( 'ID' => $prive, 'post_status' => 'private' ) );
wp_trash_post( bewaar( 'kagenda_dienst', array( 'datum' => '2027-02-07', 'begintijd' => '10:00' ), 'Prullenbak' ) );
wp_set_current_user( 1 );
$pagina = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Gewone pagina' ) );
$voor   = alles();
$ical   = Kerkagenda\Ical::kalender( 'alles' );

// Exporteren.
$pad = wp_tempnam( 'kopie' );
Reservekopie::exporteer( $pad );
list( $inhoud, $namen ) = $json( $pad );
klopt( 'export: items zonder prullenbak', 8, count( $inhoud['items'] ) );
klopt( 'export: drie afbeeldingen bij de lijsten', 3, count( $voor['beelden'] ) );
klopt( 'export: elke afbeelding één keer', array( 'afbeeldingen/' . $foto . '-kerk-foto.png', 'afbeeldingen/' . $foto2 . '-koor.png', 'kerkagenda.json' ), $namen );
klopt( 'export: niets over gebruikers of de website', false, str_contains( wp_json_encode( $inhoud ), 'admin' ) || str_contains( wp_json_encode( $inhoud ), wp_parse_url( home_url(), PHP_URL_HOST ) ) );
$zonder = wp_tempnam( 'kopie' );
Reservekopie::exporteer( $zonder, false );
klopt( 'export zonder afbeeldingen', array( 'kerkagenda.json' ), $json( $zonder )[1] );

// Importeren naast wat er al staat verandert niets.
$leeg = array( 'versie' => Kerkagenda\VERSIE, 'toegevoegd' => 0, 'bestond' => 8, 'mislukt' => array(), 'locaties' => array(), 'afbeeldingen' => 0 );
klopt( 'opnieuw importeren: alles stond er al', $leeg, Reservekopie::importeer( $pad, true ) );
klopt( 'opnieuw importeren: niets veranderd', $voor, alles() );

// Wissen.
klopt( 'aantallen voor de waarschuwing', array( 1, 6, 2, 2, 2, 2 ), array_values( Reservekopie::aantallen() ) );
Reservekopie::wis();
$na = alles();
klopt( 'gewist: items en lijsten', array( array(), array(), array(), array() ), array( $na['items'], $na['sprekers'], $na['medewerking'], $na['locaties'] ) );
klopt( 'gewist: instellingen', array( 'leeg' ), array_values( array_unique( $na['opties'] ) ) );
klopt( 'gewist: ook prullenbak en velden', array( '0', '0' ), array( $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->posts WHERE post_type LIKE 'kagenda\\_%'" ), $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->postmeta m LEFT JOIN $wpdb->posts p ON p.ID=m.post_id WHERE m.meta_key LIKE '\\_kagenda%' AND p.ID IS NULL" ) ) );
klopt( 'pagina en afbeelding blijven', array( 'publish', true ), array( get_post_status( $pagina ), is_file( get_attached_file( $foto ) ) ) );
klopt( 'standaardwaarden terug', array( '', 75 ), array( Algemeentab::locatie(), Dienstentab::duur() ) );

// Terugzetten: alles precies gelijk, ook nummers en webadressen.
klopt( 'terugzetten', array( 'versie' => Kerkagenda\VERSIE, 'toegevoegd' => 8, 'bestond' => 0 ) + $leeg, Reservekopie::importeer( $pad, true ) );
klopt( 'terug zoals het was', $voor, alles() );
klopt( 'agenda-abonnement gelijk', preg_replace( '/^(DTSTAMP|LAST-MODIFIED|SEQUENCE).*$/m', '', $ical ), preg_replace( '/^(DTSTAMP|LAST-MODIFIED|SEQUENCE).*$/m', '', Kerkagenda\Ical::kalender( 'alles' ) ) );
klopt( 'afbeelding hergebruikt', $foto, get_post_thumbnail_id( $d1 ) );

// Naar een andere website: afbeelding ontbreekt daar, en het nummer is bezet.
Reservekopie::wis();
wp_delete_attachment( $foto, true );
wp_delete_attachment( $foto2, true );
wp_insert_post( array( 'import_id' => $d1, 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Bezet' ) );
$zonder_beeld = Reservekopie::importeer( $zonder, false );
klopt( 'zonder afbeeldingen: gemeld', array( 8, 2 ), array( $zonder_beeld['toegevoegd'], $zonder_beeld['afbeeldingen'] ) );
klopt( 'zonder instellingen', '', Algemeentab::locatie() );
Reservekopie::wis();
klopt( 'met afbeeldingen', array( 'versie' => Kerkagenda\VERSIE, 'toegevoegd' => 8, 'bestond' => 0 ) + $leeg, Reservekopie::importeer( $pad, true ) );
$nieuw = alles();
klopt( 'bezet nummer niet overschreven', 'Bezet', get_the_title( $d1 ) );
$zonder_id = static function ( array $a ): array {
	foreach ( $a['items'] as &$i ) {
		unset( $i[0]['ID'] );
	}
	unset( $i );
	usort( $a['items'], static fn( array $x, array $y ): int => $x[0] <=> $y[0] );
	return $a;
};
klopt( 'verder alles gelijk', $zonder_id( $voor ), $zonder_id( $nieuw ) );
$tel = static fn(): int => count( get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => -1 ) ) );
$had = $tel();
Reservekopie::wis();
Reservekopie::importeer( $pad, true );
klopt( 'afbeelding komt er niet dubbel in', $had, $tel() );

// Aanvullen: alleen wat ontbreekt; een bestaand adres blijft.
$dienst = get_posts( array( 'post_type' => 'kagenda_dienst', 'name' => 'eigen-adres', 'post_status' => 'any' ) )[0]->ID;
wp_delete_post( $dienst, true );
$plek = get_term_by( 'name', 'Grote Kerk &amp; zaal', Locaties::TAXONOMIE ) ?: get_term_by( 'name', 'Grote Kerk & zaal', Locaties::TAXONOMIE );
update_term_meta( $plek->term_id, Locaties::ADRES, 'Ander adres 9' );
delete_term_meta( $plek->term_id, Lijstafbeelding::META );
$r = Reservekopie::importeer( $pad, true );
klopt( 'ontbrekende afbeelding bij een locatie aangevuld', true, Lijstafbeelding::nummer( $plek->term_id ) > 0 );
klopt( 'alleen het ontbrekende', array( 1, 7, array( 'Grote Kerk & zaal' ) ), array( $r['toegevoegd'], $r['bestond'], $r['locaties'] ) );
klopt( 'bestaand adres blijft', 'Ander adres 9', get_term_meta( $plek->term_id, Locaties::ADRES, true ) );

// Verkeerde bestanden veranderen niets.
$voor = alles();
$tekst = wp_tempnam( 'tekst' );
file_put_contents( $tekst, 'geen zip' );
klopt( 'geen zip', true, str_contains( $mis( $tekst ), 'geen zip-bestand' ) );
klopt( 'andere zip', true, str_contains( $mis( $maak( array( 'iets.txt' => 'x' ) ) ), 'geen reservekopie' ) );
klopt( 'kapotte gegevens', true, str_contains( $mis( $maak( array( 'kerkagenda.json' => '{"formaat":' ) ) ), 'geen reservekopie' ) );
$met = static fn( mixed $versie, mixed $opzet = 5 ): string => $mis( $maak( array( 'kerkagenda.json' => array( 'formaat' => 'kerkagenda', 'versie' => $opzet, 'kerkagenda' => $versie, 'items' => array( array( 'type' => 'kagenda_dienst', 'titel' => 'Nieuw', 'velden' => array() ) ) ) ) ) );
klopt( 'export noemt de versie', array( 5, Kerkagenda\VERSIE ), array( $inhoud['versie'], $inhoud['kerkagenda'] ) );
foreach ( array( '99.0.0', preg_replace( '/\d+$/', '99', Kerkagenda\VERSIE ) ) as $nieuwer ) {
	$tekst = $met( $nieuwer );
	klopt( "nieuwere versie $nieuwer geweigerd, met beide nummers", array( true, true ), array( str_contains( $tekst, "Kerkagenda $nieuwer," ), str_contains( $tekst, 'oudere versie ' . Kerkagenda\VERSIE ) ) );
}
klopt( 'nieuwere opzet geweigerd', true, str_contains( $met( Kerkagenda\VERSIE, 6 ), 'nieuwere' ) );
foreach ( array( null, '', 'x', '1', 1.28, array( '1.28.0' ), "1.28.0\n", '1.28.0<b>' ) as $onjuist ) {
	klopt( 'geen geldig versienummer', true, str_contains( $met( $onjuist ), 'geen geldig versienummer' ) );
}
klopt( 'na fouten niets veranderd', $voor, alles() );

// Een bestand uit een oudere versie wordt omgezet.
$oud = static fn( int $opzet, string $versie ): array => Reservekopie::importeer( $maak( array( 'kerkagenda.json' => array( 'formaat' => 'kerkagenda', 'versie' => $opzet, 'kerkagenda' => $versie, 'items' => array( array( 'type' => 'kagenda_dienst', 'titel' => "Opzet $opzet", 'status' => 'publish', 'velden' => array( 'datum' => '2028-03-05', 'begintijd' => '10:00', 'bijzonderheden' => "Medewerking: Combo\n\nWelkom" ) ) ) ) ) ), false );
$r   = $oud( 1, '1.28.0' );
klopt( 'oudere versie toegestaan', array( '1.28.0', 1 ), array( $r['versie'], $r['toegevoegd'] ) );
$oud( 2, Kerkagenda\VERSIE );
$velden = static function ( string $titel ): array {
	$g = Kerkagenda\Diensten::gegevens( get_posts( array( 'post_type' => 'kagenda_dienst', 'title' => $titel ) )[0]->ID );
	return array( $g['medewerking'], $g['bijzonderheden'] );
};
foreach ( array( 2 => array( 'accent' => '#123456', 'activiteit-accent' => '#123456' ), 3 => array( 'accent' => '#123456' ) ) as $opzet => $kleuren ) {
	Reservekopie::importeer( $maak( array( 'kerkagenda.json' => array( 'formaat' => 'kerkagenda', 'versie' => $opzet, 'kerkagenda' => '1.32.0', 'instellingen' => array( 'kagenda_kleuren' => array( 'accent' => '#123456' ) ), 'items' => array() ) ) ), true );
	klopt( "opzet $opzet: kleuren van activiteiten", $kleuren, get_option( 'kagenda_kleuren' ) );
}
foreach ( array( 3 => array( 'titel' => '#aa0000', 'tekst' => '#aa0000' ), 4 => array( 'titel' => '#aa0000' ) ) as $opzet => $kleuren ) {
	Reservekopie::importeer( $maak( array( 'kerkagenda.json' => array( 'formaat' => 'kerkagenda', 'versie' => $opzet, 'kerkagenda' => '1.36.0', 'instellingen' => array( 'kagenda_kleuren' => array( 'titel' => '#aa0000' ) ), 'items' => array() ) ) ), true );
	klopt( "opzet $opzet: kleur van de omschrijving", $kleuren, get_option( 'kagenda_kleuren' ) );
}
klopt( 'oude opzet: medewerking naar het eigen veld', array( 'Combo', 'Welkom' ), $velden( 'Opzet 1' ) );
klopt( 'nieuwe opzet: tekst blijft zoals die is', array( '', "Medewerking: Combo\n\nWelkom" ), $velden( 'Opzet 2' ) );

// Kwaadaardige of kapotte inhoud.
$php = '<?php echo 1;';
$svg = '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>';
$item = static fn( array $x ): array => $x + array( 'type' => 'kagenda_dienst', 'titel' => 'X', 'status' => 'publish', 'velden' => array( 'datum' => '2028-01-02', 'begintijd' => '10:00' ) );
$r = Reservekopie::importeer(
	$maak(
		array(
			'kerkagenda.json'            => array(
				'formaat'      => 'kerkagenda',
				'versie'       => 1,
				'kerkagenda'   => '1.28.0',
				'instellingen' => array( 'kagenda_dienst_duur' => 'x', 'kagenda_kleuren' => array( 'accent' => 'red;}body{' ), 'kagenda_livestream_url' => 'javascript:alert(1)', 'siteurl' => 'https://ander.test', 'users_can_register' => 1 ),
				'sprekers'     => array( '<script>alert(1)</script>ds. Q', array( 1 ), '' ),
				'locaties'     => array( 'x', array( 'naam' => array() ), array( 'naam' => 'Plek <b>1</b>', 'adres' => '<script>x</script>Straat' ) ),
				'lijstbeelden' => array( 'x', array( 'lijst' => 'category', 'naam' => 'Uncategorized', 'afbeelding' => 1 ), array( 'lijst' => 'kagenda_locatie', 'naam' => 'x', 'afbeelding' => 'x' ), array( 'lijst' => 'kagenda_locatie', 'naam' => 'Plek 1', 'afbeelding' => 1 ), array( 'lijst' => array(), 'naam' => array() ) ),
				'items'        => array(
					'tekst',
					$item( array( 'type' => 'post', 'titel' => 'Bericht' ) ),
					$item( array( 'type' => array(), 'titel' => 'Y' ) ),
					$item( array( 'titel' => 'Foute datum', 'velden' => array( 'datum' => '2028-02-31', 'begintijd' => '10:00' ) ) ),
					$item( array( 'titel' => 'Geen velden', 'velden' => 'x' ) ),
					$item( array( 'titel' => '<script>alert(1)</script>Scherp', 'afbeelding' => 1, 'gemaakt' => 'gisteren', 'id' => 'x', 'adres' => '../../x', 'velden' => array( 'datum' => '2028-01-02', 'begintijd' => '10:00', 'thema' => '<img src=x onerror=alert(1)>Thema', 'extra' => 'x' ) ) ),
					$item( array( 'titel' => 'Svg', 'afbeelding' => 2 ) ),
					$item( array( 'titel' => 'Pad', 'afbeelding' => 3 ) ),
				),
				'afbeeldingen' => array(
					1 => array( 'kenmerk' => sha1( $php ), 'naam' => '1-x.php', 'pad' => '../../wp-config.php' ),
					2 => array( 'kenmerk' => sha1( $svg ), 'naam' => '2-x.svg' ),
					3 => array( 'kenmerk' => sha1( $php ), 'naam' => '3-x.png' ),
				),
			),
			'afbeeldingen/1-x.php'       => $php,
			'afbeeldingen/2-x.svg'       => $svg,
			'afbeeldingen/3-x.png'       => $php,
		)
	),
	true
);
klopt( 'alleen geldige items', array( 3, array( 'Foute datum', 'Geen velden' ), 3 ), array( $r['toegevoegd'], $r['mislukt'], $r['afbeeldingen'] ) );
klopt( 'geen onjuiste afbeelding bij een locatie', false, metadata_exists( 'term', (int) term_exists( 'Plek 1', Locaties::TAXONOMIE )['term_id'], Lijstafbeelding::META ) );
klopt( 'geen berichten gemaakt', array(), get_posts( array( 'title' => 'Bericht', 'post_status' => 'any' ) ) );
$scherp = get_posts( array( 'post_type' => 'kagenda_dienst', 'title' => 'Scherp', 'post_status' => 'any' ) )[0];
klopt( 'zonder opmaak', 'Thema', get_post_meta( $scherp->ID, '_kagenda_thema', true ) );
klopt( 'andere instellingen ongemoeid', array( false, '0' ), array( 'https://ander.test' === get_option( 'siteurl' ), (string) get_option( 'users_can_register' ) ) );
klopt( 'foute instellingen geweigerd', array( false, false, true ), array( str_contains( Kleuren::css(), 'body' ), str_contains( Dienstentab::livestream(), 'javascript' ), Dienstentab::duur() >= 5 ) );
klopt( 'geen verdachte bestanden', array(), array_values( preg_grep( '/x\.(php|svg)$/', array_map( 'get_attached_file', get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'numberposts' => -1, 'fields' => 'ids' ) ) ) ) ) );

// Scherm: rechten, nonce en het woord.
$scherm = new Reservekopiescherm();
$toon   = static function () use ( $scherm ): string {
	ob_start();
	$scherm->pagina();
	return ob_get_clean();
};
add_filter( 'wp_die_handler', static fn() => static function ( $m ) { throw new LogicException( 'gestopt' ); } );
$doe = static function ( array $post ) use ( $scherm ): string {
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST    = $post;
	$_REQUEST = $post;
	try {
		$scherm->verwerk();
		return 'klaar';
	} catch ( LogicException $e ) {
		return $e->getMessage();
	} finally {
		$_POST = $_REQUEST = array();
		$_SERVER['REQUEST_METHOD'] = 'GET';
	}
};
$voor  = alles();
$nonce = static fn( string $actie ): string => wp_create_nonce( Reservekopiescherm::PAGINA . '_' . $actie );
klopt( 'drie onderdelen', array( true, true, true ), array( str_contains( $toon(), 'value="exporteren"' ), str_contains( $toon(), 'value="importeren"' ), str_contains( $toon(), 'stap=verwijderen' ) ) );
$_GET['stap'] = 'verwijderen';
klopt( 'waarschuwing met aantallen en woord', array( true, true ), array( str_contains( $toon(), 'niet terug te draaien' ), str_contains( $toon(), '<strong>VERWIJDEREN</strong>' ) ) );
klopt( 'zonder nonce', 'gestopt', $doe( array( 'kagenda_actie' => 'verwijderen', 'kagenda_woord' => 'VERWIJDEREN' ) ) );
klopt( 'nonce van een andere actie', 'gestopt', $doe( array( 'kagenda_actie' => 'verwijderen', 'kagenda_woord' => 'VERWIJDEREN', '_wpnonce' => $nonce( 'exporteren' ) ) ) );
foreach ( array( '', 'verwijderen', 'JA', array( 'VERWIJDEREN' ) ) as $woord ) {
	$doe( array( 'kagenda_actie' => 'verwijderen', 'kagenda_woord' => $woord, '_wpnonce' => $nonce( 'verwijderen' ) ) );
	klopt( 'verkeerd woord: melding', true, str_contains( $toon(), 'Er is niets verwijderd' ) );
}
$doe( array( 'kagenda_actie' => 'importeren', '_wpnonce' => $nonce( 'importeren' ) ) );
klopt( 'zonder bestand', true, str_contains( $toon(), 'Kies eerst een reservekopie' ) );
wp_set_current_user( get_user_by( 'login', 'redacteur' )->ID );
klopt( 'redacteur mag niets', array( 'gestopt', '' ), array( $doe( array( 'kagenda_actie' => 'verwijderen', 'kagenda_woord' => 'VERWIJDEREN', '_wpnonce' => $nonce( 'verwijderen' ) ) ), $toon() ) );
klopt( 'na al deze pogingen staat alles er nog', $voor, alles() );
klaar();
