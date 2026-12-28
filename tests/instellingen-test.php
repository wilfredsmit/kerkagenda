<?php
/** Tests voor de tabbladen van de instellingen en de codes per onderdeel. Draait in WordPress Playground, zie tests/test.sh. */
define( 'WP_ADMIN', true );
require '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require '/tests/hulp.php';

use DeSchutse\{Activiteiten, Activiteitentab, Agenda, Algemeentab, Diensten, Dienstentab, Instellingen, Kleuren, Tijd, Vakanties};

wp_set_current_user( get_user_by( 'login', 'redacteur' )->ID );
Instellingen::registreer();
$toon = static function ( mixed $tab ): string {
	$_GET['tab'] = $tab;
	ob_start();
	Instellingen::pagina();
	return ob_get_clean();
};
/** Slaat een tabblad op zoals options.php: elke optie uit de groep, ook als die niet is meegestuurd. */
$opslaan = static function ( string $tab, array $invoer ): void {
	foreach ( apply_filters( 'allowed_options', array() )[ "bgds_instellingen_$tab" ] as $optie ) {
		update_option( $optie, $invoer[ $optie ] ?? null );
	}
};
$alles = static fn(): array => array( Algemeentab::locatie(), Dienstentab::livestream(), Dienstentab::begintijd(), Dienstentab::duur(), Activiteitentab::duur(), get_option( Kleuren::OPTIE ) );

// Elk formulier bevat precies de opties van zijn eigen groep.
$opties = array();
foreach ( array( 'algemeen', 'diensten', 'activiteiten', 'codes' ) as $tab ) {
	$html  = $toon( $tab );
	$groep = apply_filters( 'allowed_options', array() )[ "bgds_instellingen_$tab" ] ?? array();
	klopt( "tab $tab: naam, versie en GitHub", 1, substr_count( $html, '<strong>Kerkagenda</strong> versie ' . DeSchutse\VERSIE . ' &middot; <a href="https://github.com/wilfredsmit/kerkagenda" target="_blank" rel="noopener">github.com/wilfredsmit/kerkagenda</a>' ) );
	preg_match_all( '/ name="(bgds_[a-z_]+)/', $html, $namen );
	klopt( "tab $tab: velden en groep gelijk", array( array(), array(), 1, 1 ), array( array_diff( $groep, $namen[1] ), array_diff( $namen[1], $groep ), substr_count( $html, 'aria-current="page"' ), substr_count( $html, "tab=$tab\" aria-current" ) ) );
	klopt( "tab $tab: redacteur mag opslaan", $groep ? 'edit_others_pages' : 'manage_options', apply_filters( "option_page_capability_bgds_instellingen_$tab", 'manage_options' ) === 'edit_others_pages' && $groep ? 'edit_others_pages' : 'manage_options' );
	$opties = array_merge( $opties, $groep );
}
klopt( 'alleen de kleuren staan op drie tabbladen', array( 'bgds_kleuren', 'bgds_kleuren' ), array_values( array_diff_assoc( $opties, array_unique( $opties ) ) ) );
$html = $toon( 'codes' );
klopt( 'codes: geen formulier', false, str_contains( $html, '<form' ) );
preg_match_all( '/<code>\[(bgds_[a-z_]+)/', $html, $namen );
$echt = array_values( array_filter( array_keys( $shortcode_tags ), static fn( string $c ): bool => str_starts_with( $c, 'bgds_' ) ) );
$uitgelegd = array_values( array_unique( $namen[1] ) );
sort( $echt );
sort( $uitgelegd );
klopt( 'elke code heeft uitleg en bestaat', array( 8, $echt ), array( count( $echt ), $uitgelegd ) );
foreach ( array( 'algemeen', 'diensten', 'activiteiten' ) as $tab ) {
	klopt( "geen codes op tab $tab", false, str_contains( $toon( $tab ), '[bgds_' ) );
}
foreach ( array( '', 'x', 'agenda', 'vakanties', '"><script>', array( 'x' ) ) as $vreemd ) {
	klopt( 'onbekend tabblad geeft Algemeen', array( true, false ), array( str_contains( $h = $toon( $vreemd ), 'tab=algemeen" aria-current' ), str_contains( $h, '"><script>' ) ) );
}

