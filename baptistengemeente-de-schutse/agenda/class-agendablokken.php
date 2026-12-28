<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Diensten en activiteiten samen op kaarten: de agenda per maand en het overzicht van wat er komt.
 */
final class Agendablokken {

	private const VAR = 'bgds_maand';

	/** Zoveel maanden terug en vooruit kun je bladeren. */
	private const MAANDEN = 12;

	public function start(): void {
		add_action( 'init', array( $this, 'registreer' ), 12 );
	}

	public function registreer(): void {
		wp_register_script(
			'bgds-maand',
			plugins_url( 'agenda/maand.js', BESTAND ),
			array(),
			VERSIE,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		Blokken::voeg_toe(
			'agenda',
			array(
				'agenda'    => array( $this, 'agenda' ),
				'overzicht' => array( $this, 'overzicht' ),
			)
		);
	}

	public function agenda(): string {
		// Alleen lezen: kiest welke maand zichtbaar is, daarom geen nonce.
		$maand = $_GET[ self::VAR ] ?? ''; // phpcs:ignore WordPress.Security -- gecontroleerd in weergave().
		return $this->weergave( is_string( $maand ) ? $maand : '', Tijd::nu() );
	}

	/** De eerstvolgende diensten en activiteiten samen, op volgorde van tijd. @param array<string,mixed> $attributen */
	public function overzicht( array $attributen = array() ): string {
		$nu       = Tijd::nu();
		$aantal   = min( 50, max( 1, (int) ( $attributen['aantal'] ?? 10 ) ) );
		$momenten = array_slice( $this->tussen( $nu, $nu->modify( '+1 year' ) ), 0, $aantal );
		return '<div ' . get_block_wrapper_attributes( array( 'class' => 'bgds-overzicht' ) ) . '>'
			. ( $momenten ? $this->kaarten( $momenten ) : $this->leeg( __( 'Er staat op dit moment niets gepland.', 'baptistengemeente-de-schutse' ) ) )
			. '</div>';
	}

	/** Eén maand. Een lege, ongeldige of te verre maand wordt de huidige; van die maand tonen we eerst wat nog komt en daaronder de voorbije diensten. */
	public function weergave( string $gevraagd, \DateTimeImmutable $nu ): string {
		$nu     = $nu->setTimezone( Tijd::zone() );
		$huidig = $nu->modify( 'first day of this month midnight' );
		$eerste = $huidig->modify( '-' . self::MAANDEN . ' months' );
		$laatst = $huidig->modify( '+' . self::MAANDEN . ' months' );
		$maand  = Tijd::is_datum( $gevraagd . '-01' ) ? Tijd::lees( $gevraagd . '-01 00:00' ) : null;
		if ( $maand && ( $maand < $eerste || $maand > $laatst ) ) {
			$maand = null;
		}
		$gekozen  = null !== $maand;
		$maand    = $maand ?? $huidig;
		$momenten = $this->momenten( $maand, $nu );
		if ( ! $gekozen && ! $momenten ) {
			// Aan het eind van de maand is er vaak niets meer; begin dan bij de volgende.
			$volgende = $huidig->modify( '+1 month' );
			$later    = $this->momenten( $volgende, $nu );
			if ( $later ) {
				$maand    = $volgende;
				$momenten = $later;
			}
		}

		wp_enqueue_script( 'bgds-maand' );
		$id   = wp_unique_prefixed_id( 'bgds-agenda-' );
		$html = '<div class="bgds-maand__kop"><h2 class="bgds-maand__titel">' . esc_html( ucfirst( Tijd::toon( $maand, 'F Y' ) ) ) . '</h2>'
			. '<nav class="bgds-maand__knoppen" aria-label="' . esc_attr__( 'Maand kiezen', 'baptistengemeente-de-schutse' ) . '">'
			/* translators: %s: maand en jaar. */
			. $this->pijl( $maand > $eerste ? $maand->modify( '-1 month' ) : null, __( 'Vorige maand: %s', 'baptistengemeente-de-schutse' ), 'm15 5-7 7 7 7' )
			/* translators: %s: maand en jaar. */
			. $this->pijl( $maand < $laatst ? $maand->modify( '+1 month' ) : null, __( 'Volgende maand: %s', 'baptistengemeente-de-schutse' ), 'm9 5 7 7-7 7' )
			. '</nav></div>';
		if ( $momenten ) {
			$html .= $this->kaarten( $momenten );
		} elseif ( $maand < $huidig ) {
			$html .= $this->leeg( __( 'Er stond in deze maand niets gepland.', 'baptistengemeente-de-schutse' ) );
		} elseif ( $maand > $huidig ) {
			$html .= $this->leeg( __( 'Er staat in deze maand nog niets gepland.', 'baptistengemeente-de-schutse' ) );
		} else {
			$html .= $this->leeg( __( 'Er staat deze maand niets meer gepland.', 'baptistengemeente-de-schutse' ) );
		}
		$eerder = $maand == $huidig ? $this->eerdere_diensten( $huidig, $nu ) : array(); // phpcs:ignore Universal.Operators.StrictComparisons -- datums vergelijken op waarde.
		if ( $eerder ) {
			$html .= '<h3 class="bgds-maand__eerder">' . esc_html__( 'Eerdere diensten deze maand', 'baptistengemeente-de-schutse' ) . '</h3>'
				. $this->kaarten( $eerder );
		}
		return '<div ' . get_block_wrapper_attributes(
			array(
				'class' => 'bgds-maand',
				'id'    => $id,
			)
		) . '>' . $html . '</div>';
	}

	/**
	 * Diensten en activiteiten die in deze maand beginnen en nog niet voorbij zijn, of alles bij een eerdere maand.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function momenten( \DateTimeImmutable $maand, \DateTimeImmutable $nu ): array {
		$tot      = $maand->modify( '+1 month' );
		$van      = $tot > $nu ? max( $maand, $nu ) : $maand;
		return array_filter( $this->tussen( $van, $tot ), static fn( array $m ): bool => $m['start'] >= $maand );
	}

	/**
	 * Diensten en activiteiten die (deels) binnen de periode vallen, op volgorde van tijd.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function tussen( \DateTimeImmutable $van, \DateTimeImmutable $tot ): array {
		$momenten = array_merge( array_map( array( $this, 'dienst_als_moment' ), Diensten::tussen( $van, $tot ) ), Agenda::momenten( $van, $tot ) );
		usort( $momenten, static fn( array $a, array $b ): int => $a['start'] <=> $b['start'] );
		return $momenten;
	}

	/** @param array<int,array<string,mixed>> $momenten */
	private function kaarten( array $momenten ): string {
		Lichtbak::laad();
		// De afbeeldingen in één keer ophalen; de velden van de diensten en activiteiten zelf zijn er al.
		$beelden = array_map( static fn( array $m ): int => (int) get_post_thumbnail_id( $m['activiteit']['id'] ?? 0 ), $momenten );
		_prime_post_caches( array_unique( array_filter( $beelden ) ), false, true );
		return '<ul class="bgds-kaarten">' . implode( '', array_map( array( $this, 'rij' ), $momenten ) ) . '</ul>';
	}

	/** Melding in de vorm van een kaart. Bewust geen <p>: thema's geven alinea's eigen witruimte, waardoor de tekst scheef staat. */
	private function leeg( string $tekst ): string {
		return '<div class="bgds-leeg"><span class="bgds-leeg__vak" aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26" focusable="false"><path d="M7 3v3m10-3v3M4 10h16M6 5h12a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2Z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>'
			. '<span>' . esc_html( $tekst ) . '</span></div>';
	}

	/**
	 * Diensten van de lopende maand die al voorbij zijn, de laatste bovenaan.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function eerdere_diensten( \DateTimeImmutable $huidig, \DateTimeImmutable $nu ): array {
		$diensten = array_filter( Diensten::tussen( $huidig, $nu ), static fn( array $d ): bool => $d['start'] >= $huidig && $d['einde'] <= $nu );
		usort( $diensten, static fn( array $a, array $b ): int => $b['start'] <=> $a['start'] );
		return array_map( array( $this, 'dienst_als_moment' ), $diensten );
	}

	private function pijl( ?\DateTimeImmutable $maand, string $label, string $pad ): string {
		$teken = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="' . $pad . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		if ( ! $maand ) {
			return '<span class="bgds-maand__knop is-uit">' . $teken . '</span>';
		}
		// Bewust zonder "#bgds-agenda-1": thema's als Divi vangen zulke links op om te scrollen en openen de maand dan niet. Zie maand.js.
		// Eén schuine streep vooraan; "//ander-domein" zou naar een andere website wijzen.
		$adres = '/' . ltrim( add_query_arg( self::VAR, $maand->format( 'Y-m' ) ), '/' );
		return '<a class="bgds-maand__knop" rel="nofollow" href="' . esc_url( $adres ) . '" aria-label="' . esc_attr( sprintf( $label, Tijd::toon( $maand, 'F Y' ) ) ) . '">' . $teken . '</a>';
	}

	/** Diensten als compacte kaarten, of de melding als er geen zijn. @param array<int,array<string,mixed>> $diensten */
	public function dienstkaarten( array $diensten, string $leeg = '' ): string {
		wp_enqueue_style( 'bgds-agenda' );
		return $diensten ? $this->kaarten( array_map( array( $this, 'dienst_als_moment' ), $diensten ) ) : $this->leeg( $leeg );
	}

	/** Kaarten om de kleuren op de instellingenpagina te laten zien: een dienst, of een activiteit die doorgaat en een die vervalt. */
	public function voorbeeld( bool $activiteit ): string {
		$start  = Tijd::nu()->modify( 'next sunday 10:00' );
		$moment = array(
			'activiteit'     => array(
				'titel'        => $activiteit ? __( 'Koffieochtend', 'baptistengemeente-de-schutse' ) : __( 'Ochtenddienst', 'baptistengemeente-de-schutse' ),
				'url'          => '#',
				'spreker'      => $activiteit ? '' : __( 'Naam van de spreker', 'baptistengemeente-de-schutse' ),
				'locatie'      => $activiteit ? __( 'Grote zaal', 'baptistengemeente-de-schutse' ) : '',
				'live'         => ! $activiteit,
				'omschrijving' => $activiteit ? __( 'Iedereen is welkom', 'baptistengemeente-de-schutse' ) : __( 'Thema: voorbeeld', 'baptistengemeente-de-schutse' ),
			),
			'dienst'         => ! $activiteit,
			'gepland'        => $start,
			'start'          => $start,
			'einde'          => $start->modify( '+75 minutes' ),
			'heeft_eindtijd' => true,
			'status'         => 'normaal',
		);
		return '<ul class="bgds-kaarten">' . $this->rij( $moment ) . ( $activiteit ? $this->rij( array( 'status' => 'vervalt' ) + $moment ) : '' ) . '</ul>';
	}

	/**
	 * Eén kaart. Alleen de titel is een link; die beslaat met CSS de hele kaart.
	 *
	 * @param array<string,mixed> $moment
	 */
	private function rij( array $moment ): string {
		$activiteit = $moment['activiteit'];
		$tekst      = $activiteit['html'] ?? esc_html( $activiteit['omschrijving'] ); // 'html' is al veilig, zie dienst_als_moment().
		$start      = $moment['start'];
		$pijl       = '<svg viewBox="0 0 24 24" width="20" height="20" focusable="false"><path d="M4 12h16m-6-6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		$extra      = '';
		foreach ( array( 'spreker', 'locatie' ) as $soort ) {
			if ( '' !== ( $activiteit[ $soort ] ?? '' ) ) {
				$extra .= ' <span>' . Icoon::html( $soort ) . '<span>' . esc_html( $activiteit[ $soort ] ) . '</span></span>';
			}
		}
		if ( ! empty( $activiteit['live'] ) ) {
			$extra .= ' <span class="bgds-kaart__live">' . Icoon::html( 'live' ) . esc_html__( 'Live online', 'baptistengemeente-de-schutse' ) . '</span>';
		}
		// Zonder alternatieve tekst: de afbeelding is versiering, de titel staat ernaast.
		$beeld = isset( $activiteit['id'] ) ? get_the_post_thumbnail( $activiteit['id'], 'medium_large', array( 'alt' => '', 'sizes' => '20rem' ) ) : '';
		return '<li class="bgds-kaart' . ( empty( $moment['dienst'] ) ? ' is-activiteit' : '' ) . ( '' !== $beeld ? ' met-beeld' : '' ) . ( 'vervalt' === $moment['status'] ? ' is-vervallen' : '' ) . '">'
			. '<time class="bgds-kaart__datum" datetime="' . esc_attr( $start->format( 'Y-m-d' ) ) . '"><span class="bgds-kaart__dag">' . esc_html( Tijd::toon( $start, 'd' ) ) . '</span> <span class="bgds-kaart__maand">' . esc_html( Tijd::toon( $start, 'M' ) ) . '</span></time>'
			. '<div class="bgds-kaart__wat"><h3 class="bgds-kaart__titel"><a href="' . esc_url( $activiteit['url'] ) . '">' . esc_html( $activiteit['titel'] ) . '</a></h3>'
			. '<p class="bgds-kaart__moment"><span>' . Icoon::html( 'tijd' ) . '<span class="bgds-kaart__tijd">' . esc_html(
				/* translators: 1: dag van de week, 2: tijd. */
				sprintf( __( '%1$s %2$s uur', 'baptistengemeente-de-schutse' ), Tijd::toon( $start, 'l' ), Tijd::tijden( $start, $moment['heeft_eindtijd'] ? $moment['einde'] : null ) )
			) . '</span></span>' . $extra . '</p>'
			. self::status( $moment )
			. ( '' !== $tekst ? '<p class="bgds-kaart__tekst">' . $tekst . '</p>' : '' )
			. '</div>' . ( '' !== $beeld ? '<div class="bgds-kaart__beeld">' . $beeld . '</div>' : '' )
			. '<span class="bgds-kaart__details" aria-hidden="true">' . esc_html__( 'Details', 'baptistengemeente-de-schutse' ) . $pijl . '</span></li>';
	}

	/** "Vervalt" of "Verplaatst van ...", ge-escaped; anders leeg. @param array<string,mixed> $moment */
	public static function status( array $moment ): string {
		if ( 'vervalt' === $moment['status'] ) {
			return ' <strong class="bgds-lijst__status">' . esc_html__( 'Vervalt', 'baptistengemeente-de-schutse' ) . '</strong>';
		}
		if ( 'verplaatst' === $moment['status'] ) {
			return ' <strong class="bgds-lijst__status">' . esc_html(
				/* translators: 1: oorspronkelijke datum, 2: oorspronkelijke tijd. */
				sprintf( __( 'Verplaatst van %1$s, %2$s uur', 'baptistengemeente-de-schutse' ), Tijd::toon( $moment['gepland'], 'l j F' ), Tijd::toon( $moment['gepland'], 'H:i' ) )
			) . '</strong>';
		}
		return '';
	}

	/**
	 * Een dienst in dezelfde vorm als een activiteit, met daarbij de spreker en of je live kunt meekijken.
	 * De bijzonderheden staan bewust niet op de kaart; die lees je op de pagina van de dienst.
	 *
	 * @param array<string,mixed> $dienst
	 * @return array<string,mixed>
	 */
	private function dienst_als_moment( array $dienst ): array {
		return array(
			'activiteit'     => array(
				'titel'        => wp_strip_all_tags( $dienst['titel'] ),
				'url'          => $dienst['url'],
				'id'           => $dienst['id'],
				'spreker'      => $dienst['spreker'],
				'locatie'      => Detailpagina::regel( $dienst['locatie'] ),
				// Na afloop is er niets meer live te zien.
				'live'         => $dienst['livestream'] && '' !== Dienstentab::livestream() && $dienst['einde'] > Tijd::nu(),
				'html'         => implode(
					"\n",
					array_filter(
						array(
							/* translators: %s: thema van de dienst. */
							'' !== $dienst['thema'] ? esc_html( sprintf( __( 'Thema: %s', 'baptistengemeente-de-schutse' ), $dienst['thema'] ) ) : '',
							'' !== $dienst['medewerking'] ? Icoon::html( 'medewerking' ) . esc_html( Diensten::met( $dienst ) ) : '',
						)
					)
				),
			),
			'dienst'         => true,
			'gepland'        => $dienst['start'],
			'start'          => $dienst['start'],
			'einde'          => $dienst['einde'],
			// Zonder ingevulde eindtijd is dit de standaardduur van 75 minuten.
			'heeft_eindtijd' => true,
			'status'         => 'normaal',
		);
	}
}
