<?php
namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

/**
 * Overstap vanaf Kerkagenda 1.x. Alleen hier staan nog de oude namen.
 *
 * Tot 2.0.0 stond de plug-in in een andere map en begonnen alle namen met "bgds". De gegevens worden één keer omgezet;
 * codes, blokken en adressen die al op pagina's, in agenda-apps of op andere websites staan, blijven werken.
 */
final class Overstap {

	private const PLUGIN = 'baptistengemeente-de-schutse/kerkagenda.php';
	private const VERSIE = 'bgds_versie';
	private const TAAK   = 'bgds_cache_legen';

	/** Wat vóór 2.0.0 vaststond en nu een instelling is. Wie overstapt, houdt dat. */
	private const LIVESTREAM = 'https://www.youtube.com/@deschutsebaptistengemeente870/streams';
	private const KERK       = 'De Schutse';

	/** Oude adressen van de agenda-abonnementen, zie Ical. */
	private const FEEDS = array(
		'alles'    => 'de-schutse-agenda.ics',
		'diensten' => 'de-schutse-diensten.ics',
		'agenda'   => 'de-schutse-activiteiten.ics',
	);

	private const BLOKKEN = array( 'agenda', 'overzicht', 'abonneren', 'dienstenlijst', 'eerstvolgende-dienst', 'dienst-details', 'activiteitenlijst', 'activiteit-details' );

	/** Is de omzetting mislukt, dan volgt bij het volgende verzoek een nieuwe poging. */
	private static bool $gelukt = true;

