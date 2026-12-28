<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Diensten: contenttype, velden, beheerlijst en opvragen.
 */
final class Diensten extends Inhoudstype {

	public const TYPE = 'bgds_dienst';

	protected const DATUM_IN_ADRES = true;

	// Afgeleid veld om op te zoeken, net als META_START; altijd lokale tijd.
	private const META_EINDE = '_bgds_einde';

	/** De video is de opname van die ene dienst. */
	protected const NIET_DUPLICEREN = array( '_bgds_datum', self::META_EINDE, '_bgds_video' );

	private const META = array(
		'datum'            => '_bgds_datum',
		'begintijd'        => '_bgds_begintijd',
		'eindtijd'         => '_bgds_eindtijd',
		'thema'            => '_bgds_thema',
		'bijzonderheden'   => '_bgds_bijzonderheden',
		'livestream'       => '_bgds_livestream',
		'video'            => '_bgds_video',
	);

	public function start(): void {
		parent::start();
		add_action( 'add_option_' . Dienstentab::DUUR, array( self::class, 'werk_einde_bij' ), 10, 0 );
		add_action( 'update_option_' . Dienstentab::DUUR, array( self::class, 'werk_einde_bij' ), 10, 0 );
	}

	public function registreer(): void {
		register_post_type(
			self::TYPE,
			array(
				'labels'          => array(
					'name'                     => __( 'Diensten', 'baptistengemeente-de-schutse' ),
					'featured_image'           => __( 'Afbeelding', 'baptistengemeente-de-schutse' ),
					'set_featured_image'       => __( 'Afbeelding kiezen', 'baptistengemeente-de-schutse' ),
					'remove_featured_image'    => __( 'Afbeelding weghalen', 'baptistengemeente-de-schutse' ),
					'use_featured_image'       => __( 'Als afbeelding gebruiken', 'baptistengemeente-de-schutse' ),
					'menu_name'                => __( 'Kerkagenda', 'baptistengemeente-de-schutse' ),
					'singular_name'            => __( 'Dienst', 'baptistengemeente-de-schutse' ),
					'add_new'                  => __( 'Nieuwe dienst', 'baptistengemeente-de-schutse' ),
					'add_new_item'             => __( 'Nieuwe dienst toevoegen', 'baptistengemeente-de-schutse' ),
					'edit_item'                => __( 'Dienst bewerken', 'baptistengemeente-de-schutse' ),
					'new_item'                 => __( 'Nieuwe dienst', 'baptistengemeente-de-schutse' ),
					'view_item'                => __( 'Dienst bekijken', 'baptistengemeente-de-schutse' ),
					'search_items'             => __( 'Diensten zoeken', 'baptistengemeente-de-schutse' ),
					'not_found'                => __( 'Geen diensten gevonden.', 'baptistengemeente-de-schutse' ),
					'not_found_in_trash'       => __( 'Geen diensten in de prullenbak.', 'baptistengemeente-de-schutse' ),
					'all_items'                => __( 'Diensten', 'baptistengemeente-de-schutse' ),
				),
				'public'          => true,
				'show_in_rest'    => false,
				'has_archive'     => false,
				'menu_icon'       => 'dashicons-calendar-alt',
				'menu_position'   => 20,
				'supports'        => array( 'title', 'thumbnail' ),
				'taxonomies'      => array( Sprekers::TAXONOMIE, Medewerking::TAXONOMIE, Locaties::TAXONOMIE ),
				'capability_type' => 'page',
				'map_meta_cap'    => true,
				'rewrite'         => array(
					'slug'       => 'diensten',
					'with_front' => false,
				),
			)
		);
	}

