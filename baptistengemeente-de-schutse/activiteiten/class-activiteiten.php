<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Activiteiten voor de agenda: eenmalig of wekelijks, met uitzonderingen per datum.
 */
final class Activiteiten extends Inhoudstype {

	public const TYPE = 'bgds_activiteit';

	protected const DATUM_IN_ADRES = true;

	/** Uitzonderingen en de laatste keer horen bij de oude data. */
	protected const NIET_DUPLICEREN = array( '_bgds_datum', '_bgds_einddatum', '_bgds_uitzonderingen' );

	private const META = array(
		'herhaling'      => '_bgds_herhaling',
		'datum'          => '_bgds_datum',
		'begintijd'      => '_bgds_begintijd',
		'eindtijd'       => '_bgds_eindtijd',
		'einddatum'      => '_bgds_einddatum',
		'omschrijving'   => '_bgds_omschrijving',
		'vakantiestop'   => '_bgds_vakantiestop',
		'uitzonderingen' => '_bgds_uitzonderingen',
	);

	private const RIJ = array(
		'datum'            => '',
		'wat'              => 'vervalt',
		'nieuwe_datum'     => '',
		'nieuwe_begintijd' => '',
		'nieuwe_eindtijd'  => '',
	);

	public function start(): void {
		parent::start();
		add_action( 'admin_enqueue_scripts', array( $this, 'beheerbestanden' ) );
	}

	public function registreer(): void {
		register_post_type(
			self::TYPE,
			array(
				'labels'          => array(
					'name'               => __( 'Activiteiten', 'baptistengemeente-de-schutse' ),
					'featured_image'     => __( 'Afbeelding', 'baptistengemeente-de-schutse' ),
					'set_featured_image' => __( 'Afbeelding kiezen', 'baptistengemeente-de-schutse' ),
					'remove_featured_image' => __( 'Afbeelding weghalen', 'baptistengemeente-de-schutse' ),
					'use_featured_image' => __( 'Als afbeelding gebruiken', 'baptistengemeente-de-schutse' ),
					'singular_name'      => __( 'Activiteit', 'baptistengemeente-de-schutse' ),
					'add_new'            => __( 'Nieuwe activiteit', 'baptistengemeente-de-schutse' ),
					'add_new_item'       => __( 'Nieuwe activiteit toevoegen', 'baptistengemeente-de-schutse' ),
					'edit_item'          => __( 'Activiteit bewerken', 'baptistengemeente-de-schutse' ),
					'new_item'           => __( 'Nieuwe activiteit', 'baptistengemeente-de-schutse' ),
					'view_item'          => __( 'Activiteit bekijken', 'baptistengemeente-de-schutse' ),
					'search_items'       => __( 'Activiteiten zoeken', 'baptistengemeente-de-schutse' ),
					'not_found'          => __( 'Geen activiteiten gevonden.', 'baptistengemeente-de-schutse' ),
					'not_found_in_trash' => __( 'Geen activiteiten in de prullenbak.', 'baptistengemeente-de-schutse' ),
					'all_items'          => __( 'Activiteiten', 'baptistengemeente-de-schutse' ),
				),
				'public'          => true,
				'show_in_rest'    => false,
				'has_archive'     => false,
				'show_in_menu'    => Beheermenu::OUDER,
				'supports'        => array( 'title', 'thumbnail' ),
				'taxonomies'      => array( Locaties::TAXONOMIE ),
				'capability_type' => 'page',
				'map_meta_cap'    => true,
				'rewrite'         => array(
					'slug'       => 'agenda',
					'with_front' => false,
				),
			)
		);
	}

	public function beheerbestanden(): void {
		$scherm = get_current_screen();
		if ( $scherm && 'post' === $scherm->base && self::TYPE === $scherm->post_type ) {
			wp_enqueue_script( 'bgds-activiteitformulier', plugins_url( 'activiteiten/formulier.js', BESTAND ), array(), VERSIE, true );
			wp_enqueue_style( 'bgds-activiteitformulier', plugins_url( 'activiteiten/formulier.css', BESTAND ), array(), VERSIE );
		}
	}

