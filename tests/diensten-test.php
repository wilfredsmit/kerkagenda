<?php
/**
 * Tests voor Diensten. Draait in WordPress Playground, zie tests/test.sh.
 */
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';

use Kerkagenda\{Algemeentab, Diensten, Dienstentab, Ical, Instellingen, Medewerking, Opmaak, Sprekers, Tijd, Video};

require '/tests/hulp.php';
function dienst( array $velden, string $titel = 'Ochtenddienst', string $gebruiker = 'redacteur', bool $nonce = true, int $id = 0 ): int {
	wp_set_current_user( get_user_by( 'login', $gebruiker )->ID );
	$id    = $id ?: wp_insert_post( array( 'post_type' => Diensten::TYPE, 'post_status' => 'auto-draft', 'post_title' => 'x' ) );
	$leeg  = array_fill_keys( array( 'datum', 'begintijd', 'eindtijd', 'spreker', 'thema', 'bijzonderheden', 'livestream', 'video' ), '' );
	$_POST = wp_slash( array( 'kagenda' => $velden + $leeg, 'kagenda_nonce' => $nonce ? wp_create_nonce( Diensten::TYPE . '_opslaan_' . $id ) : 'fout' ) );
	wp_update_post( array( 'ID' => $id, 'post_status' => 'publish', 'post_title' => $titel ) );
	$_POST = array();
	return $id;
}
foreach ( get_posts( array( 'post_type' => Diensten::TYPE, 'post_status' => 'any', 'numberposts' => -1 ) ) as $p ) {
	wp_delete_post( $p->ID, true );
}
echo 'WordPress ' . get_bloginfo( 'version' ) . ', PHP ' . PHP_VERSION . "\n";

// Datum en tijd; de site-instelling mag niets uitmaken.
update_option( 'timezone_string', 'America/New_York' );
klopt( 'datum 29-02-2027 bestaat niet', false, Tijd::is_datum( '2027-02-29' ) );
klopt( 'tijd 24:00 ongeldig', false, Tijd::is_tijd( '24:00' ) );
klopt( 'wintertijd', '2027-03-27T10:00:00+01:00', Tijd::lees( '2027-03-27 10:00' )->format( 'c' ) );
klopt( 'zomertijd vanaf 28-03-2027', '2027-03-28T10:00:00+02:00', Tijd::lees( '2027-03-28 10:00' )->format( 'c' ) );
klopt( 'wintertijd vanaf 31-10-2027', '2027-10-31T10:00:00+01:00', Tijd::lees( '2027-10-31 10:00' )->format( 'c' ) );
klopt( 'Nederlandse weergave', 'zondag 28 maart 2027 10:00', Tijd::toon( Tijd::lees( '2027-03-28 10:00' ), 'l j F Y H:i' ) );

// Video.
$id = 'dQw4w9WgXcQ';
foreach ( array( "https://www.youtube.com/watch?v=$id", "https://youtu.be/$id?si=abc", "https://www.youtube.com/live/$id?feature=share", "https://m.youtube.com/watch?app=x&v=$id", "youtube.com/embed/$id" ) as $url ) {
	klopt( "link $url", "https://www.youtube.com/watch?v=$id", Video::normaliseer( $url ) );
}
klopt( 'starttijd', "https://www.youtube.com/watch?v=$id&t=3723s", Video::normaliseer( "https://youtu.be/$id?t=1h2m3s" ) );
foreach ( array( 'https://www.youtube.com/@kanaal', "https://youtube.com.evil.test/watch?v=$id", "https://vimeo.com/123", "javascript:alert(1)//youtube.com/watch?v=$id", "https://www.youtube.com/watch?v=$id\"><script>" ) as $url ) {
	klopt( "geweigerd $url", null, Video::normaliseer( $url ) );
}

