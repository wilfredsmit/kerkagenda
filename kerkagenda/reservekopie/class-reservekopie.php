<?php
namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

/**
 * Alle gegevens van Kerkagenda in één zip zetten, daaruit terugzetten, en alles wissen.
 *
 * In de zip zit kerkagenda.json met de gegevens, en een map met afbeeldingen. Terugzetten voegt alleen toe:
 * wat er al staat, blijft zoals het is. Daardoor kan het zonder gevaar opnieuw als het halverwege stopt.
 *
 * In het bestand staat met welke versie van Kerkagenda het is gemaakt. Uit een nieuwere versie wordt niets teruggezet;
 * een bestand uit een oudere versie wordt eerst omgezet, zie zet_om().
 */
final class Reservekopie {

	private const FORMAAT  = 'kerkagenda';
	private const VERSIE   = 5; // Opzet van het bestand. Ophogen als die verandert, met een stap in zet_om().
	private const GEGEVENS = 'kerkagenda.json';
	private const MAP      = 'afbeeldingen/';

	private const MAX_JSON  = 20 * MB_IN_BYTES;
	private const MAX_BEELD = 50 * MB_IN_BYTES;

	/** Kenmerk van een teruggezette afbeelding, zodat die er niet twee keer in komt. */
	private const KENMERK = '_kagenda_kenmerk';

	/** Alleen gewone afbeeldingen worden teruggezet. */
	private const SOORTEN = array(
		'jpg|jpeg|jpe' => 'image/jpeg',
		'png'          => 'image/png',
		'gif'          => 'image/gif',
		'webp'         => 'image/webp',
		'avif'         => 'image/avif',
	);

	/** @return array<string,Inhoudstype> Vakanties eerst, dan kloppen de activiteiten meteen. */
	private static function typen(): array {
		return array(
			Vakanties::TYPE    => new Vakanties(),
			Diensten::TYPE     => new Diensten(),
			Activiteiten::TYPE => new Activiteiten(),
		);
	}

	/** @return array<string,callable> Optie => controle. */
	private static function opties(): array {
		$opties = array( Kleuren::OPTIE => array( Kleuren::class, 'controleer' ) );
		foreach ( Instellingen::tabs() as $tab ) {
			$opties += $tab->opties();
		}
		return $opties;
	}

	/** @return array<string,int> Aantallen die bij alles verwijderen verdwijnen, dus ook uit de prullenbak. */
	public static function aantallen(): array {
		$aantallen = array();
		foreach ( array_keys( self::typen() ) as $type ) {
			$aantallen[ $type ] = array_sum( array_diff_key( (array) wp_count_posts( $type ), array( 'auto-draft' => 0 ) ) );
		}
		foreach ( array( Sprekers::TAXONOMIE, Medewerking::TAXONOMIE, Locaties::TAXONOMIE ) as $taxonomie ) {
			$aantallen[ 'lijst_' . $taxonomie ] = (int) wp_count_terms( array( 'taxonomy' => $taxonomie, 'hide_empty' => false ) );
		}
		return $aantallen;
	}

	private static function controleer_zip(): void {
		if ( ! class_exists( \ZipArchive::class ) ) {
			throw new \RuntimeException( __( 'De webhosting kan geen zip-bestanden maken of lezen. Vraag de hostingpartij om het PHP-onderdeel "zip" aan te zetten.', 'kerkagenda' ) );
		}
	}