	protected function velden(): array {
		return array(
			'herhaling'      => array(
				'label'  => __( 'Herhaling', 'baptistengemeente-de-schutse' ),
				'soort'  => 'keuze',
				'keuzes' => array(
					''     => __( 'Eenmalig', 'baptistengemeente-de-schutse' ),
					'week' => __( 'Elke week', 'baptistengemeente-de-schutse' ),
				),
			),
			'datum'          => array(
				'label'     => __( 'Datum', 'baptistengemeente-de-schutse' ),
				'soort'     => 'date',
				'verplicht' => true,
				'uitleg'    => __( 'Bij een wekelijkse activiteit is dit de eerste keer. De dag van de week volgt hieruit.', 'baptistengemeente-de-schutse' ),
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
				'uitleg' => sprintf( __( 'Laat leeg als die niet vaststaat; dan rekenen we %d minuten.', 'baptistengemeente-de-schutse' ), Activiteitentab::duur() ),
			),
			'einddatum'      => array(
				'label'  => __( 'Herhalen tot en met', 'baptistengemeente-de-schutse' ),
				'soort'  => 'date',
				'uitleg' => __( 'Alleen bij een wekelijkse activiteit. Laat leeg als er geen einde is.', 'baptistengemeente-de-schutse' ),
			),
			'locatie'        => array(
				'label'  => __( 'Locatie', 'baptistengemeente-de-schutse' ),
				'soort'  => 'text',
				'opties' => is_admin() ? Locaties::namen() : array(),
				'uitleg' => __( 'Kies een bekende locatie of typ een nieuwe; het adres vul je in bij Kerkagenda > Locaties. Leeg is het adres van de kerk.', 'baptistengemeente-de-schutse' ),
			),
			'omschrijving'   => array(
				'label' => __( 'Omschrijving', 'baptistengemeente-de-schutse' ),
				'soort' => 'tekstvak',
			),
			'vakantiestop'   => array(
				'label'  => __( 'Vakanties', 'baptistengemeente-de-schutse' ),
				'soort'  => 'vinkje',
				'tekst'  => __( 'Gaat niet door in vakanties', 'baptistengemeente-de-schutse' ),
				'uitleg' => __( 'Alleen bij een wekelijkse activiteit. Data in een vakantie staan dan niet in de agenda.', 'baptistengemeente-de-schutse' ),
			),
			'uitzonderingen' => array(
				'label'  => __( 'Uitzonderingen', 'baptistengemeente-de-schutse' ),
				'soort'  => 'rijen',
				'uitleg' => __( 'Een datum die vervalt, blijft in de agenda staan met "Vervalt". Bij verplaatsen vul je alleen in wat verandert.', 'baptistengemeente-de-schutse' ),
			),
		);
	}

	protected function rijen( string $naam, array $rijen ): void {
		echo '<div class="bgds-rijen">';
		foreach ( array_values( $rijen ) as $nummer => $rij ) {
			$this->rij( $naam, (string) $nummer, $rij + self::RIJ );
		}
		echo '<template>';
		$this->rij( $naam, '__nr__', self::RIJ );
		echo '</template>';
		echo '<noscript>';
		$this->rij( $naam, (string) count( $rijen ), self::RIJ );
		echo '</noscript>';
		echo '<button type="button" class="button bgds-rij-toevoegen">' . esc_html__( 'Uitzondering toevoegen', 'baptistengemeente-de-schutse' ) . '</button></div>';
	}