// Opslaan.
$a = dienst( array( 'datum' => '2027-03-28', 'begintijd' => '10:00', 'spreker' => "ds. O'Neill & zn.", 'thema' => '<script>alert(1)</script>Hoop & "troost"', 'bijzonderheden' => "Avondmaal\nKoffie <b>na</b>", 'video' => "https://youtu.be/$id" ) );
$g = Diensten::gegevens( $a );
klopt( 'gepubliceerd', 'publish', get_post_status( $a ) );
klopt( 'spreker met aanhalingsteken', "ds. O'Neill & zn.", html_entity_decode( $g['spreker'], ENT_QUOTES ) );
dienst( array( 'datum' => '2027-03-28', 'begintijd' => '10:00', 'spreker' => "ds. O'Neill & zn.", 'thema' => '<script>alert(1)</script>Hoop & "troost"', 'bijzonderheden' => "Avondmaal\nKoffie <b>na</b>", 'video' => "https://youtu.be/$id" ), 'Ochtenddienst', 'redacteur', true, $a );
klopt( 'opnieuw opslaan geeft geen dubbele spreker', 1, count( Sprekers::namen() ) );
klopt( 'script verwijderd uit thema', 'Hoop & "troost"', $g['thema'] );
klopt( 'regeleinde bewaard', "Avondmaal\nKoffie <strong>na</strong>", $g['bijzonderheden'] );
klopt( 'standaardduur 75 minuten', '2027-03-28 11:15', $g['einde']->format( Tijd::OPSLAG ) );
klopt( 'lege titel aangevuld', 'Dienst', get_post( dienst( array( 'datum' => '2027-06-06', 'begintijd' => '10:00' ), '' ) )->post_title );

$b = dienst( array( 'datum' => '2027-02-30', 'begintijd' => '10:00' ) );
klopt( 'ongeldige datum wordt concept', 'draft', get_post_status( $b ) );
klopt( 'ongeldige datum niet bewaard', null, Diensten::gegevens( $b ) );
klopt( 'eindtijd voor begintijd geweigerd', 'draft', get_post_status( dienst( array( 'datum' => '2027-04-04', 'begintijd' => '10:00', 'eindtijd' => '09:00' ) ) ) );
dienst( array( 'datum' => 'x', 'begintijd' => '10:00' ), 'Ochtenddienst', 'redacteur', true, $a );
klopt( 'fout bij wijzigen houdt oude gegevens', array( 'publish', '2027-03-28 10:00' ), array( get_post_status( $a ), Diensten::gegevens( $a )['start']->format( Tijd::OPSLAG ) ) );
klopt( 'zonder geldige nonce niets bewaard', null, Diensten::gegevens( dienst( array( 'datum' => '2027-04-04', 'begintijd' => '10:00' ), 'Nonce', 'redacteur', false ) ) );
klopt( 'auteur mag niets bewaren', null, Diensten::gegevens( dienst( array( 'datum' => '2027-04-04', 'begintijd' => '10:00' ), 'Auteur', 'auteur' ) ) );

// Rechten.
foreach ( array( 'redacteur' => true, 'auteur' => false ) as $naam => $mag ) {
	$u = get_user_by( 'login', $naam );
	klopt( "$naam: maken, wijzigen, wissen, sprekers", array( $mag, $mag, $mag, $mag ), array( user_can( $u, get_post_type_object( Diensten::TYPE )->cap->create_posts ), user_can( $u, 'edit_post', $a ), user_can( $u, 'delete_post', $a ), user_can( $u, get_taxonomy( Sprekers::TAXONOMIE )->cap->manage_terms ) ) );
}

// Eerstvolgende dienst.
$c = dienst( array( 'datum' => '2027-03-28', 'begintijd' => '16:30', 'eindtijd' => '17:15' ), 'Middagdienst' );
$eerste = static fn( string $nu ) => Diensten::zoek( true, 1, Tijd::lees( $nu ) )[0]['id'] ?? null;
klopt( 'voor de dienst', $a, $eerste( '2027-03-28 09:59' ) );
klopt( 'tijdens de dienst', $a, $eerste( '2027-03-28 11:14' ) );
klopt( 'na 75 minuten de volgende', $c, $eerste( '2027-03-28 11:15' ) );
klopt( 'eindtijd telt', false, $c === $eerste( '2027-03-28 17:15' ) );
klopt( 'afgelopen, nieuwste eerst', array( $c, $a ), array_column( Diensten::zoek( false, 5, Tijd::lees( '2027-03-29 00:00' ) ), 'id' ) );
wp_update_post( array( 'ID' => $a, 'post_status' => 'private' ) );
klopt( 'privédienst verborgen', $c, $eerste( '2027-03-28 09:00' ) );
wp_update_post( array( 'ID' => $a, 'post_status' => 'publish' ) );