	/**
	 * Schrijft de reservekopie naar $pad.
	 *
	 * @throws \RuntimeException Met een melding voor de beheerder.
	 */
	public static function exporteer( string $pad, bool $met_afbeeldingen = true ): void {
		self::controleer_zip();
		wp_raise_memory_limit( 'admin' );
		$zip = new \ZipArchive();
		if ( true !== $zip->open( $pad, \ZipArchive::CREATE | \ZipArchive::OVERWRITE ) ) {
			throw new \RuntimeException( __( 'De reservekopie kon niet worden gemaakt. Is de schijf van de website vol?', 'kerkagenda' ) );
		}
		$items = array();
		foreach ( self::typen() as $type ) {
			array_push( $items, ...$type->exporteer() );
		}
		$lijstbeelden = array();
		foreach ( Lijstafbeelding::lijsten() as $lijst ) {
			$termen = get_terms( array( 'taxonomy' => $lijst, 'hide_empty' => false, 'meta_key' => Lijstafbeelding::META ) ); // phpcs:ignore WordPress.DB.SlowDBQuery -- alleen bij exporteren.
			foreach ( is_array( $termen ) ? $termen : array() as $term ) {
				$nummer = Lijstafbeelding::nummer( $term->term_id );
				if ( $nummer ) {
					$lijstbeelden[] = array(
						'lijst'      => $lijst,
						'naam'       => self::gewoon( $term->name ),
						'afbeelding' => $nummer,
					);
				}
			}
		}
		$beelden = array();
		foreach ( array_unique( array_filter( array_column( array_merge( $items, $lijstbeelden ), 'afbeelding' ) ) ) as $nummer ) {
			$bestand = (string) get_attached_file( $nummer );
			if ( ! wp_attachment_is_image( $nummer ) || ! is_file( $bestand ) || ! is_readable( $bestand ) ) {
				$beelden[ $nummer ] = array( 'kenmerk' => '' ); // Bij terugzetten gemeld als ontbrekend.
				continue;
			}
			$naam               = $nummer . '-' . sanitize_file_name( wp_basename( $bestand ) );
			$beelden[ $nummer ] = array(
				'kenmerk' => sha1_file( $bestand ),
				'pad'     => (string) get_post_meta( $nummer, '_wp_attached_file', true ),
				'naam'    => $naam,
				'titel'   => get_post( $nummer )->post_title,
				'alt'     => (string) get_post_meta( $nummer, '_wp_attachment_image_alt', true ),
			);
			if ( $met_afbeeldingen ) {
				$zip->addFile( $bestand, self::MAP . $naam );
				$zip->setCompressionName( self::MAP . $naam, \ZipArchive::CM_STORE ); // Foto's worden er niet kleiner van.
			}
		}
		$instellingen = array();
		foreach ( array_keys( self::opties() ) as $optie ) {
			$waarde = get_option( $optie, null );
			if ( null !== $waarde ) {
				$instellingen[ $optie ] = $waarde;
			}
		}
		$locaties = get_terms( array( 'taxonomy' => Locaties::TAXONOMIE, 'hide_empty' => false ) );
		$json     = wp_json_encode(
			array(
				'formaat'      => self::FORMAAT,
				'versie'       => self::VERSIE,
				'kerkagenda'   => \Kerkagenda\VERSIE,
				'gemaakt'      => Tijd::nu()->format( 'c' ),
				'instellingen' => (object) $instellingen,
				'sprekers'     => array_map( array( self::class, 'gewoon' ), Sprekers::namen() ),
				'medewerking'  => array_map( array( self::class, 'gewoon' ), Medewerking::namen() ),
				'locaties'     => array_map(
					static fn( \WP_Term $term ): array => array(
						'naam'  => self::gewoon( $term->name ),
						'adres' => (string) get_term_meta( $term->term_id, Locaties::ADRES, true ),
					),
					is_array( $locaties ) ? $locaties : array()
				),
				'lijstbeelden' => $lijstbeelden,
				'items'        => $items,
				'afbeeldingen' => (object) $beelden,
			),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
		);
		// close() schrijft pas echt; dan blijkt ook of alles gelukt is.
		if ( ! is_string( $json ) || ! $zip->addFromString( self::GEGEVENS, $json ) || ! $zip->close() ) {
			throw new \RuntimeException( __( 'De reservekopie kon niet worden gemaakt. Is de schijf van de website vol?', 'kerkagenda' ) );
		}
	}