	/** @param array<string,string> $rij */
	private function rij( string $naam, string $nummer, array $rij ): void {
		$veld = static function ( string $sleutel, string $soort, string $label ) use ( $naam, $nummer, $rij ): string {
			return sprintf(
				'<label>%1$s <input type="%2$s" name="bgds[%3$s][%4$s][%5$s]" value="%6$s"></label>',
				esc_html( $label ),
				esc_attr( $soort ),
				esc_attr( $naam ),
				esc_attr( $nummer ),
				esc_attr( $sleutel ),
				esc_attr( $rij[ $sleutel ] )
			);
		};
		// phpcs:disable WordPress.Security.EscapeOutput -- $veld escapet elk onderdeel.
		echo '<fieldset class="bgds-rij"><legend class="screen-reader-text">' . esc_html__( 'Uitzondering', 'baptistengemeente-de-schutse' ) . '</legend><div>';
		echo $veld( 'datum', 'date', __( 'Datum', 'baptistengemeente-de-schutse' ) );
		printf(
			'<label>%1$s <select name="bgds[%2$s][%3$s][wat]"><option value="vervalt"%4$s>%5$s</option><option value="verplaatst"%6$s>%7$s</option></select></label>',
			esc_html__( 'Wat', 'baptistengemeente-de-schutse' ),
			esc_attr( $naam ),
			esc_attr( $nummer ),
			selected( $rij['wat'], 'vervalt', false ),
			esc_html__( 'Vervalt', 'baptistengemeente-de-schutse' ),
			selected( $rij['wat'], 'verplaatst', false ),
			esc_html__( 'Verplaatst', 'baptistengemeente-de-schutse' )
		);
		echo '<button type="button" class="button-link button-link-delete bgds-rij-verwijderen">' . esc_html__( 'Verwijderen', 'baptistengemeente-de-schutse' ) . '</button></div>';
		echo '<div class="bgds-rij__nieuw">';
		echo $veld( 'nieuwe_datum', 'date', __( 'Nieuwe datum', 'baptistengemeente-de-schutse' ) );
		echo $veld( 'nieuwe_begintijd', 'time', __( 'Nieuwe begintijd', 'baptistengemeente-de-schutse' ) );
		echo $veld( 'nieuwe_eindtijd', 'time', __( 'Nieuwe eindtijd', 'baptistengemeente-de-schutse' ) );
		echo '</div></fieldset>';
		// phpcs:enable
	}

	public function controleer( array $invoer ): array {
		$fouten    = array();
		$wekelijks = 'week' === $invoer['herhaling'];
		if ( ! in_array( $invoer['herhaling'], array( '', 'week' ), true ) ) {
			$fouten[] = __( 'Kies een geldige herhaling.', 'baptistengemeente-de-schutse' );
		}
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
		if ( '' !== $invoer['einddatum'] ) {
			if ( ! $wekelijks ) {
				$fouten[] = __( '"Herhalen tot en met" kan alleen bij "Elke week".', 'baptistengemeente-de-schutse' );
			} elseif ( ! Tijd::is_datum( $invoer['einddatum'] ) || $invoer['einddatum'] < $invoer['datum'] ) {
				$fouten[] = __( '"Herhalen tot en met" moet een geldige datum zijn, niet voor de eerste keer.', 'baptistengemeente-de-schutse' );
			}
		}
		$invoer['locatie'] = mb_substr( $invoer['locatie'], 0, 200 );

		$rijen = array();
		foreach ( $invoer['uitzonderingen'] as $rij ) {
			$rij = array_intersect_key( $rij, self::RIJ ) + self::RIJ;
			if ( '' !== $rij['datum'] . $rij['nieuwe_datum'] . $rij['nieuwe_begintijd'] . $rij['nieuwe_eindtijd'] ) {
				$rijen[] = $rij; // Lege rijen tellen niet mee.
			}
		}
		// Uitzonderingen zijn pas te beoordelen als de activiteit zelf klopt.
		if ( ! $fouten ) {
			$activiteit = array( 'wekelijks' => $wekelijks ) + $invoer;
			$gezien     = array();
			foreach ( $rijen as $nummer => $rij ) {
				$fout = $this->controleer_rij( $activiteit, $rij, $gezien );
				if ( null !== $fout ) {
					$fouten[] = $fout;
				}
				$gezien[] = $rij['datum'];
				if ( 'vervalt' === $rij['wat'] ) {
					$rijen[ $nummer ] = array( 'datum' => $rij['datum'] ) + self::RIJ;
				}
			}
			usort( $rijen, static fn( array $a, array $b ): int => $a['datum'] <=> $b['datum'] );
		}
		$invoer['uitzonderingen'] = $rijen;
		return array( $invoer, $fouten );
	}