// Opslaan op het ene tabblad laat de andere met rust.
$opslaan( 'algemeen', array( Algemeentab::LOCATIE => 'Kerkstraat 1', Kleuren::OPTIE => array( '_tab' => 'algemeen', 'knop' => '#111111', 'knop-transparant' => '20' ) ) );
$opslaan( 'diensten', array( Dienstentab::LIVESTREAM => 'https://vimeo.com/x', Dienstentab::BEGINTIJD => '09:30', Dienstentab::DUUR => '80', Kleuren::OPTIE => array( '_tab' => 'diensten', 'accent' => '#222222', 'kaart-transparant' => '30' ) ) );
$opslaan( 'activiteiten', array( Activiteitentab::DUUR => '60', Kleuren::OPTIE => array( '_tab' => 'activiteiten', 'activiteit-accent' => '#555555' ) ) );
$kleuren = array( 'knop' => '#111111', 'knop-transparant' => 20, 'accent' => '#222222', 'kaart-transparant' => 30, 'activiteit-accent' => '#555555' );
klopt( 'alle tabbladen bewaard', array( 'Kerkstraat 1', 'https://vimeo.com/x', '09:30', 80, 60, $kleuren ), $alles() );
$opslaan( 'diensten', array( Dienstentab::LIVESTREAM => 'https://vimeo.com/x', Dienstentab::BEGINTIJD => '09:30', Dienstentab::DUUR => '80', Kleuren::OPTIE => array( '_tab' => 'diensten', 'accent' => '', 'vlak' => '#333333' ) ) );
klopt( 'kleur gewist op eigen tabblad, andere blijft', array( 'knop' => '#111111', 'knop-transparant' => 20, 'activiteit-accent' => '#555555', 'vlak' => '#333333' ), get_option( Kleuren::OPTIE ) );
$opslaan( 'diensten', array( Dienstentab::LIVESTREAM => 'https://vimeo.com/x', Dienstentab::BEGINTIJD => '09:30', Dienstentab::DUUR => '80', Kleuren::OPTIE => array( '_tab' => 'onzin', 'vlak' => '#444444' ) ) );
klopt( 'onbekend tabblad wijzigt geen kleuren', '#333333', get_option( Kleuren::OPTIE )['vlak'] );
foreach ( array( '', '4', '601', '-5', '7.5', 'x', array( '90' ) ) as $ongeldig ) {
	update_option( Dienstentab::DUUR, $ongeldig );
	update_option( Dienstentab::BEGINTIJD, $ongeldig );
	klopt( 'ongeldig geweigerd: ' . wp_json_encode( $ongeldig ), array( 80, '09:30' ), array( Dienstentab::duur(), Dienstentab::begintijd() ) );
}

// De standaardtijden werken door.
$dag    = static fn( int $n ): string => Tijd::nu()->modify( "$n days" )->format( 'Y-m-d' );
$zonder = bewaar( Diensten::TYPE, array( 'datum' => $dag( 3 ), 'begintijd' => '10:00', 'spreker' => 'ds. A & B' ), 'Zonder eind' );
$met    = bewaar( Diensten::TYPE, array( 'datum' => $dag( 4 ), 'begintijd' => '10:00', 'eindtijd' => '11:00', 'spreker' => 'ds. C' ), 'Met eind' );
$oud    = bewaar( Diensten::TYPE, array( 'datum' => $dag( -4 ), 'begintijd' => '10:00', 'spreker' => 'ds. C' ), 'Voorbij' );
$act    = bewaar( Activiteiten::TYPE, array( 'datum' => $dag( 5 ), 'begintijd' => '19:00', 'locatie' => 'Zaal <b>1</b>' ), 'Kring' );
$eind   = static fn(): array => array_map( static fn( int $id ): string => Diensten::gegevens( $id )['einde']->format( 'H:i' ), array( $zonder, $met, $oud ) );
klopt( 'duur bij opslaan', array( '11:20', '11:00', '11:20' ), $eind() );
update_option( Dienstentab::DUUR, '90' );
klopt( 'andere duur: alleen komende diensten zonder eindtijd', array( '11:30', '11:00', '11:20' ), $eind() );
delete_option( Dienstentab::DUUR );
update_option( Dienstentab::DUUR, '70' );
klopt( 'ook de eerste keer opslaan werkt door', '11:10', $eind()[0] );
klopt( 'duur van activiteit', '20:00', Agenda::momenten( Tijd::nu(), Tijd::nu()->modify( '+9 days' ), $act )[0]['einde']->format( 'H:i' ) );
$nieuw = get_default_post_to_edit( Diensten::TYPE, true );
ob_start();
( new Diensten() )->formulier( $nieuw );
$html = ob_get_clean();
klopt( 'formulier: begintijd, duur en link naar het juiste tabblad', array( true, true, true ), array( str_contains( $html, 'value="09:30"' ), str_contains( $html, 'rekenen we 70 minuten' ), str_contains( $html, 'tab=diensten' ) ) );

