<?php
/** Stappen voor overstap.sh; elke stap is een eigen verzoek. $stap en $weg komen uit de blueprint. */
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
require_once __DIR__ . '/hulp.php';

const OUD   = 'baptistengemeente-de-schutse/kerkagenda.php';
const NIEUW = 'kerkagenda/kerkagenda.php';
wp_set_current_user( 1 );

/** Zoals de tekst er met de nieuwe namen uitziet. */
function hernoem( string $tekst ): string {
	return str_replace( array( 'baptistengemeente-de-schutse', 'bgds' ), array( 'kerkagenda', 'kagenda' ), $tekst );
}
/** Alles van de plug-in in de database, met nummers; bij $voor uit 1.x al met de nieuwe namen. */
function gegevens(): array {
	global $wpdb;
	$tabel = static fn( string $vraag ): array => json_decode( hernoem( (string) wp_json_encode( $wpdb->get_results( $vraag, ARRAY_A ) ) ), true );
	$opties = $tabel( "SELECT option_name, option_value, autoload FROM $wpdb->options WHERE ( option_name LIKE 'bgds\\_%' OR option_name LIKE 'kagenda\\_%' ) AND option_name NOT LIKE '%\\_versie' ORDER BY option_id" );
	return array(
		'items'     => $tabel( "SELECT * FROM $wpdb->posts WHERE post_type LIKE 'bgds\\_%' OR post_type LIKE 'kagenda\\_%' OR post_type IN ( 'wp_template', 'nav_menu_item' ) ORDER BY ID" ),
		'velden'    => $tabel( "SELECT * FROM $wpdb->postmeta ORDER BY meta_id" ),
		'lijsten'   => $tabel( "SELECT * FROM $wpdb->term_taxonomy ORDER BY term_taxonomy_id" ),
		'koppeling' => $tabel( "SELECT * FROM $wpdb->term_relationships ORDER BY object_id, term_taxonomy_id" ),
		'termen'    => $tabel( "SELECT * FROM $wpdb->termmeta ORDER BY meta_id" ),
		'opties'    => array_column( $opties, null, 'option_name' ),
	);
}
/** Wat bezoekers en abonnees zien. */
function website( string $ical ): array {
	$uit = array();
	foreach ( get_posts( array( 'post_type' => 'page', 'numberposts' => -1, 'meta_key' => 'overstap', 'orderby' => 'ID' ) ) as $pagina ) {
		$GLOBALS['wp_query']->in_the_loop = true;
		$html                     = apply_filters( 'the_content', $pagina->post_content );
		$uit[ $pagina->post_name ] = preg_replace( '/id=\\\\?"[^"]*"|abonneren-\d+/', '', hernoem( $html ) );
	}
	foreach ( array( 'alles', 'diensten', 'agenda' ) as $feed ) {
		$uit[ "feed $feed" ] = preg_replace( '/PRODID:.*/', '', $ical::kalender( $feed ) );
	}
	return $uit;
}
/** Rijen die nog een oude naam hebben. */
function oude_namen(): array {
	global $wpdb;
	$uit = array();
	foreach ( array( 'posts' => array( 'post_type', 'post_name' ), 'postmeta' => array( 'meta_key', 'meta_value' ), 'termmeta' => array( 'meta_key' ), 'term_taxonomy' => array( 'taxonomy' ), 'options' => array( 'option_name' ) ) as $tabel => $kolommen ) {
		foreach ( $kolommen as $kolom ) {
			$uit = array_merge( $uit, $wpdb->get_col( "SELECT $kolom FROM {$wpdb->$tabel} WHERE $kolom LIKE '%bgds\\_%' AND $kolom NOT LIKE '%transient%'" ) );
		}
	}
	return array_values( array_diff( $uit, array( 'overstap_oud' ) ) );
}
/** Welk deel van WordPress antwoordt op dit adres? */
function vraag( string $adres ): array {
	$_SERVER['REQUEST_URI'] = $adres;
	$_SERVER['PHP_SELF']    = '/index.php';
	parse_str( (string) wp_parse_url( $adres, PHP_URL_QUERY ), $_GET );
	$wp = new WP();
	$wp->init();
	$wp->public_query_vars = $GLOBALS['wp']->public_query_vars;
	$wp->parse_request();
	$_GET = array();
	return $wp->query_vars;
}
function oud_bewaar( string $type, array $velden, string $titel, string $status = 'publish' ): int {
	$id    = wp_insert_post( array( 'post_type' => $type, 'post_status' => 'auto-draft', 'post_title' => 'x' ) );
	$_POST = wp_slash( array( 'bgds' => $velden, 'bgds_nonce' => wp_create_nonce( $type . '_opslaan_' . $id ) ) );
	wp_update_post( array( 'ID' => $id, 'post_status' => $status, 'post_title' => $titel ) );
	$_POST = array();
	return $id;
}
function pagina( string $naam, string $inhoud ): void {
	wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $naam, 'post_name' => $naam, 'post_content' => $inhoud, 'meta_input' => array( 'overstap' => '1' ) ) );
}