	protected function velden(): array {
		return array(
			'datum'          => array(
				'groep' => __( 'Wanneer', 'baptistengemeente-de-schutse' ),
				'label'     => __( 'Datum', 'baptistengemeente-de-schutse' ),
				'soort'     => 'date',
				'verplicht' => true,
			),
			'begintijd'      => array(
				'label'     => __( 'Begintijd', 'baptistengemeente-de-schutse' ),
				'soort'     => 'time',
				'verplicht' => true,
			),
			'eindtijd'       => array(
				'label'  => __( 'Eindtijd', 'baptistengemeente-de-schutse' ),
				'soort'  => 'time',
				/* translators: %d: aantal minuten. */
				'uitleg' => sprintf( __( 'Laat leeg als die niet vaststaat; dan rekenen we %d minuten.', 'baptistengemeente-de-schutse' ), Dienstentab::duur() ),
			),
			'spreker'        => array(
				'groep' => __( 'Wie', 'baptistengemeente-de-schutse' ),
				'label'  => __( 'Spreker', 'baptistengemeente-de-schutse' ),
				'soort'  => 'text',
				'opties' => is_admin() ? Sprekers::namen() : array(),
				'uitleg' => __( 'Kies een bekende naam of typ een nieuwe.', 'baptistengemeente-de-schutse' ),
			),
			'medewerking'    => array(
				'label'  => __( 'Medewerking', 'baptistengemeente-de-schutse' ),
				'soort'  => 'text',
				'opties' => is_admin() ? Medewerking::namen() : array(),
				'uitleg' => __( 'Bijvoorbeeld een koor of combo. Kies een bekende naam of typ een nieuwe. Leeg laten mag.', 'baptistengemeente-de-schutse' ),
			),
			'thema'          => array(
				'groep' => __( 'Inhoud', 'baptistengemeente-de-schutse' ),
				'label' => __( 'Thema', 'baptistengemeente-de-schutse' ),
				'soort' => 'text',
			),
			'bijzonderheden' => array(
				'label'  => __( 'Bijzonderheden', 'baptistengemeente-de-schutse' ),
				'soort'  => 'tekstvak',
				'opmaak' => true,
				'uitleg' => __( 'Bijvoorbeeld avondmaal, doop of koffie na de dienst. Een lege regel begint een nieuwe alinea. Selecteer tekst en klik op een knop voor vet (<strong>) of cursief (<em>).', 'baptistengemeente-de-schutse' ),
			),
			'locatie'        => array(
				'groep' => __( 'Waar', 'baptistengemeente-de-schutse' ),
				'label'  => __( 'Locatie', 'baptistengemeente-de-schutse' ),
				'soort'  => 'text',
				'opties' => is_admin() ? Locaties::namen() : array(),
				'uitleg' => __( 'Kies een bekende locatie of typ een nieuwe; het adres vul je in bij Kerkagenda > Locaties. Leeg is het adres van de kerk.', 'baptistengemeente-de-schutse' ),
			),
			'livestream'     => array(
				'groep' => __( 'Online', 'baptistengemeente-de-schutse' ),
				'label'  => __( 'Livestream', 'baptistengemeente-de-schutse' ),
				'soort'  => 'vinkje',
				'tekst'  => __( 'Bekijk de dienst online', 'baptistengemeente-de-schutse' ),
				'uitleg' => __( 'Toont een link met deze tekst op de website. De link gaat naar:', 'baptistengemeente-de-schutse' ),
				'link'   => Dienstentab::livestream(),
			),
			'video'          => array(
				'label'  => __( 'Video van deze dienst', 'baptistengemeente-de-schutse' ),
				'soort'  => 'url',
				'uitleg' => __( 'Niet verplicht. De YouTube-link van deze ene dienst, om de opname op de website zelf af te spelen.', 'baptistengemeente-de-schutse' ),
			),
		);
	}