// Weergave.
$html = do_blocks( '<!-- wp:kagenda/eerstvolgende-dienst /-->' );
klopt( 'blok toont dienst', true, str_contains( $html, 'zondag 28 maart 2027, 10:00 uur' ) );
klopt( 'uitvoer ge-escaped', true, str_contains( $html, 'Hoop &amp; &quot;troost&quot;' ) );
klopt( 'geen iframe of afbeelding van YouTube', false, (bool) preg_match( '/<(iframe|img|script|link)[^>]*(youtube|ytimg)/', $html ) );
klopt( 'lijst', 3, substr_count( do_blocks( '<!-- wp:kagenda/dienstenlijst /-->' ), '<li' ) );
klopt( 'lijst met onzin-instelling', true, str_contains( do_blocks( '<!-- wp:kagenda/dienstenlijst {"aantal":-5,"periode":"afgelopen"} /-->' ), 'nog geen afgelopen' ) );

// Thema en spreker op één regel, in beide blokken.
$regel = static function ( array $velden ) use ( $a ): array {
	dienst( $velden + array( 'datum' => '2027-03-28', 'begintijd' => '10:00' ), 'Ochtenddienst', 'redacteur', true, $a );
	return array_map(
		static fn( string $blok ): string => preg_match( '#kagenda-(?:lijst__extra|dienst__gegevensregel)">([^<]*)<#', zonder_icoon( do_blocks( "<!-- wp:kagenda/$blok /-->" ) ), $t ) ? $t[1] : '',
		array( 'eerstvolgende-dienst', 'dienstenlijst {"aantal":1}' )
	);
};
klopt( 'thema en spreker', array_fill( 0, 2, 'Thema: Hoop &amp; troost - Spreker: ds. Jansen' ), $regel( array( 'thema' => 'Hoop & troost', 'spreker' => 'ds. Jansen' ) ) );
klopt( 'alleen spreker', array_fill( 0, 2, 'Spreker: ds. Jansen' ), $regel( array( 'spreker' => 'ds. Jansen' ) ) );
klopt( 'alleen thema', array_fill( 0, 2, 'Thema: Hoop' ), $regel( array( 'thema' => 'Hoop' ) ) );
klopt( 'geen van beide', array( '', '' ), $regel( array() ) );

// Livestream.
delete_option( Dienstentab::LIVESTREAM );
$link  = '<a href="https://www.voorbeeld.nl/live" rel="noopener">Bekijk de dienst online</a>';
$basis = array( 'datum' => '2027-03-28', 'begintijd' => '10:00' );
klopt( 'zonder ingevulde link nergens een link', array( '', false ), array( Dienstentab::livestream(), Diensten::gegevens( dienst( $basis + array( 'livestream' => '1' ), 'Ochtenddienst', 'redacteur', true, $a ) )['livestream'] ) );
dienst( $basis, 'Ochtenddienst', 'redacteur', true, $a );
update_option( Dienstentab::LIVESTREAM, 'https://www.voorbeeld.nl/live' );
klopt( 'zonder vinkje geen link', false, str_contains( $html, $link ) );
dienst( $basis + array( 'livestream' => '1' ), 'Ochtenddienst', 'redacteur', true, $a );
klopt( 'met vinkje wel een link', true, str_contains( do_blocks( '<!-- wp:kagenda/eerstvolgende-dienst /-->' ), $link ) );
Instellingen::registreer();
update_option( Dienstentab::LIVESTREAM, 'vimeo.com/kerk?a=1&b=2' );
klopt( 'andere aanbieder, https aangevuld', 'https://vimeo.com/kerk?a=1&b=2', Dienstentab::livestream() );
klopt( 'website gebruikt nieuwe link', true, str_contains( do_blocks( '<!-- wp:kagenda/eerstvolgende-dienst /-->' ), 'href="https://vimeo.com/kerk?a=1&#038;b=2"' ) );
foreach ( array( 'javascript:alert(1)', 'gewone tekst', 'ftp://voorbeeld.nl' ) as $onjuist ) {
	update_option( Dienstentab::LIVESTREAM, $onjuist );
	klopt( "link geweigerd: '$onjuist'", 'https://vimeo.com/kerk?a=1&b=2', Dienstentab::livestream() );
}
dienst( $basis + array( 'livestream' => 'onzin' ), 'Ochtenddienst', 'redacteur', true, $a );
update_option( Dienstentab::LIVESTREAM, ' ' );
klopt( 'link mag leeg', '', Dienstentab::livestream() );
update_option( Dienstentab::LIVESTREAM, 'https://www.voorbeeld.nl/live' );
klopt( 'vinkje weer uit', false, Diensten::gegevens( $a )['livestream'] );