	/**
	 * @param array<string,mixed>  $activiteit
	 * @param array<string,string> $rij
	 * @param string[]             $gezien Data van eerdere rijen.
	 */
	private function controleer_rij( array $activiteit, array $rij, array $gezien ): ?string {
		if ( ! Tijd::is_datum( $rij['datum'] ) ) {
			return __( 'Vul bij elke uitzondering een geldige datum in.', 'baptistengemeente-de-schutse' );
		}
		$dag = Tijd::toon( Tijd::lees( $rij['datum'] . ' 12:00' ), 'l j F Y' );
		if ( ! Agenda::is_datum_van( $activiteit, $rij['datum'] ) ) {
			/* translators: %s: datum. */
			return sprintf( __( 'Uitzondering op %s: op die datum is deze activiteit niet gepland.', 'baptistengemeente-de-schutse' ), $dag );
		}
		if ( in_array( $rij['datum'], $gezien, true ) ) {
			/* translators: %s: datum. */
			return sprintf( __( 'Er staan twee uitzonderingen op %s.', 'baptistengemeente-de-schutse' ), $dag );
		}
		if ( 'vervalt' === $rij['wat'] ) {
			return null;
		}
		$begin = '' !== $rij['nieuwe_begintijd'] ? $rij['nieuwe_begintijd'] : $activiteit['begintijd'];
		if ( 'verplaatst' !== $rij['wat']
			|| '' === $rij['nieuwe_datum'] . $rij['nieuwe_begintijd'] . $rij['nieuwe_eindtijd']
			|| ( '' !== $rij['nieuwe_datum'] && ! Tijd::is_datum( $rij['nieuwe_datum'] ) )
			|| ! Tijd::is_tijd( $begin )
			|| ( '' !== $rij['nieuwe_eindtijd'] && ! Tijd::is_tijd( $rij['nieuwe_eindtijd'] ) )
		) {
			/* translators: %s: datum. */
			return sprintf( __( 'Uitzondering op %s: vul een geldige nieuwe datum of tijd in.', 'baptistengemeente-de-schutse' ), $dag );
		}
		if ( '' !== $rij['nieuwe_eindtijd'] && $rij['nieuwe_eindtijd'] <= $begin ) {
			/* translators: %s: datum. */
			return sprintf( __( 'Uitzondering op %s: de nieuwe eindtijd moet na de begintijd liggen.', 'baptistengemeente-de-schutse' ), $dag );
		}
		return null;
	}

	protected function bewaar( int $post_id, array $waarden ): void {
		foreach ( self::META as $veld => $sleutel ) {
			if ( '' === $waarden[ $veld ] || array() === $waarden[ $veld ] ) {
				delete_post_meta( $post_id, $sleutel );
			} else {
				update_post_meta( $post_id, $sleutel, wp_slash( $waarden[ $veld ] ) );
			}
		}
		Locaties::koppel( $post_id, $waarden['locatie'] );
		update_post_meta( $post_id, self::META_START, $waarden['datum'] . ' ' . $waarden['begintijd'] );
	}

	protected function waarde( int $post_id, string $veld ): string|array {
		if ( 'vakantiestop' === $veld && 'auto-draft' === get_post_status( $post_id ) ) {
			return '1';
		}
		if ( 'locatie' === $veld ) {
			return Locaties::van( $post_id );
		}
		$waarde = get_post_meta( $post_id, self::META[ $veld ], true );
		return 'uitzonderingen' === $veld ? ( is_array( $waarde ) ? $waarde : array() ) : (string) $waarde;
	}

	protected function standaardtitel(): string {
		return __( 'Activiteit', 'baptistengemeente-de-schutse' );
	}

	protected function titelhint(): string {
		return __( 'Naam, bijvoorbeeld Bidstond', 'baptistengemeente-de-schutse' );
	}

