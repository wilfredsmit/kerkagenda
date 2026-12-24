<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Blokken voor de agenda en de detailpagina van een activiteit.
 */
final class Agendablokken {

	private const VAR = 'bgds_maand';

	/** Zoveel maanden terug en vooruit kun je bladeren. */
	private const MAANDEN = 12;

	public function start(): void {
		add_action( 'init', array( $this, 'registreer' ), 12 );
	}

	public function registreer(): void {
		$map = plugin_dir_path( BESTAND ) . 'blocks/';
		register_block_type( $map . 'agenda', array( 'render_callback' => array( $this, 'agenda' ) ) );
		register_block_type( $map . 'activiteit-details', array( 'render_callback' => array( $this, 'details' ) ) );
		Blokken::sjabloon( Activiteiten::TYPE, __( 'Activiteit', 'baptistengemeente-de-schutse' ), __( 'Toont één activiteit met de eerstvolgende datum.', 'baptistengemeente-de-schutse' ), '<!-- wp:bgds/activiteit-details {"align":"wide"} /-->' );
	}

	public function agenda(): string {
		// Alleen lezen: kiest welke maand zichtbaar is, daarom geen nonce.
		$maand = $_GET[ self::VAR ] ?? ''; // phpcs:ignore WordPress.Security -- gecontroleerd in weergave().
		return $this->weergave( is_string( $maand ) ? $maand : '', Tijd::nu() );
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

		$id   = wp_unique_prefixed_id( 'bgds-agenda-' );
		$html = '<div class="bgds-maand__kop"><h2 class="bgds-maand__titel">' . esc_html( ucfirst( Tijd::toon( $maand, 'F Y' ) ) ) . '</h2>'
			. '<nav class="bgds-maand__knoppen" aria-label="' . esc_attr__( 'Maand kiezen', 'baptistengemeente-de-schutse' ) . '">'
			/* translators: %s: maand en jaar. */
			. $this->pijl( $maand > $eerste ? $maand->modify( '-1 month' ) : null, __( 'Vorige maand: %s', 'baptistengemeente-de-schutse' ), 'm15 5-7 7 7 7', $id )
			/* translators: %s: maand en jaar. */
			. $this->pijl( $maand < $laatst ? $maand->modify( '+1 month' ) : null, __( 'Volgende maand: %s', 'baptistengemeente-de-schutse' ), 'm9 5 7 7-7 7', $id )
			. '</nav></div>';
		$html .= $momenten
			? '<ul class="bgds-kaarten">' . implode( '', array_map( array( $this, 'rij' ), $momenten ) ) . '</ul>'
			: '<p class="bgds-maand__leeg">' . esc_html( $maand == $huidig ? __( 'Er staat deze maand niets meer gepland.', 'baptistengemeente-de-schutse' ) : __( 'Er staat in deze maand niets gepland.', 'baptistengemeente-de-schutse' ) ) . '</p>'; // phpcs:ignore Universal.Operators.StrictComparisons -- datums vergelijken op waarde.
		$eerder = $maand == $huidig ? $this->eerdere_diensten( $huidig, $nu ) : array(); // phpcs:ignore Universal.Operators.StrictComparisons -- datums vergelijken op waarde.
		if ( $eerder ) {
			$html .= '<h3 class="bgds-maand__eerder">' . esc_html__( 'Eerdere diensten deze maand', 'baptistengemeente-de-schutse' ) . '</h3>'
				. '<ul class="bgds-kaarten">' . implode( '', array_map( array( $this, 'rij' ), $eerder ) ) . '</ul>';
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
		$momenten = array_merge( array_map( array( $this, 'dienst_als_moment' ), Diensten::tussen( $van, $tot ) ), Agenda::momenten( $van, $tot ) );
		$momenten = array_filter( $momenten, static fn( array $m ): bool => $m['start'] >= $maand );
		usort( $momenten, static fn( array $a, array $b ): int => $a['start'] <=> $b['start'] );
		return $momenten;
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

	private function pijl( ?\DateTimeImmutable $maand, string $label, string $pad, string $id ): string {
		$teken = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="' . $pad . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		if ( ! $maand ) {
			return '<span class="bgds-maand__knop is-uit">' . $teken . '</span>';
		}
		// Eén schuine streep vooraan; "//ander-domein" zou naar een andere website wijzen.
		$adres = '/' . ltrim( add_query_arg( self::VAR, $maand->format( 'Y-m' ) ), '/' );
		return '<a class="bgds-maand__knop" rel="nofollow" href="' . esc_url( $adres . '#' . $id ) . '" aria-label="' . esc_attr( sprintf( $label, Tijd::toon( $maand, 'F Y' ) ) ) . '">' . $teken . '</a>';
	}

	/** Twee kaarten om de kleuren op de instellingenpagina te laten zien. */
	public function voorbeeld(): string {
		$start  = Tijd::nu()->modify( 'next sunday 10:00' );
		$moment = array(
			'activiteit'     => array(
				'titel'        => __( 'Ochtenddienst', 'baptistengemeente-de-schutse' ),
				'url'          => '#',
				'extra'        => __( 'Naam van de spreker', 'baptistengemeente-de-schutse' ),
				'omschrijving' => __( 'Thema: voorbeeld', 'baptistengemeente-de-schutse' ),
			),
			'gepland'        => $start,
			'start'          => $start,
			'einde'          => $start->modify( '+75 minutes' ),
			'heeft_eindtijd' => true,
			'status'         => 'normaal',
		);
		return '<ul class="bgds-kaarten">' . $this->rij( $moment ) . $this->rij( array( 'status' => 'vervalt' ) + $moment ) . '</ul>';
	}

	/**
	 * Eén kaart. Alleen de titel is een link; die beslaat met CSS de hele kaart.
	 *
	 * @param array<string,mixed> $moment
	 */
	private function rij( array $moment ): string {
		$activiteit = $moment['activiteit'];
		$extra      = $activiteit['extra'] ?? $activiteit['locatie'];
		$start      = $moment['start'];
		$klok       = '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Zm0 4v5l3 2" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		$pijl       = '<svg viewBox="0 0 24 24" width="20" height="20" focusable="false"><path d="M4 12h16m-6-6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		// Zonder alternatieve tekst: de afbeelding is versiering, de titel staat ernaast.
		$beeld = isset( $activiteit['id'] ) ? get_the_post_thumbnail( $activiteit['id'], 'medium_large', array( 'alt' => '', 'sizes' => '20rem' ) ) : '';
		return '<li class="bgds-kaart' . ( '' !== $beeld ? ' met-beeld' : '' ) . ( 'vervalt' === $moment['status'] ? ' is-vervallen' : '' ) . '">'
			. '<time class="bgds-kaart__datum" datetime="' . esc_attr( $start->format( 'Y-m-d' ) ) . '"><span class="bgds-kaart__dag">' . esc_html( Tijd::toon( $start, 'd' ) ) . '</span> <span class="bgds-kaart__maand">' . esc_html( Tijd::toon( $start, 'M' ) ) . '</span></time>'
			. '<div class="bgds-kaart__wat"><h3 class="bgds-kaart__titel"><a href="' . esc_url( $activiteit['url'] ) . '">' . esc_html( $activiteit['titel'] ) . '</a></h3>'
			. '<p class="bgds-kaart__moment">' . $klok . '<span class="bgds-kaart__tijd">' . esc_html(
				/* translators: 1: dag van de week, 2: tijd. */
				sprintf( __( '%1$s %2$s uur', 'baptistengemeente-de-schutse' ), Tijd::toon( $start, 'l' ), Tijd::tijden( $start, $moment['heeft_eindtijd'] ? $moment['einde'] : null ) )
			) . '</span>' . ( '' !== $extra ? ' <span aria-hidden="true">·</span> <span>' . esc_html( $extra ) . '</span>' : '' ) . '</p>'
			. $this->status( $moment )
			. ( '' !== $activiteit['omschrijving'] ? '<p class="bgds-kaart__tekst">' . esc_html( $activiteit['omschrijving'] ) . '</p>' : '' )
			. '</div>' . ( '' !== $beeld ? '<div class="bgds-kaart__beeld">' . $beeld . '</div>' : '' )
			. '<span class="bgds-kaart__details" aria-hidden="true">' . esc_html__( 'Details', 'baptistengemeente-de-schutse' ) . $pijl . '</span></li>';
	}

	/** @param array<string,mixed> $moment */
	private function status( array $moment ): string {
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
	 * Een dienst in dezelfde vorm als een activiteit, met de spreker op de plek van de locatie.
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
				'extra'        => $dienst['spreker'],
				'omschrijving' => implode( "\n", array_filter( array( Diensten::elders( $dienst ), /* translators: %s: thema van de dienst. */ '' !== $dienst['thema'] ? sprintf( __( 'Thema: %s', 'baptistengemeente-de-schutse' ), $dienst['thema'] ) : '', $dienst['bijzonderheden'] ) ) ),
			),
			'gepland'        => $dienst['start'],
			'start'          => $dienst['start'],
			'einde'          => $dienst['einde'],
			// Zonder ingevulde eindtijd is dit de standaardduur van 75 minuten.
			'heeft_eindtijd' => true,
			'status'         => 'normaal',
		);
	}

	/** @param array<string,mixed> $attributen */
	public function details( array $attributen, string $inhoud, \WP_Block $blok ): string {
		$post_id = (int) ( $blok->context['postId'] ?? get_the_ID() );
		if ( Activiteiten::TYPE !== get_post_type( $post_id ) ) {
			return '';
		}
		$activiteit = post_password_required( $post_id ) ? null : Activiteiten::gegevens( $post_id );
		if ( ! $activiteit ) {
			return Detailpagina::html( $post_id );
		}
		$extra = array();
		if ( $activiteit['wekelijks'] && '' !== $activiteit['einddatum'] ) {
			/* translators: %s: datum. */
			$extra[] = sprintf( __( 'Tot en met %s.', 'baptistengemeente-de-schutse' ), Tijd::toon( Tijd::lees( $activiteit['einddatum'] . ' 12:00' ), 'l j F Y' ) );
		}
		if ( $activiteit['wekelijks'] && $activiteit['vakantiestop'] ) {
			$extra[] = __( 'Gaat niet door in vakanties.', 'baptistengemeente-de-schutse' );
		}
		$zij = $extra ? Detailpagina::gegeven( __( 'Bijzonderheden', 'baptistengemeente-de-schutse' ), implode( '<br>', array_map( 'esc_html', $extra ) ) ) : '';
		// Een ingevulde locatie is vaak een zaal; daar heeft een kaart geen zin.
		$zij .= '' !== $activiteit['locatie']
			? Detailpagina::gegeven( __( 'Locatie', 'baptistengemeente-de-schutse' ), esc_html( $activiteit['locatie'] ) )
			: Detailpagina::adres( Instellingen::locatie() );

		// Ook bij een eenmalige activiteit, want die kan vervallen of verplaatst zijn.
		if ( $activiteit['wekelijks'] || $activiteit['uitzonderingen'] ) {
			$nu       = Tijd::nu();
			$momenten = Agenda::momenten( $nu, $nu->modify( '+1 year' ), $post_id );
			// Liever de eerste keer die doorgaat dan een vervallen datum.
			$doorgaand = array_values( array_filter( $momenten, static fn( array $m ): bool => 'vervalt' !== $m['status'] ) );
			$volgende  = $doorgaand[0] ?? $momenten[0] ?? null;
			$zij      .= Detailpagina::gegeven( __( 'Eerstvolgende keer', 'baptistengemeente-de-schutse' ), $volgende ? $this->datum( $volgende ) : esc_html__( 'Er is geen volgende keer bekend.', 'baptistengemeente-de-schutse' ) );
		}
		return Detailpagina::html( $post_id, Activiteiten::ritme( $activiteit ), wpautop( esc_html( $activiteit['omschrijving'] ) ), $zij );
	}

	/** Eén datum op de detailpagina. @param array<string,mixed> $moment */
	private function datum( array $moment ): string {
		$status = $this->status( $moment );
		return '<span class="bgds-pagina__moment' . ( 'vervalt' === $moment['status'] ? ' is-vervallen' : '' ) . '">'
			. Detailpagina::moment( $moment['start'], $moment['heeft_eindtijd'] ? $moment['einde'] : null ) . '</span>'
			. ( '' !== $status ? '<br>' . $status : '' );
	}
}