// Detailpagina.
$pagina = static function ( int $id ): string {
	$GLOBALS['post'] = get_post( $id );
	setup_postdata( $GLOBALS['post'] );
	return zonder_icoon( do_blocks( '<!-- wp:kagenda/dienst-details /-->' ) );
};
$d = dienst( $basis, 'Kaal & <i>goed</i>' );
klopt( 'kale pagina: titel veilig, geen lege onderdelen', array( true, false, false, false, false ), array( str_contains( $pagina( $d ), '<h1 class="kagenda-pagina__titel">Kaal &#038; goed</h1>' ), str_contains( $pagina( $d ), '<h2>' ), str_contains( $pagina( $d ), 'Locatie' ), str_contains( $pagina( $d ), 'Spreker' ), str_contains( $pagina( $d ), 'pagina__beeld' ) ) );
klopt( 'datum en tijd onder de titel, verder niets leegs', array( true, false ), array( str_contains( $pagina( $d ), '</h1><p class="kagenda-pagina__datum">zondag 28 maart 2027, 10:00–11:15 uur</p>' ), str_contains( $pagina( $d ), 'pagina__inhoud' ) ) );
update_option( Algemeentab::LOCATIE, " De <b>Voorbeeldkerk</b>\n\n  Kerkstraat 1 & 2\nVoorbeeldstad " );
klopt( 'adres opgeschoond', "De Voorbeeldkerk\nKerkstraat 1 & 2\nVoorbeeldstad", html_entity_decode( Algemeentab::locatie() ) );
$html = $pagina( $d );
klopt( 'adres met kaart en route', array( true, true ), array( str_contains( $html, 'maps/search/?api=1&#038;query=De%20Voorbeeldkerk%2C%20Kerkstraat%201%20%26%202%2C%20Voorbeeldstad"' ), str_contains( $html, 'maps/dir/?api=1&#038;destination=De%20Voorbeeldkerk' ) ) );
dienst( $basis + array( 'locatie' => locatie( 'Grote Kerk', 'Markt 1' ), 'thema' => 'Hoop <b>nu</b>', 'spreker' => 'ds. Jansen', 'bijzonderheden' => "Een & twee\n\nDrie <script>x</script>", 'livestream' => '1' ), 'Kaal', 'redacteur', true, $d );
$html = $pagina( $d );
klopt( 'andere locatie gaat voor', array( true, false ), array( str_contains( $html, "Grote Kerk<br />\nMarkt 1" ), str_contains( $html, 'Kerkstraat' ) ) );
klopt( 'tekst in alinea\'s, zonder scripts', array( true, true, false ), array( (bool) preg_match( '#<p>Een &(amp|\#038); twee</p>\s*<p>Drie#', $html ), str_contains( $html, '<strong>Thema: Hoop nu</strong>' ), str_contains( $html, '<script' ) ) );
klopt( 'spreker en online kijken', array( true, true ), array( str_contains( $html, '<dt>Spreker</dt><dd>ds. Jansen</dd>' ), str_contains( $html, '>Bekijk de dienst online</a>' ) ) );
klopt( 'zonder medewerking geen kopje', false, str_contains( $html, 'Medewerking' ) );
$tekst = "<b>Welkom</b> <i class=\"x\" onclick=\"y\">allen</i> & <u>meer</u>\n\n<strong>Tot\n\ndan";
dienst( $basis + array( 'locatie' => locatie( 'Grote Kerk', 'Markt 1' ), 'spreker' => 'ds. Jansen', 'medewerking' => 'Combo & <b>koor</b>', 'bijzonderheden' => $tekst ), 'Kaal', 'redacteur', true, $d );
$html = $pagina( $d );
klopt( 'medewerking tussen spreker en locatie', 1, preg_match( '#<dd>ds\. Jansen</dd></div><div><dt>Medewerking</dt><dd>Combo &(amp|\#038); koor</dd></div><div><dt>Locatie</dt>#', $html ) );
klopt( 'medewerking in de lijst', array( 'Combo & koor' ), array_map( 'html_entity_decode', Medewerking::namen() ) );
klopt( 'vet en cursief per alinea', 1, preg_match( '#<p><strong>Welkom</strong> <em>allen</em> &(amp|\#038); meer</p>\s*<p><strong>Tot</strong></p>\s*<p><strong>dan</strong></p>#', $html ) );
$ical = str_replace( "\r\n ", '', Ical::kalender( 'diensten' ) );
klopt( 'agenda-app zonder tags', array( true, false ), array( str_contains( $ical, 'koor\nWelkom allen & meer' ), str_contains( $ical, '<strong>' ) ) );
klopt( 'agenda-app met medewerking', 1, preg_match( '/^DESCRIPTION.*Medewerking: Combo & koor/m', $ical ) );
$kaart = do_shortcode( '[kerkagenda_diensten weergave="kaart"]' );
klopt( 'kaart met medewerking, zonder bijzonderheden', array( 1, false ), array( preg_match( '#Medewerking: Combo &(amp|\#038); koor</p>#', $kaart ), str_contains( $kaart, 'Welkom' ) ) );
ob_start();
( new Diensten() )->formulier( get_post( $d ) );
$formulier = ob_get_clean();
klopt( 'formulier: eigen veld en opmaak terug te lezen', array( true, true ), array( str_contains( $formulier, 'name="kagenda[medewerking]" value="Combo &amp; koor"' ), str_contains( $formulier, '&lt;strong&gt;Welkom&lt;/strong&gt; &lt;em&gt;allen&lt;/em&gt; &amp; meer' ) ) );
foreach ( array(
	'<strong>a<em>b</strong>c</em>'                            => '<strong>a<em>b</em></strong><em>c</em>',
	'</em>a</strong><B>b'                                      => 'a<strong>b</strong>',
	'<b>a<b>b</b>c</b>'                                        => '<strong>ab</strong>c',
	'<a href="x">a</a><img src=x onerror=y><script>z</script>' => 'a',
	'5 < 6 & <bold>x</bold>'                                   => '5 &lt; 6 &amp; x',
	' <b> </b> '                                               => '',
) as $in => $uit ) {
	klopt( "opmaak: $in", $uit, Opmaak::html( Opmaak::schoon( $in ) ) );
}
klopt( 'opmaak: nog een keer opslaan verandert niets', Opmaak::schoon( $tekst ), Opmaak::schoon( Opmaak::schoon( $tekst ) ) );