	public function controleer( array $invoer ): array {
		$fouten = array();
		if ( ! Tijd::is_datum( $invoer['datum'] ) ) {
			$fouten[] = __( 'Vul een geldige datum in.', 'baptistengemeente-de-schutse' );
		}
		if ( ! Tijd::is_tijd( $invoer['begintijd'] ) ) {
			$fouten[] = __( 'Vul een geldige begintijd in.', 'baptistengemeente-de-schutse' );
		}
		if ( '' !== $invoer['eindtijd'] ) {
			if ( ! Tijd::is_tijd( $invoer['eindtijd'] ) ) {
				$fouten[] = __( 'Vul een geldige eindtijd in of laat het veld leeg.', 'baptistengemeente-de-schutse' );
			} elseif ( $invoer['eindtijd'] <= $invoer['begintijd'] ) {
				$fouten[] = __( 'De eindtijd moet na de begintijd liggen.', 'baptistengemeente-de-schutse' );
			}
		}
		if ( '' !== $invoer['video'] ) {
			$video = Video::normaliseer( $invoer['video'] );
			if ( null === $video ) {
				$fouten[] = __( 'De YouTube-link wijst niet naar een video.', 'baptistengemeente-de-schutse' );
			} else {
				$invoer['video'] = $video;
			}
		}
		$invoer['thema']       = mb_substr( $invoer['thema'], 0, 200 );
		$invoer['spreker']     = mb_substr( $invoer['spreker'], 0, 200 );
		$invoer['medewerking'] = mb_substr( $invoer['medewerking'], 0, 200 );
		$invoer['locatie']     = mb_substr( $invoer['locatie'], 0, 200 );
		return array( $invoer, $fouten );
	}

	protected function bewaar( int $post_id, array $waarden ): void {
		foreach ( self::META as $veld => $sleutel ) {
			if ( '' === $waarden[ $veld ] ) {
				delete_post_meta( $post_id, $sleutel );
			} else {
				update_post_meta( $post_id, $sleutel, wp_slash( $waarden[ $veld ] ) );
			}
		}
		$start = Tijd::lees( $waarden['datum'] . ' ' . $waarden['begintijd'] );
		$einde = '' !== $waarden['eindtijd']
			? Tijd::lees( $waarden['datum'] . ' ' . $waarden['eindtijd'] )
			: $start->modify( '+' . Dienstentab::duur() . ' minutes' );
		update_post_meta( $post_id, self::META_START, $start->format( Tijd::OPSLAG ) );
		update_post_meta( $post_id, self::META_EINDE, $einde->format( Tijd::OPSLAG ) );

		wp_set_object_terms( $post_id, '' === $waarden['spreker'] ? array() : array( $waarden['spreker'] ), Sprekers::TAXONOMIE );
		wp_set_object_terms( $post_id, '' === $waarden['medewerking'] ? array() : array( $waarden['medewerking'] ), Medewerking::TAXONOMIE );
		Locaties::koppel( $post_id, $waarden['locatie'] );
	}

	/**
	 * Maakt een nieuwe dienst buiten het formulier om, zoals bij importeren.
	 *
	 * @param array<string,mixed> $waarden   Goedgekeurd door controleer().
	 * @param int                 $afbeelding Nummer in de mediabibliotheek, of 0.
	 */
	public function maak( string $titel, array $waarden, bool $publiceer, int $afbeelding = 0 ): bool {
		$id = wp_insert_post(
			array(
				'post_type'   => self::TYPE,
				'post_status' => 'draft',
				'post_title'  => wp_slash( $titel ),
			)
		);
		if ( ! $id ) {
			return false;
		}
		$this->bewaar( $id, $waarden );
		if ( $afbeelding ) {
			set_post_thumbnail( $id, $afbeelding );
		}
		// Pas nu de datum bekend is, volgt het webadres; en zo staat een dienst nooit half op de website.
		return 0 !== wp_update_post(
			array(
				'ID'          => $id,
				'post_status' => $publiceer ? 'publish' : 'draft',
			)
		);
	}