	/** WordPress bewaart "&" in een naam als "&amp;". */
	private static function gewoon( string $naam ): string {
		return html_entity_decode( $naam, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/**
	 * Zet een reservekopie terug, naast wat er al staat.
	 *
	 * @return array{versie:string,toegevoegd:int,bestond:int,mislukt:string[],locaties:string[],afbeeldingen:int} 'afbeeldingen' is het aantal dat ontbreekt.
	 * @throws \RuntimeException Met een melding; er is dan nog niets veranderd.
	 */
	public static function importeer( string $pad, bool $met_instellingen ): array {
		self::controleer_zip();
		$zip = new \ZipArchive();
		if ( true !== $zip->open( $pad, \ZipArchive::RDONLY ) ) {
			throw new \RuntimeException( __( 'Dit is geen zip-bestand, of het is beschadigd.', 'kerkagenda' ) );
		}
		try {
			$gegevens = self::lees( $zip );
			wp_raise_memory_limit( 'admin' );
			if ( function_exists( 'set_time_limit' ) ) {
				set_time_limit( 0 );
			}
			if ( $met_instellingen && is_array( $gegevens['instellingen'] ?? null ) ) {
				self::zet_instellingen( $gegevens['instellingen'] );
			}
			$resultaat             = array(
				'versie'       => $gegevens['kerkagenda'],
				'toegevoegd'   => 0,
				'bestond'      => 0,
				'mislukt'      => array(),
				'locaties'     => self::zet_lijsten( $gegevens ),
				'afbeeldingen' => 0,
			);
			$typen   = self::typen();
			$bekend  = array();
			$beelden = array();
			// Zet elke afbeelding één keer over, en telt wat ontbreekt.
			$haal = static function ( mixed $nummer ) use ( $zip, $gegevens, &$beelden, &$resultaat ): int {
				if ( ! is_int( $nummer ) || $nummer < 1 ) {
					return 0;
				}
				if ( ! isset( $beelden[ $nummer ] ) ) {
					$beeld              = $gegevens['afbeeldingen'][ $nummer ] ?? null;
					$beelden[ $nummer ] = is_array( $beeld ) ? self::zet_afbeelding( $zip, $beeld ) : 0;
					$resultaat['afbeeldingen'] += $beelden[ $nummer ] ? 0 : 1;
				}
				return $beelden[ $nummer ];
			};
			self::zet_lijstbeelden( $gegevens['lijstbeelden'] ?? null, $haal );
			foreach ( $typen as $type ) {
				foreach ( $type->exporteer() as $item ) {
					$bekend += array_fill_keys( self::sleutels( $item ), true );
				}
			}
			foreach ( $gegevens['items'] as $item ) {
				if ( ! is_array( $item ) || ! isset( $typen[ is_string( $item['type'] ?? null ) ? $item['type'] : '' ] ) ) {
					continue;
				}
				// Alleen vergelijken met wat er vooraf stond: twee gelijke items in het bestand horen er allebei in.
				if ( array_intersect_key( array_flip( self::sleutels( $item ) ), $bekend ) ) {
					++$resultaat['bestond'];
					continue;
				}
				if ( $typen[ $item['type'] ]->herstel( $item, $haal( $item['afbeelding'] ?? 0 ) ) ) {
					++$resultaat['toegevoegd'];
				} else {
					$resultaat['mislukt'][] = sanitize_text_field( is_string( $item['titel'] ?? null ) ? $item['titel'] : '' ) ?: '?';
				}
			}
			Cache::leeg();
			return $resultaat;
		} finally {
			$zip->close();
		}
	}

	/** @return array<string,mixed> */
	private static function lees( \ZipArchive $zip ): array {
		$info     = $zip->statName( self::GEGEVENS );
		$json     = $info && $info['size'] <= self::MAX_JSON ? $zip->getFromName( self::GEGEVENS, self::MAX_JSON ) : false;
		$gegevens = is_string( $json ) ? json_decode( $json, true, 32 ) : null;
		if ( ! is_array( $gegevens ) || self::FORMAAT !== ( $gegevens['formaat'] ?? '' ) || ! is_int( $gegevens['versie'] ?? null ) || ! is_array( $gegevens['items'] ?? null ) ) {
			throw new \RuntimeException( __( 'Dit is geen reservekopie van Kerkagenda. Kies het zip-bestand dat je bij Exporteren hebt gedownload.', 'kerkagenda' ) );
		}
		$versie = $gegevens['kerkagenda'] ?? null;
		if ( ! is_string( $versie ) || ! preg_match( '/^\d{1,4}(\.\d{1,4}){1,3}$/D', $versie ) || $gegevens['versie'] < 1 ) {
			throw new \RuntimeException( __( 'Er is niets geïmporteerd: in deze reservekopie staat geen geldig versienummer van Kerkagenda.', 'kerkagenda' ) );
		}
		if ( version_compare( $versie, \Kerkagenda\VERSIE, '>' ) ) {
			/* translators: 1: versie waarmee het bestand is gemaakt, 2: versie op deze website. */
			throw new \RuntimeException( sprintf( __( 'Er is niets geïmporteerd: deze reservekopie is gemaakt met Kerkagenda %1$s, en op deze website staat de oudere versie %2$s. Werk Kerkagenda hier eerst bij en probeer het dan opnieuw.', 'kerkagenda' ), $versie, \Kerkagenda\VERSIE ) );
		}
		if ( $gegevens['versie'] > self::VERSIE ) {
			throw new \RuntimeException( __( 'Er is niets geïmporteerd: deze reservekopie heeft een nieuwere opzet dan Kerkagenda op deze website kent. Werk Kerkagenda hier eerst bij.', 'kerkagenda' ) );
		}
		return self::zet_om( $gegevens );
	}

	/**
	 * Zet een bestand uit een oudere versie stap voor stap om naar de huidige opzet.
	 *
	 * @param array<string,mixed> $gegevens
	 * @return array<string,mixed>
	 */
	private static function zet_om( array $gegevens ): array {
		if ( $gegevens['versie'] < 5 ) {
			$gegevens = Overstap::reservekopie( $gegevens ); // Eerst, want de stappen hieronder kennen alleen de nieuwe namen.
		}
		if ( $gegevens['versie'] < 2 ) {
			// Tot 1.29.0 stond medewerking als regel bij de bijzonderheden.
			foreach ( $gegevens['items'] as &$item ) {
				if ( is_array( $item ) && Diensten::TYPE === ( $item['type'] ?? '' ) && is_array( $item['velden'] ?? null ) && is_string( $item['velden']['bijzonderheden'] ?? null ) ) {
					list( $item['velden']['medewerking'], $item['velden']['bijzonderheden'] ) = Medewerking::uit_tekst( $item['velden']['bijzonderheden'] );
				}
			}
			unset( $item );
		}
		if ( $gegevens['versie'] < 3 && is_array( $gegevens['instellingen'][ Kleuren::OPTIE ] ?? null ) ) {
			// Tot 1.33.0 hadden diensten en activiteiten dezelfde kleuren.
			$gegevens['instellingen'][ Kleuren::OPTIE ] = Kleuren::splits( $gegevens['instellingen'][ Kleuren::OPTIE ] );
		}
		if ( $gegevens['versie'] < 4 && is_array( $gegevens['instellingen'][ Kleuren::OPTIE ] ?? null ) ) {
			// Tot 1.37.0 hadden titel en omschrijving dezelfde kleur.
			$gegevens['instellingen'][ Kleuren::OPTIE ] = Kleuren::splits_tekst( $gegevens['instellingen'][ Kleuren::OPTIE ] );
		}
		return $gegevens;
	}

	/**
	 * Kenmerken waaraan een item te herkennen is: zelfde soort, dag en tijd, met dezelfde naam of hetzelfde webadres.
	 *
	 * @param array<string,mixed> $item
	 * @return string[]
	 */
	private static function sleutels( array $item ): array {
		$tekst  = static fn( mixed $waarde ): string => is_string( $waarde ) ? trim( $waarde ) : '';
		$velden = is_array( $item['velden'] ?? null ) ? $item['velden'] : array();
		$moment = $item['type'] . '|' . $tekst( $velden['datum'] ?? $velden['begindatum'] ?? '' ) . '|' . $tekst( $velden['begintijd'] ?? '' ) . '|';
		$adres  = $tekst( $item['adres'] ?? '' );
		return array_merge(
			array( $moment . 'naam|' . self::gewoon( sanitize_text_field( $tekst( $item['titel'] ?? '' ) ) ) ),
			'' !== $adres ? array( $moment . 'adres|' . $adres ) : array()
		);
	}

	/** @param array<string,mixed> $waarden */
	private static function zet_instellingen( array $waarden ): void {
		foreach ( self::opties() as $optie => $controle ) {
			if ( ! array_key_exists( $optie, $waarden ) ) {
				delete_option( $optie );
				continue;
			}
			// Een onjuiste waarde geeft hier de oude terug.
			update_option( $optie, $controle( $waarden[ $optie ] ) );
		}
	}

	/**
	 * Vult de lijsten met sprekers, medewerking en locaties aan.
	 *
	 * @param array<string,mixed> $gegevens
	 * @return string[] Locaties die hier al een ander adres hebben; dat blijft staan.
	 */
	private static function zet_lijsten( array $gegevens ): array {
		$schoon = static fn( mixed $naam ): string => is_string( $naam ) ? mb_substr( trim( sanitize_text_field( $naam ) ), 0, 200 ) : '';
		foreach ( array( 'sprekers' => Sprekers::TAXONOMIE, 'medewerking' => Medewerking::TAXONOMIE ) as $lijst => $taxonomie ) {
			foreach ( is_array( $gegevens[ $lijst ] ?? null ) ? $gegevens[ $lijst ] : array() as $naam ) {
				$naam = $schoon( $naam );
				if ( '' !== $naam && ! term_exists( wp_slash( $naam ), $taxonomie ) ) {
					wp_insert_term( wp_slash( $naam ), $taxonomie );
				}
			}
		}
		$anders = array();
		foreach ( is_array( $gegevens['locaties'] ?? null ) ? $gegevens['locaties'] : array() as $locatie ) {
			$naam  = $schoon( $locatie['naam'] ?? '' );
			$adres = Algemeentab::controleer_locatie( $locatie['adres'] ?? '' );
			if ( '' === $naam ) {
				continue;
			}
			$term = term_exists( wp_slash( $naam ), Locaties::TAXONOMIE ) ?: wp_insert_term( wp_slash( $naam ), Locaties::TAXONOMIE );
			if ( ! is_array( $term ) || '' === $adres ) {
				continue;
			}
			$oud = (string) get_term_meta( (int) $term['term_id'], Locaties::ADRES, true );
			if ( '' === $oud ) {
				update_term_meta( (int) $term['term_id'], Locaties::ADRES, wp_slash( $adres ) );
			} elseif ( $oud !== $adres ) {
				$anders[] = $naam;
			}
		}
		return $anders;
	}

	/**
	 * Zet afbeeldingen bij sprekers, medewerking en locaties die er hier nog geen hebben.
	 *
	 * @param callable(mixed):int $haal Geeft het nummer in deze mediabibliotheek, of 0.
	 */
	private static function zet_lijstbeelden( mixed $lijstbeelden, callable $haal ): void {
		foreach ( is_array( $lijstbeelden ) ? $lijstbeelden : array() as $beeld ) {
			if ( ! is_array( $beeld ) || ! in_array( $beeld['lijst'] ?? null, Lijstafbeelding::lijsten(), true ) || ! is_string( $beeld['naam'] ?? null ) || '' === $beeld['naam'] ) {
				continue;
			}
			$term = term_exists( wp_slash( $beeld['naam'] ), $beeld['lijst'] );
			if ( ! is_array( $term ) || Lijstafbeelding::nummer( (int) $term['term_id'] ) ) {
				continue;
			}
			$nummer = $haal( $beeld['afbeelding'] ?? 0 );
			if ( $nummer ) {
				update_term_meta( (int) $term['term_id'], Lijstafbeelding::META, $nummer );
			}
		}
	}

	/**
	 * Zoekt de afbeelding in de mediabibliotheek, of zet die er anders in.
	 *
	 * @param array<string,mixed> $beeld
	 * @return int 0 als het niet lukt.
	 */
	private static function zet_afbeelding( \ZipArchive $zip, array $beeld ): int {
		$tekst   = static fn( string $sleutel ): string => is_string( $beeld[ $sleutel ] ?? null ) ? $beeld[ $sleutel ] : '';
		$kenmerk = $tekst( 'kenmerk' );
		$naam    = wp_basename( $tekst( 'naam' ) );
		if ( ! preg_match( '/^[0-9a-f]{40}$/D', $kenmerk ) || '' === $naam ) {
			return 0;
		}
		foreach ( array( '_wp_attached_file' => $tekst( 'pad' ), self::KENMERK => $kenmerk ) as $sleutel => $waarde ) {
			$ids = get_posts(
				array(
					'post_type'      => 'attachment',
					'post_status'    => 'inherit',
					'posts_per_page' => 5,
					'fields'         => 'ids',
					'meta_key'       => $sleutel, // phpcs:ignore WordPress.DB.SlowDBQuery -- alleen bij terugzetten.
					'meta_value'     => $waarde, // phpcs:ignore WordPress.DB.SlowDBQuery -- alleen bij terugzetten.
				)
			);
			foreach ( $ids as $id ) {
				$bestand = (string) get_attached_file( $id );
				// Verkleint WordPress een grote foto, dan wijkt het bestand af van het kenmerk; het eigen kenmerk is dan genoeg.
				if ( wp_attachment_is_image( $id ) && is_file( $bestand ) && ( self::KENMERK === $sleutel || sha1_file( $bestand ) === $kenmerk ) ) {
					return $id;
				}
			}
		}
		$info  = $zip->statName( self::MAP . $naam );
		$bytes = $info && $info['size'] > 0 && $info['size'] <= self::MAX_BEELD ? $zip->getFromName( self::MAP . $naam, self::MAX_BEELD ) : false;
		if ( ! is_string( $bytes ) || sha1( $bytes ) !== $kenmerk ) {
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$tijdelijk = wp_tempnam( $naam );
		if ( ! $tijdelijk || strlen( $bytes ) !== file_put_contents( $tijdelijk, $bytes ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions -- tijdelijk bestand.
			return 0;
		}
		$naam = (string) preg_replace( '/^\d+-/', '', $naam );
		if ( ! wp_check_filetype_and_ext( $tijdelijk, $naam, self::SOORTEN )['type'] ) {
			wp_delete_file( $tijdelijk );
			return 0;
		}
		$id = media_handle_sideload(
			array(
				'name'     => $naam,
				'tmp_name' => $tijdelijk,
			),
			0,
			null,
			array( 'post_title' => wp_slash( sanitize_text_field( $tekst( 'titel' ) ) ) )
		);
		if ( is_file( $tijdelijk ) ) {
			wp_delete_file( $tijdelijk );
		}
		if ( is_wp_error( $id ) ) {
			return 0;
		}
		update_post_meta( $id, self::KENMERK, $kenmerk );
		if ( '' !== $tekst( 'alt' ) ) {
			update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( sanitize_text_field( $tekst( 'alt' ) ) ) );
		}
		return $id;
	}

	/** Wist alles voorgoed: ook concepten, de prullenbak en de instellingen. Afbeeldingen blijven in de mediabibliotheek. */
	public static function wis(): void {
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 0 );
		}
		$ids = get_posts(
			array(
				'post_type'      => array_keys( self::typen() ),
				'post_status'    => array_keys( get_post_stati() ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		foreach ( $ids as $id ) {
			wp_delete_post( $id, true );
		}
		foreach ( array( Sprekers::TAXONOMIE, Medewerking::TAXONOMIE, Locaties::TAXONOMIE ) as $taxonomie ) {
			$termen = get_terms( array( 'taxonomy' => $taxonomie, 'hide_empty' => false, 'fields' => 'ids' ) );
			foreach ( is_array( $termen ) ? $termen : array() as $term ) {
				wp_delete_term( $term, $taxonomie );
			}
		}
		foreach ( array_keys( self::opties() ) as $optie ) {
			delete_option( $optie );
		}
		Cache::leeg();
	}
}