	public static function start(): void {
		add_action( 'init', array( self::class, 'zet_over' ), 0 );
		add_action( 'init', array( self::class, 'oude_adressen' ), 12 );
		add_action( 'init', array( self::class, 'oude_blokken' ), 13 );
		add_filter( 'query_vars', static fn( array $namen ): array => array_merge( $namen, array( 'bgds_ical', 'bgds_dienst', 'bgds_activiteit' ) ) );
		add_filter( 'request', array( self::class, 'oude_vraag' ) );
		add_action( 'kagenda_paginacache_legen', static fn() => do_action( 'bgds_paginacache_legen' ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- oude naam.
		foreach ( Codes::namen() as $code ) {
			add_shortcode( str_replace( 'kerkagenda_', 'bgds_', $code ), static fn( array|string $instellingen, ?string $inhoud = null ): string => Codes::voer_uit( $instellingen, $inhoud, $code ) );
		}
	}

	/**
	 * Zet de oude plug-in uit als die nog aanstaat. Zijn gegevens blijven staan; dit verzoek maakt hij nog af.
	 *
	 * @return bool Stond de oude nog aan? Dan mag deze nu nog niet starten.
	 */
	public static function zet_oude_uit(): bool {
		if ( ! defined( 'DeSchutse\VERSIE' ) ) {
			return false;
		}
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		deactivate_plugins( self::PLUGIN, true );
		return true;
	}

	/** De nieuwe naam: "_bgds_datum" wordt "_kagenda_datum". Andere namen blijven gelijk. */
	public static function nieuw( string $naam ): string {
		return (string) preg_replace( '/^(_?)bgds_/', '$1kagenda_', $naam );
	}

	/**
	 * Een reservekopie van vóór 2.0.0 met de nieuwe namen.
	 *
	 * @param array<string,mixed> $gegevens
	 * @return array<string,mixed>
	 */
	public static function reservekopie( array $gegevens ): array {
		foreach ( array( 'items' => 'type', 'lijstbeelden' => 'lijst' ) as $deel => $veld ) {
			foreach ( is_array( $gegevens[ $deel ] ?? null ) ? $gegevens[ $deel ] : array() as $nummer => $rij ) {
				if ( is_array( $rij ) && is_string( $rij[ $veld ] ?? null ) ) {
					$gegevens[ $deel ][ $nummer ][ $veld ] = self::nieuw( $rij[ $veld ] );
				}
			}
		}
		if ( is_array( $gegevens['instellingen'] ?? null ) ) {
			$opties = array();
			foreach ( $gegevens['instellingen'] as $optie => $waarde ) {
				$opties[ self::nieuw( (string) $optie ) ] = $waarde;
			}
			// Deze stonden toen nog niet in het bestand als ze niet waren gewijzigd.
			$gegevens['instellingen'] = $opties + array(
				Dienstentab::LIVESTREAM => self::LIVESTREAM,
				Algemeentab::NAAM       => self::KERK,
			);
		}
		return $gegevens;
	}

	public static function gelukt(): bool {
		return self::$gelukt;
	}

	/**
	 * Geeft alle gegevens de nieuwe naam, na installatie of update. De nummers van diensten en activiteiten blijven gelijk,
	 * en daarmee hun webadres en de afspraken bij abonnees.
	 *
	 * Rechtstreeks in de database, want de oude soorten bestaan voor WordPress niet meer. Elke stap doet niets als hij al is gedaan:
	 * na een onderbreking, of bij twee bezoekers tegelijk, komt alles toch goed.
	 */
	public static function zet_over(): void {
		global $wpdb;
		if ( VERSIE === get_option( 'kagenda_versie' ) ) {
			return;
		}
		if ( false !== get_option( self::VERSIE ) ) {
			// Doet niets als er al iets is gekozen; gaat hieronder mee met de andere instellingen.
			add_option( 'bgds_livestream_url', self::LIVESTREAM );
			add_option( 'bgds_naam', self::KERK );
		}

		$aantal = 0;
		foreach ( array( Diensten::TYPE, Activiteiten::TYPE, Vakanties::TYPE ) as $type ) {
			$oud     = str_replace( 'kagenda_', 'bgds_', $type );
			$aantal += self::wijzig( $wpdb->posts, 'post_type', $oud, $type );
			$aantal += self::wijzig( $wpdb->posts, 'post_name', "single-$oud", "single-$type", array( 'post_type' => 'wp_template' ) );
			$aantal += self::wijzig( $wpdb->postmeta, 'meta_value', $oud, $type, array( 'meta_key' => '_menu_item_object' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- eenmalig.
		}
		foreach ( array( Sprekers::TAXONOMIE, Medewerking::TAXONOMIE, Locaties::TAXONOMIE ) as $taxonomie ) {
			$aantal += self::wijzig( $wpdb->term_taxonomy, 'taxonomy', str_replace( 'kagenda_', 'bgds_', $taxonomie ), $taxonomie );
		}
		foreach ( array( array( $wpdb->postmeta, '_bgds_' ), array( $wpdb->termmeta, 'bgds_' ) ) as list( $tabel, $begin ) ) {
			foreach ( self::namen( $tabel, 'meta_key', $begin ) as $naam ) {
				$aantal += self::wijzig( $tabel, 'meta_key', $naam, self::nieuw( $naam ) );
			}
		}
		$aantal += self::zet_opties_over();

		if ( $aantal ) {
			wp_cache_flush(); // Ook een blijvende cache, zoals Redis, kent alleen de oude namen.
		}
		wp_clear_scheduled_hook( self::TAAK );
	}

	private static function zet_opties_over(): int {
		global $wpdb;
		$aantal = 0;
		$opties = self::namen( $wpdb->options, 'option_name', 'bgds_' );
		// De versie als laatste: zolang die er staat, is het niet klaar.
		usort( $opties, static fn( string $a, string $b ): int => ( self::VERSIE === $a ) <=> ( self::VERSIE === $b ) );
		foreach ( $opties as $optie ) {
			$nieuw = self::nieuw( $optie );
			if ( in_array( $nieuw, self::namen( $wpdb->options, 'option_name', $nieuw ), true ) ) {
				$aantal += (int) $wpdb->delete( $wpdb->options, array( 'option_name' => $optie ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- de nieuwe instelling gaat voor.
			} else {
				$aantal += self::wijzig( $wpdb->options, 'option_name', $optie, $nieuw );
			}
		}
		return $aantal;
	}

	/** @return string[] Alle namen in deze kolom die zo beginnen. */
	private static function namen( string $tabel, string $kolom, string $begin ): array {
		global $wpdb;
		$namen = $wpdb->get_col( $wpdb->prepare( 'SELECT DISTINCT %i FROM %i WHERE %i LIKE %s', $kolom, $tabel, $kolom, $wpdb->esc_like( $begin ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- eenmalig.
		if ( '' !== $wpdb->last_error ) {
			self::$gelukt = false;
		}
		return $namen;
	}

	/** @param array<string,string> $en Extra voorwaarden. */
	private static function wijzig( string $tabel, string $kolom, string $oud, string $nieuw, array $en = array() ): int {
		global $wpdb;
		$aantal = $wpdb->update( $tabel, array( $kolom => $nieuw ), array( $kolom => $oud ) + $en ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- eenmalig.
		if ( false === $aantal ) {
			self::$gelukt = false;
		}
		return (int) $aantal;
	}

	/** Bestaande abonnees houden hun adres; nieuwe krijgen dat uit Ical. */
	public static function oude_adressen(): void {
		foreach ( self::FEEDS as $feed => $bestand ) {
			add_rewrite_rule( '^kalender/' . preg_quote( $bestand, '#' ) . '$', 'index.php?' . Ical::VAR . '=' . $feed, 'top' );
		}
	}

	/**
	 * Adressen van een website zonder mooie permalinks, zoals ?bgds_ical=alles.
	 *
	 * @param array<string,mixed> $vraag
	 * @return array<string,mixed>
	 */
	public static function oude_vraag( array $vraag ): array {
		if ( isset( $vraag['bgds_ical'] ) ) {
			$vraag[ Ical::VAR ] = $vraag['bgds_ical'];
		}
		foreach ( array( Diensten::TYPE, Activiteiten::TYPE ) as $type ) {
			$naam = $vraag[ str_replace( 'kagenda_', 'bgds_', $type ) ] ?? null;
			if ( is_string( $naam ) && '' !== $naam ) {
				$vraag['post_type'] = $type;
				$vraag['name']      = sanitize_title( $naam );
			}
		}
		return array_diff_key( $vraag, array_flip( array( 'bgds_ical', 'bgds_dienst', 'bgds_activiteit' ) ) );
	}

	/** Blokken die al op een pagina staan. In de editor zijn ze niet meer te kiezen, wel om te zetten naar het nieuwe blok. */
	public static function oude_blokken(): void {
		$register = \WP_Block_Type_Registry::get_instance();
		wp_register_script( 'kagenda-oude-blokken', plugins_url( 'overstap/blokken.js', BESTAND ), array( 'kagenda-agenda-blokken', 'kagenda-diensten-blokken', 'kagenda-activiteiten-blokken' ), VERSIE, true );
		foreach ( self::BLOKKEN as $naam ) {
			$blok = $register->get_registered( "kagenda/$naam" );
			if ( ! $blok || $register->is_registered( "bgds/$naam" ) ) {
				continue;
			}
			register_block_type(
				"bgds/$naam",
				array(
					'api_version'           => $blok->api_version,
					'title'                 => $blok->title,
					'category'              => $blok->category,
					'icon'                  => $blok->icon,
					'attributes'            => $blok->attributes,
					'uses_context'          => $blok->uses_context,
					'supports'              => array( 'inserter' => false ) + $blok->supports,
					'style_handles'         => $blok->style_handles,
					'editor_script_handles' => array( 'kagenda-oude-blokken' ),
					'render_callback'       => $blok->render_callback,
				)
			);
		}
	}
}