	/** Zonder komende datum meer; een wekelijkse activiteit zonder einddatum verloopt nooit. */
	protected function verlopen(): array {
		$nu        = Tijd::nu();
		$ooit      = $nu->modify( '+100 years' );
		$vakanties = Vakanties::periodes();
		return array_values(
			array_filter(
				self::laad( $this->beheerde_ids() ),
				static function ( int $id ) use ( $nu, $ooit, $vakanties ): bool {
					$activiteit = self::gegevens( $id );
					return $activiteit
						&& ( ! $activiteit['wekelijks'] || '' !== $activiteit['einddatum'] )
						&& ! Agenda::bereken( $activiteit, $vakanties, $nu, $ooit );
				}
			)
		);
	}

	protected function kolomlabels(): array {
		return array(
			'bgds_start'   => __( 'Wanneer', 'baptistengemeente-de-schutse' ),
			'bgds_locatie' => __( 'Locatie', 'baptistengemeente-de-schutse' ),
		);
	}

	protected function kolomwaarde( string $kolom, int $post_id ): string {
		$activiteit = self::gegevens( $post_id );
		if ( ! $activiteit ) {
			return '';
		}
		return 'bgds_locatie' === $kolom ? $activiteit['locatie'] : self::ritme( $activiteit );
	}

	/** "Elke woensdag, 19:30–21:00 uur" of de datum van een eenmalige activiteit. */
	public static function ritme( array $activiteit ): string {
		$start = Tijd::lees( $activiteit['datum'] . ' ' . $activiteit['begintijd'] );
		$einde = '' !== $activiteit['eindtijd'] ? Tijd::lees( $activiteit['datum'] . ' ' . $activiteit['eindtijd'] ) : null;
		$tijd  = Tijd::tijden( $start, $einde );
		return $activiteit['wekelijks']
			/* translators: 1: dag van de week, 2: tijd. */
			? sprintf( __( 'Elke %1$s, %2$s uur', 'baptistengemeente-de-schutse' ), Tijd::toon( $start, 'l' ), $tijd )
			/* translators: 1: datum, 2: tijd. */
			: sprintf( __( '%1$s, %2$s uur', 'baptistengemeente-de-schutse' ), Tijd::toon( $start, 'l j F Y' ), $tijd );
	}

	/** @return array<string,mixed>|null */
	public static function gegevens( int $post_id ): ?array {
		$lees  = static fn( string $veld ) => get_post_meta( $post_id, self::META[ $veld ], true );
		$datum = (string) $lees( 'datum' );
		$begin = (string) $lees( 'begintijd' );
		if ( self::TYPE !== get_post_type( $post_id ) || ! Tijd::is_datum( $datum ) || ! Tijd::is_tijd( $begin ) ) {
			return null;
		}
		$uitzonderingen = $lees( 'uitzonderingen' );
		return array(
			'id'             => $post_id,
			'titel'          => wp_strip_all_tags( get_the_title( $post_id ) ),
			'url'            => (string) get_permalink( $post_id ),
			'wekelijks'      => 'week' === $lees( 'herhaling' ),
			'datum'          => $datum,
			'begintijd'      => $begin,
			'eindtijd'       => (string) $lees( 'eindtijd' ),
			'einddatum'      => (string) $lees( 'einddatum' ),
			'locatie'        => Locaties::van( $post_id ),
			'adres'          => Locaties::adres( $post_id ),
			'omschrijving'   => (string) $lees( 'omschrijving' ),
			'vakantiestop'   => '1' === $lees( 'vakantiestop' ),
			'uitzonderingen' => is_array( $uitzonderingen ) ? $uitzonderingen : array(),
		);
	}

	/** @return array<int,array<string,mixed>> */
	public static function gepubliceerd( ?int $alleen = null ): array {
		$ids = get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => 'publish',
				'has_password'   => false,
				'posts_per_page' => -1,
				'fields'         => 'ids',
			) + ( null === $alleen ? array() : array( 'include' => array( $alleen ) ) )
		);
		return array_values( array_filter( array_map( array( self::class, 'gegevens' ), self::laad( $ids ) ) ) );
	}
}