// Na de update: medewerking uit de bijzonderheden naar het eigen veld, één keer.
$over = static function ( string $tekst, string $al = '' ) use ( $basis, $d ): array {
	dienst( $basis + array( 'bijzonderheden' => $tekst, 'medewerking' => $al ), 'Kaal', 'redacteur', true, $d );
	Diensten::neem_medewerking_over();
	$g = Diensten::gegevens( $d );
	return array( html_entity_decode( $g['medewerking'] ), $g['bijzonderheden'] );
};
klopt( 'overnemen: alleen medewerking', array( 'Combo', '' ), $over( 'Medewerking: Combo' ) );
klopt( 'overnemen: rest blijft', array( 'Combo & zn., Orgel', "Welkom \\ allen\nTot dan" ), $over( "Medewerking: Combo & zn.\n\nWelkom \\ allen\nmedewerking : Orgel\nTot dan" ) );
klopt( 'overnemen: ingevuld veld blijft', array( 'Koor', 'Medewerking: Combo' ), $over( 'Medewerking: Combo', 'Koor' ) );
foreach ( array( 'Medewerking:', 'Met medewerking: Combo', "Medewerking:\nWelkom", 'Medewerking: ' . str_repeat( 'x', 201 ) ) as $gewoon ) {
	klopt( 'overnemen: geen medewerking herkend', array( '', $gewoon ), $over( $gewoon ) );
}
$bestand = wp_upload_bits( 'proef.png', null, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' ) )['file'];
$beeld   = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'Proef' ), $bestand );
wp_update_attachment_metadata( $beeld, wp_generate_attachment_metadata( $beeld, $bestand ) );
set_post_thumbnail( $d, $beeld );
klopt( 'afbeelding onder datum en tijd', 1, preg_match( '#uur</p><div class="kagenda-pagina__beeld"><img[^>]+proef[^>]*\.png#', $pagina( $d ) ) );
wp_update_post( array( 'ID' => $d, 'post_password' => 'proef' ) );
klopt( 'met wachtwoord alleen de titel', array( true, false ), array( str_contains( $pagina( $d ), 'Kaal</h1>' ), str_contains( $pagina( $d ), 'Jansen' ) ) );
klopt( 'sjabloon zonder dubbele titel', array( false, false ), array_map( static fn( string $t ): bool => str_contains( get_block_template( get_stylesheet() . '//single-' . $t )->content ?? '', 'wp:post-title' ), array( 'kagenda_dienst', 'kagenda_activiteit' ) ) );
wp_reset_postdata();
wp_delete_post( $d, true );