switch ( $stap ) {
	case 'oud':
		$upgrader = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
		klopt( '1.39.0 installeert', true, $upgrader->install( '/zip/oud.zip' ) );
		klopt( '1.39.0 activeert', null, activate_plugin( OUD ) );
		break;
	case 'vul':
		$dag = static fn( int $n ): string => ( new DateTimeImmutable( "+$n days" ) )->format( 'Y-m-d' );
		foreach ( array( 'Grote Kerk' => 'Markt 1', 'Zaal "A" & B' => "Kerkstraat 2\nVoorbeeldstad" ) as $naam => $adres ) {
			$t = wp_insert_term( $naam, 'bgds_locatie' );
			update_term_meta( $t['term_id'], 'bgds_adres', $adres );
		}
		$beeld = wp_insert_attachment( array( 'post_title' => 'Beeld', 'post_mime_type' => 'image/png' ), 'beeld.png' );
		add_post_meta( $beeld, '_bgds_kenmerk', str_repeat( 'a', 40 ) );
		$eerste = oud_bewaar( 'bgds_dienst', array( 'datum' => $dag( 3 ), 'begintijd' => '10:00', 'spreker' => 'ds. Test & zn.', 'medewerking' => 'Combo', 'thema' => "Hoop 'nu'", 'bijzonderheden' => "Kom!\n\n<strong>Vet</strong>", 'livestream' => '1', 'locatie' => 'Grote Kerk' ), 'Ochtenddienst' );
		update_term_meta( get_term_by( 'name', 'Combo', 'bgds_medewerking' )->term_id, 'bgds_afbeelding', $beeld );
		oud_bewaar( 'bgds_dienst', array( 'datum' => $dag( 10 ), 'begintijd' => '19:00', 'eindtijd' => '20:00' ), 'Avonddienst' );
		oud_bewaar( 'bgds_dienst', array( 'datum' => $dag( 11 ), 'begintijd' => '19:00' ), 'Concept', 'draft' );
		wp_trash_post( oud_bewaar( 'bgds_dienst', array( 'datum' => $dag( 12 ), 'begintijd' => '19:00' ), 'Prullenbak' ) );
		oud_bewaar( 'bgds_dienst', array( 'datum' => $dag( -5 ), 'begintijd' => '10:00' ), 'Vorige week' );
		oud_bewaar( 'bgds_activiteit', array( 'herhaling' => 'week', 'datum' => $dag( 1 ), 'begintijd' => '19:30', 'locatie' => 'Zaal "A" & B', 'omschrijving' => 'Welkom', 'vakantiestop' => '1', 'uitzonderingen' => array( array( 'datum' => $dag( 8 ), 'wat' => 'vervalt' ) ) ), 'Bidstond' );
		oud_bewaar( 'bgds_vakantie', array( 'begindatum' => $dag( 14 ), 'einddatum' => $dag( 24 ) ), 'Zomer' );
		update_option( 'bgds_locatie', "Voorbeeldkerk\nKerkstraat 1" );
		update_option( 'bgds_kleuren', array( 'accent' => '#123456', 'rand-dikte' => 3 ) );
		update_option( 'bgds_dienst_duur', 90 );
		update_option( 'bgds_lichtbak', 1 );
		$menu = wp_create_nav_menu( 'Hoofdmenu' );
		wp_update_nav_menu_item( $menu, 0, array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'bgds_dienst', 'menu-item-object-id' => $eerste, 'menu-item-status' => 'publish' ) );
		wp_insert_post( array( 'post_type' => 'wp_template', 'post_name' => 'single-bgds_dienst', 'post_title' => 'Dienst', 'post_status' => 'publish', 'post_content' => '<!-- wp:bgds/dienst-details /-->' ) );
		pagina( 'codes', "[bgds_agenda]\n\n[bgds_overzicht aantal=\"5\"]\n\n[bgds_diensten weergave=\"kaart\"]\n\n[bgds_eerstvolgende_dienst]\n\n[bgds_activiteiten aantal=\"3\"]\n\n[bgds_details]\n\n[bgds_details id=\"$eerste\" breedte=\"breed\"]" );
		pagina( 'knoppen', "[bgds_abonneren uitlijning=\"midden\"]\n[bgds_abonneren feed=\"diensten\"]" );
		pagina( 'blokken', '<!-- wp:bgds/agenda {"align":"wide"} /--><!-- wp:bgds/overzicht {"aantal":3} /--><!-- wp:bgds/dienstenlijst {"periode":"afgelopen","textColor":"black"} /--><!-- wp:bgds/eerstvolgende-dienst {"weergave":"kaart"} /--><!-- wp:bgds/activiteitenlijst /-->' );
		break;
	case 'voor':
		update_option( 'overstap_voor', gegevens(), false );
		wp_cache_flush();
		$begin = $wpdb->num_queries;
		update_option( 'overstap_website', website( DeSchutse\Ical::class ), false );
		update_option( 'overstap_vragen', $wpdb->num_queries - $begin, false );
		update_option( 'overstap_adressen', array_map( 'get_permalink', get_posts( array( 'post_type' => array( 'bgds_dienst', 'bgds_activiteit' ), 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'ID' ) ) ), false );
		DeSchutse\Reservekopie::exporteer( '/uit/oud-kopie.zip', false );
		klopt( 'oude gegevens staan klaar', array( 8, true, true ), array( count( array_filter( gegevens()['items'], static fn( array $p ): bool => str_starts_with( $p['post_type'], 'kagenda_' ) ) ) + 1, count( oude_namen() ) > 40, false !== wp_next_scheduled( 'bgds_cache_legen' ) ) );
		break;
	case 'over':
		if ( 'knop' === $weg ) {
			$nep = (object) array( 'response' => array( OUD => (object) array( 'plugin' => OUD, 'slug' => 'baptistengemeente-de-schutse', 'new_version' => '2.0.0', 'package' => '/zip/nieuw.zip' ) ) );
			add_filter( 'pre_site_transient_update_plugins', static fn() => $nep );
			$upgrader = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
			klopt( 'bijwerken via de knop', true, $upgrader->upgrade( OUD ) );
			klopt( 'oude map weg, nieuwe staat er', array( false, true ), array( is_dir( WP_PLUGIN_DIR . '/baptistengemeente-de-schutse' ), is_file( WP_PLUGIN_DIR . '/' . NIEUW ) ) );
			break; // Activeren is hier een eigen klik, zonder de oude ernaast.
		}
		$upgrader = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
		klopt( '2.0.0 installeert naast de oude', true, $upgrader->install( '/zip/nieuw.zip' ) );
		// Doorloopt in de volgende stap.
		break;
	case 'activeer':
		klopt( 'activeert zonder fout', null, activate_plugin( NIEUW ) );
		klopt( 'alleen de nieuwe staat aan', array( false, true ), array( is_plugin_active( OUD ), is_plugin_active( NIEUW ) ) );
		break;
	case 'na':
		$voor = get_option( 'overstap_voor' );
		$na   = gegevens();
		klopt( 'vaste keuzes zijn nu instellingen', array( 'De Schutse', 'https://www.youtube.com/@deschutsebaptistengemeente870/streams' ), array( $na['opties']['kagenda_naam']['option_value'], $na['opties']['kagenda_livestream_url']['option_value'] ) );
		unset( $na['opties']['kagenda_naam'], $na['opties']['kagenda_livestream_url'] );
		foreach ( array_keys( $voor ) as $deel ) {
			klopt( "$deel gelijk", $voor[ $deel ], $na[ $deel ] );
		}
		klopt( 'geen oude namen meer', array(), oude_namen() );
		klopt( 'oude geplande taak weg, nieuwe klaar', array( false, true ), array( wp_next_scheduled( 'bgds_cache_legen' ), false !== wp_next_scheduled( 'kagenda_cache_legen' ) ) );
		klopt( 'versie', array( '2', false ), array( strtok( get_option( 'kagenda_versie' ), '.' ), get_option( 'bgds_versie' ) ) );
		klopt( 'webadressen gelijk', get_option( 'overstap_adressen' ), array_map( 'get_permalink', get_posts( array( 'post_type' => array( 'kagenda_dienst', 'kagenda_activiteit' ), 'numberposts' => -1, 'fields' => 'ids', 'orderby' => 'ID' ) ) ) );
		wp_cache_flush();
		$begin   = $wpdb->num_queries;
		$website = website( Kerkagenda\Ical::class );
		$vragen  = $wpdb->num_queries - $begin;
		klopt( "databasevragen: $vragen, eerst " . get_option( 'overstap_vragen' ), true, $vragen <= get_option( 'overstap_vragen' ) + 2 );
		foreach ( $website as $naam => $html ) {
			$was = get_option( 'overstap_website' )[ $naam ];
			if ( 'knoppen' === $naam ) {
				$was = str_replace( 'de-schutse-', '', $was ); // Nieuwe abonnees krijgen het algemene adres.
			}
			klopt( "$naam gelijk, en gevuld", array( $was, true ), array( $html, strlen( $html ) > 500 ) );
		}
		foreach ( array( 'alles' => 'agenda', 'diensten' => 'diensten', 'agenda' => 'activiteiten' ) as $feed => $bestand ) {
			klopt( "abonnement $feed: oud, nieuw en zonder permalinks", array( $feed, $feed, $feed ), array( vraag( "/kalender/de-schutse-$bestand.ics" )['kagenda_ical'] ?? '', vraag( "/kalender/$bestand.ics" )['kagenda_ical'] ?? '', vraag( "/?bgds_ical=$feed" )['kagenda_ical'] ?? '' ) );
		}
		klopt( 'oud adres zonder permalinks', array( 'kagenda_dienst', 'ochtenddienst' ), array_values( array_intersect_key( vraag( '/?bgds_dienst=ochtenddienst' ), array( 'post_type' => 1, 'name' => 1 ) ) ) );
		$vragen = $wpdb->num_queries;
		Kerkagenda\Overstap::zet_over();
		klopt( 'daarna geen databasevragen meer', $vragen, $wpdb->num_queries );

		// Een oude reservekopie.
		$keuze = Kerkagenda\Reservekopie::importeer( '/uit/oud-kopie.zip', true );
		klopt( 'oude reservekopie: alles herkend', array( '1.39.0', 0, array() ), array( $keuze['versie'], $keuze['toegevoegd'], $keuze['mislukt'] ) );
		Kerkagenda\Reservekopie::wis();
		$keuze = Kerkagenda\Reservekopie::importeer( '/uit/oud-kopie.zip', true );
		klopt( 'oude reservekopie op een lege website', array( true, 0, 'De Schutse', 90 ), array( $keuze['toegevoegd'] >= 6, count( $keuze['mislukt'] ), get_option( 'kagenda_naam' ), (int) get_option( 'kagenda_dienst_duur' ) ) );
		$log = WP_CONTENT_DIR . '/debug.log';
		$log = file_exists( $log ) ? (string) file_get_contents( $log ) : '';
		klopt( 'geen PHP-meldingen', '', implode( "\n", array_slice( array_filter( explode( "\n", $log ), static fn( string $r ): bool => (bool) preg_match( '/kerkagenda|bgds|kagenda|database error/i', $r ) ), 0, 5 ) ) );
		break;
	case 'weer':
		// Iemand zet de oude per ongeluk weer aan; bij het volgende verzoek gaat die vanzelf uit.
		if ( 'zip' === $weg ) {
			update_option( 'overstap_na', gegevens(), false );
			klopt( 'oude weer aan', null, activate_plugin( OUD ) );
		}
		break;
	case 'uit':
		if ( 'zip' === $weg ) {
			klopt( 'oude gaat vanzelf uit', array( false, true ), array( is_plugin_active( OUD ), is_plugin_active( NIEUW ) ) );
		}
		break;
	case 'klaar':
		klopt( 'alleen de nieuwe geladen', array( false, true ), array( class_exists( 'DeSchutse\Ical' ), class_exists( 'Kerkagenda\Ical' ) ) );
		if ( 'zip' === $weg ) {
			klopt( 'gegevens ongemoeid', get_option( 'overstap_na' ), gegevens() );
			klopt( 'oude verwijderen wist niets', array( true, get_option( 'overstap_na' ) ), array( delete_plugins( array( OUD ) ), gegevens() ) );
		}
		echo "Klaar: overgestapt ($weg)\n";
		break;
}
if ( $fout ) {
	throw new Exception( 'Stap mislukt: ' . $stap );
}