// Extra codes.
foreach ( array( 'ds. A & B', 'ds. A &amp; B' ) as $naam ) {
	$html = do_shortcode( "[bgds_diensten spreker=\"$naam\"]" );
	klopt( "alleen spreker $naam", array( 1, true ), array( substr_count( $html, '<li' ), str_contains( $html, 'Zonder eind' ) ) );
}
klopt( 'spreker en afgelopen', array( true, false ), array( str_contains( $h = do_shortcode( '[bgds_diensten periode="afgelopen" spreker="ds. C"]' ), 'Voorbij' ), str_contains( $h, 'Met eind' ) ) );
klopt( 'onbekende spreker, veilig getoond', array( true, false, false ), array( str_contains( $h = do_shortcode( '[bgds_diensten spreker="&lt;b&gt;X"]' ), 'van &lt;b&gt;X bekend' ), str_contains( $h, '<b>' ), str_contains( $h, '<li' ) ) );

$week = bewaar( Activiteiten::TYPE, array( 'herhaling' => 'week', 'datum' => $dag( 6 ), 'begintijd' => '20:00', 'uitzonderingen' => array( array( 'datum' => $dag( 13 ), 'wat' => 'vervalt' ) ) ), 'Bidstond' );
$html = do_shortcode( '[bgds_activiteiten aantal="3"]' );
klopt( 'activiteiten: aantal, volgorde, vervallen, geen diensten', array( 3, true, 1, false ), array( substr_count( $html, '<li' ), strpos( $html, 'Kring' ) < strpos( $html, 'Bidstond' ), substr_count( $html, 'is-vervallen' ), str_contains( $html, 'Zonder eind' ) ) );
klopt( 'activiteiten: locatie ge-escaped of opgeschoond', false, str_contains( $html, '<b>' ) );
klopt( 'activiteiten: standaard 10', 10, substr_count( do_shortcode( '[bgds_activiteiten]' ), '<li' ) );

klopt( 'geen vakanties', true, str_contains( do_shortcode( '[bgds_vakanties]' ), 'nog geen vakanties' ) );
$vak = static fn( int $van, int $tot, string $titel ): int => bewaar( Vakanties::TYPE, array( 'begindatum' => $dag( $van ), 'einddatum' => $dag( $tot ) ), $titel );
$vak( 40, 50, 'Later &lt;script&gt;' );
$vak( -5, 0, 'Vandaag laatste dag' );
$vak( -9, -1, 'Voorbij' );
$vak( 20, 20, 'Een dag' );
wp_update_post( array( 'ID' => $vak( 21, 22, 'Concept' ), 'post_status' => 'draft' ) );
$html = do_shortcode( '[bgds_vakanties]' );
preg_match_all( '#</span>([^<]*)</li>#', $html, $namen );
klopt( 'vakanties: lopend en komend, op volgorde', array( 'Vandaag laatste dag', 'Een dag' ), array_slice( $namen[1], 0, 2 ) );
klopt( 'vakanties: drie, één zonder t/m, geen link of script', array( 3, 2, false ), array( substr_count( $html, '<li' ), substr_count( $html, ' t/m ' ), str_contains( $html, '<a ' ) || str_contains( $html, '<script' ) ) );
klopt( 'vakanties: aantal', 1, substr_count( do_shortcode( '[bgds_vakanties aantal="1"]' ), '<li' ) );
foreach ( array( 'bgds/activiteitenlijst', 'bgds/vakanties', 'bgds/agenda', 'bgds/abonneren', 'bgds/dienstenlijst', 'bgds/eerstvolgende-dienst', 'bgds/dienst-details', 'bgds/activiteit-details' ) as $naam ) {
	$blok  = WP_Block_Type_Registry::get_instance()->get_registered( $naam );
	$mist  = array_filter( $blok->editor_script_handles, static fn( string $h ): bool => ! wp_script_is( $h, 'registered' ) || ! is_file( WP_PLUGIN_DIR . explode( '/plugins', strtok( wp_scripts()->registered[ $h ]->src, '?' ) )[1] ) );
	$mist += array_filter( $blok->style_handles, static fn( string $h ): bool => ! wp_style_is( $h, 'registered' ) || ! is_file( WP_PLUGIN_DIR . explode( '/plugins', strtok( wp_styles()->registered[ $h ]->src, '?' ) )[1] ) );
	klopt( "bestanden van $naam aanwezig", array( array(), 1, 1 ), array( $mist, count( $blok->editor_script_handles ), count( $blok->style_handles ) ) );
}

wp_set_current_user( get_user_by( 'login', 'auteur' )->ID );
klopt( 'auteur ziet geen tabblad', '', $toon( 'diensten' ) );
klaar();