// Formulier van een nieuwe en een bestaande dienst.
$begin = static function ( int $id ): string {
	ob_start();
	( new Diensten() )->formulier( get_post( $id ) );
	return preg_match( '/name="kagenda\[begintijd\]" value="([^"]*)"/', ob_get_clean(), $t ) ? $t[1] : 'geen veld';
};
klopt( 'nieuwe dienst begint om 10:00', '10:00', $begin( wp_insert_post( array( 'post_type' => Diensten::TYPE, 'post_status' => 'auto-draft', 'post_title' => 'x' ) ) ) );
klopt( 'bestaande begintijd blijft', '16:30', $begin( $c ) );

// Permalink uit naam en datum.
$pad = static fn( int $id ): string => get_post( $id )->post_name;
$p1  = dienst( array( 'datum' => '2027-05-09', 'begintijd' => '10:00' ), "Doop- & 'belijdenis'dienst é" );
klopt( 'permalink met naam en datum', 'doop-belijdenisdienst-e-09-05-2027', $pad( $p1 ) );
klopt( 'zelfde naam en datum krijgt een nummer', 'doop-belijdenisdienst-e-09-05-2027-2', $pad( dienst( array( 'datum' => '2027-05-09', 'begintijd' => '16:00' ), "Doop- & 'belijdenis'dienst é" ) ) );
klopt( 'zonder naam', 'dienst-10-05-2027', $pad( dienst( array( 'datum' => '2027-05-10', 'begintijd' => '10:00' ), '' ) ) );
dienst( array( 'datum' => '2027-05-16', 'begintijd' => '10:00' ), 'Andere naam', 'redacteur', true, $p1 );
klopt( 'andere datum na publicatie: nieuw adres', 'andere-naam-16-05-2027', $pad( $p1 ) );
klopt( 'oud adres bewaard voor doorsturen', array( 'doop-belijdenisdienst-e-09-05-2027' ), get_post_meta( $p1, '_wp_old_slug' ) );
dienst( array( 'datum' => '2027-05-16', 'begintijd' => '11:00' ), 'Nog een naam', 'redacteur', true, $p1 );
klopt( 'zelfde datum: adres blijft staan', 'andere-naam-16-05-2027', $pad( $p1 ) );
dienst( array( 'datum' => '2027-99-16', 'begintijd' => '11:00' ), 'Nog een naam', 'redacteur', true, $p1 );
klopt( 'ongeldige datum: adres blijft staan', 'andere-naam-16-05-2027', $pad( $p1 ) );
$eigen = wp_insert_post( array( 'post_type' => Diensten::TYPE, 'post_status' => 'auto-draft', 'post_title' => 'x', 'post_name' => 'eigen-adres' ) );
klopt( 'zelfgekozen adres blijft', 'eigen-adres', $pad( dienst( array( 'datum' => '2027-05-23', 'begintijd' => '10:00' ), 'Pinksteren', 'redacteur', true, $eigen ) ) );

// Deactiveren wist niets.
deactivate_plugins( 'kerkagenda/kerkagenda.php' );
klopt( 'gegevens na deactiveren', '2027-03-28', get_post_meta( $a, '_kagenda_datum', true ) );
activate_plugin( 'kerkagenda/kerkagenda.php' );
klopt( 'geen uninstall-routine', false, is_uninstallable_plugin( 'kerkagenda/kerkagenda.php' ) );

klaar();