	/**
	 * Alle diensten op een dag, ook concepten.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function op_datum( string $datum ): array {
		$ids = get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => self::META['datum'], // phpcs:ignore WordPress.DB.SlowDBQuery -- alleen bij importeren.
				'meta_value'     => $datum, // phpcs:ignore WordPress.DB.SlowDBQuery -- alleen bij importeren.
			)
		);
		return array_values( array_filter( array_map( array( self::class, 'gegevens' ), self::laad( $ids ) ) ) );
	}

	/** Na een andere standaardduur: opnieuw berekenen wanneer komende diensten zonder eindtijd afgelopen zijn. */
	public static function werk_einde_bij(): void {
		$ids = get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- alleen na een gewijzigde instelling.
					array(
						'key'     => self::META_EINDE,
						'value'   => Tijd::nu()->format( Tijd::OPSLAG ),
						'compare' => '>',
					),
					array(
						'key'     => self::META['eindtijd'],
						'compare' => 'NOT EXISTS',
					),
				),
			)
		);
		foreach ( $ids as $id ) {
			$start = Tijd::lees( (string) get_post_meta( $id, self::META_START, true ) );
			if ( $start ) {
				update_post_meta( $id, self::META_EINDE, $start->modify( '+' . Dienstentab::duur() . ' minutes' )->format( Tijd::OPSLAG ) );
			}
		}
	}

	protected function waarde( int $post_id, string $veld ): string {
		if ( 'spreker' === $veld ) {
			return Sprekers::van( $post_id );
		}
		if ( 'medewerking' === $veld ) {
			return Medewerking::van( $post_id );
		}
		if ( 'locatie' === $veld ) {
			return Locaties::van( $post_id );
		}
		if ( 'auto-draft' === get_post_status( $post_id ) ) {
			$standaard = array(
				'begintijd'  => Dienstentab::begintijd(),
				'livestream' => '1', // Diensten worden standaard gestreamd.
			);
			if ( isset( $standaard[ $veld ] ) ) {
				return $standaard[ $veld ];
			}
		}
		return (string) get_post_meta( $post_id, self::META[ $veld ], true );
	}

	protected function standaardtitel(): string {
		return __( 'Dienst', 'baptistengemeente-de-schutse' );
	}

	/**
	 * Gegevens van een dienst om te tonen, of null als datum of tijd ontbreekt.
	 *
	 * @return array<string,mixed>|null
	 */
	public static function gegevens( int $post_id ): ?array {
		$start = Tijd::lees( (string) get_post_meta( $post_id, self::META_START, true ) );
		$einde = Tijd::lees( (string) get_post_meta( $post_id, self::META_EINDE, true ) );
		if ( self::TYPE !== get_post_type( $post_id ) || ! $start || ! $einde ) {
			return null;
		}
		return array(
			'id'             => $post_id,
			'titel'          => get_the_title( $post_id ),
			'url'            => (string) get_permalink( $post_id ),
			'start'          => $start,
			'einde'          => $einde,
			'heeft_eindtijd' => '' !== (string) get_post_meta( $post_id, self::META['eindtijd'], true ),
			'spreker'        => Sprekers::van( $post_id ),
			'medewerking'    => Medewerking::van( $post_id ),
			'thema'          => (string) get_post_meta( $post_id, self::META['thema'], true ),
			'bijzonderheden' => (string) get_post_meta( $post_id, self::META['bijzonderheden'], true ),
			'locatie'        => Locaties::volledig( $post_id ),
			'livestream'     => '1' === get_post_meta( $post_id, self::META['livestream'], true ),
			'video'          => (string) get_post_meta( $post_id, self::META['video'], true ),
		);
	}

	/**
	 * Gepubliceerde diensten die nog niet voorbij zijn, of juist wel; met een naam alleen die van deze spreker.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function zoek( bool $komend, int $aantal, ?\DateTimeImmutable $nu = null, string $spreker = '' ): array {
		$nu  = $nu ?? Tijd::nu();
		$ids = get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => 'publish',
				'has_password'   => false,
				'posts_per_page' => $aantal,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- klein aantal diensten.
					'start' => array(
						'key'     => self::META_START,
						'compare' => 'EXISTS',
					),
					'einde' => array(
						'key'     => self::META_EINDE,
						'value'   => $nu->format( Tijd::OPSLAG ),
						'compare' => $komend ? '>' : '<=',
					),
				),
				'orderby'        => array(
					'start' => $komend ? 'ASC' : 'DESC',
					'ID'    => 'ASC',
				),
			) + ( '' === $spreker ? array() : array(
				'tax_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- klein aantal diensten.
					array(
						'taxonomy' => Sprekers::TAXONOMIE,
						'field'    => 'name',
						'terms'    => array( $spreker ),
					),
				),
			) )
		);
		return array_values( array_filter( array_map( array( self::class, 'gegevens' ), self::laad( $ids ) ) ) );
	}

	/**
	 * Gepubliceerde diensten die (deels) binnen een periode vallen, op volgorde van tijd.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function tussen( \DateTimeImmutable $van, \DateTimeImmutable $tot ): array {
		$ids = get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => 'publish',
				'has_password'   => false,
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- klein aantal diensten.
					'start' => array(
						'key'     => self::META_START,
						'value'   => $tot->setTimezone( Tijd::zone() )->format( Tijd::OPSLAG ),
						'compare' => '<',
					),
					'einde' => array(
						'key'     => self::META_EINDE,
						'value'   => $van->setTimezone( Tijd::zone() )->format( Tijd::OPSLAG ),
						'compare' => '>',
					),
				),
				'orderby'        => array( 'start' => 'ASC' ),
			)
		);
		return array_values( array_filter( array_map( array( self::class, 'gegevens' ), self::laad( $ids ) ) ) );
	}

	/**
	 * "Locatie: Grote Kerk, Markt 1" als de dienst ergens anders is, anders leeg.
	 *
	 * @param array<string,mixed> $dienst
	 */
	public static function elders( array $dienst ): string {
		/* translators: %s: adres. */
		return '' !== $dienst['locatie'] ? sprintf( __( 'Locatie: %s', 'baptistengemeente-de-schutse' ), Detailpagina::regel( $dienst['locatie'] ) ) : '';
	}

	/** "Medewerking: Combo", of leeg. @param array<string,mixed> $dienst */
	public static function met( array $dienst ): string {
		/* translators: %s: wie er meewerkt, bijvoorbeeld Combo. */
		return '' !== $dienst['medewerking'] ? sprintf( __( 'Medewerking: %s', 'baptistengemeente-de-schutse' ), $dienst['medewerking'] ) : '';
	}

	/** Zet na de update naar 1.29.0 eenmalig regels als "Medewerking: Combo" uit de bijzonderheden in het eigen veld. */
	public static function neem_medewerking_over(): void {
		$ids = get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => array_keys( get_post_stati() ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- eenmalig na een update.
					array(
						'key'     => self::META['bijzonderheden'],
						'value'   => 'Medewerking',
						'compare' => 'LIKE',
					),
				),
			)
		);
		foreach ( $ids as $id ) {
			list( $medewerking, $tekst ) = Medewerking::uit_tekst( (string) get_post_meta( $id, self::META['bijzonderheden'], true ) );
			// Pas uit de tekst halen als het echt in het nieuwe veld staat.
			if ( '' === $medewerking || '' !== Medewerking::van( $id ) || ! is_array( wp_set_object_terms( $id, array( $medewerking ), Medewerking::TAXONOMIE ) ) || '' === Medewerking::van( $id ) ) {
				continue;
			}
			if ( '' === $tekst ) {
				delete_post_meta( $id, self::META['bijzonderheden'] );
			} else {
				update_post_meta( $id, self::META['bijzonderheden'], wp_slash( $tekst ) );
			}
		}
	}

	protected function verlopen(): array {
		return $this->beheerde_ids(
			array(
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- klein aantal diensten.
					array(
						'key'     => self::META_EINDE,
						'value'   => Tijd::nu()->format( Tijd::OPSLAG ),
						'compare' => '<=',
					),
				),
			)
		);
	}

	protected function kolomlabels(): array {
		return array(
			'bgds_start'   => __( 'Datum en tijd', 'baptistengemeente-de-schutse' ),
			'bgds_thema'   => __( 'Thema', 'baptistengemeente-de-schutse' ),
			'bgds_locatie' => __( 'Locatie', 'baptistengemeente-de-schutse' ),
		);
	}

	protected function kolomwaarde( string $kolom, int $post_id ): string {
		if ( 'bgds_thema' === $kolom ) {
			return $this->waarde( $post_id, 'thema' );
		}
		if ( 'bgds_locatie' === $kolom ) {
			return Locaties::van( $post_id );
		}
		$start = Tijd::lees( (string) get_post_meta( $post_id, self::META_START, true ) );
		return $start ? Tijd::toon( $start, 'D j M Y, H:i' ) : '';
	}

	protected function titelhint(): string {
		return __( 'Naam, bijvoorbeeld Ochtenddienst', 'baptistengemeente-de-schutse' );
	}
}
