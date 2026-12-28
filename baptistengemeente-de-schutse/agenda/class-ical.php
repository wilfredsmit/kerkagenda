<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * iCal-feeds voor diensten en agenda, en het blok om je te abonneren.
 *
 * Bewust geen WordPress-feed: die antwoordt "niet gewijzigd" zolang er geen nieuw bericht is,
 * waardoor agenda-apps wijzigingen in diensten en activiteiten zouden missen.
 */
final class Ical {

	private const VAR    = 'bgds_ical';
	private const FEEDS  = array( 'alles', 'diensten', 'agenda' );
	/** Bestandsnaam per feed; niet wijzigen na ingebruikname, want abonnees gebruiken dit adres. */
	private const BESTANDEN = array(
		'alles'    => 'de-schutse-agenda.ics',
		'diensten' => 'de-schutse-diensten.ics',
		'agenda'   => 'de-schutse-activiteiten.ics',
	);
	/** Merktekens rond de knop, voor naast_elkaar(). */
	private const BEGIN = '<!--bgds-knop-->';
	private const EINDE = '<!--/bgds-knop-->';
	private const TERUG  = '-3 months';
	private const VOORUIT = '+12 months';

	public function start(): void {
		add_action( 'init', array( $this, 'registreer' ), 12 );
		add_filter( 'query_vars', static fn( array $namen ): array => array_merge( $namen, array( self::VAR ) ) );
		// Na de shortcodes, die op 11 staan.
		add_filter( 'the_content', array( $this, 'naast_elkaar' ), 12 );
		// Vóór redirect_canonical, die een schuine streep achter .ics zou zetten.
		add_action( 'template_redirect', array( $this, 'uitvoeren' ), 0 );
	}

	public function registreer(): void {
		foreach ( self::BESTANDEN as $feed => $bestand ) {
			add_rewrite_rule( '^kalender/' . preg_quote( $bestand, '#' ) . '$', 'index.php?' . self::VAR . '=' . $feed, 'top' );
		}
		Blokken::voeg_toe( 'agenda', array( 'abonneren' => array( $this, 'blok' ) ) );
	}

	public static function url( string $feed ): string {
		return get_option( 'permalink_structure' )
			? home_url( '/kalender/' . self::BESTANDEN[ $feed ] )
			: add_query_arg( self::VAR, $feed, home_url( '/' ) );
	}

	public function uitvoeren(): void {
		$feed = get_query_var( self::VAR );
		if ( ! is_string( $feed ) || ! in_array( $feed, self::FEEDS, true ) ) {
			return;
		}
		status_header( 200 );
		header( 'Content-Type: text/calendar; charset=utf-8' );
		header( 'Content-Disposition: inline; filename="' . self::BESTANDEN[ $feed ] . '"' );
		header( 'Cache-Control: public, max-age=900' );
		header( 'X-Robots-Tag: noindex' );
		echo self::kalender( $feed ); // phpcs:ignore WordPress.Security.EscapeOutput -- platte iCal-tekst, ge-escaped in tekst().
		exit;
	}

	public static function kalender( string $feed, ?\DateTimeImmutable $nu = null ): string {
		$nu     = $nu ?? Tijd::nu();
		$van    = $nu->modify( self::TERUG );
		$tot    = $nu->modify( self::VOORUIT );
		$namen  = self::namen();
		$regels = array(
			'BEGIN:VCALENDAR',
			'VERSION:2.0',
			'PRODID:-//Baptistengemeente de Schutse//Agenda ' . VERSIE . '//NL',
			'CALSCALE:GREGORIAN',
			'METHOD:PUBLISH',
			'X-WR-CALNAME:' . self::tekst( $namen[ $feed ] ),
			'X-WR-TIMEZONE:Europe/Amsterdam',
			'REFRESH-INTERVAL;VALUE=DURATION:PT6H',
			'X-PUBLISHED-TTL:PT6H',
		);
		if ( 'agenda' !== $feed ) {
			foreach ( Diensten::tussen( $van, $tot ) as $dienst ) {
				array_push( $regels, ...self::dienst( $dienst ) );
			}
		}
		if ( 'diensten' !== $feed ) {
			foreach ( Agenda::momenten( $van, $tot ) as $moment ) {
				array_push( $regels, ...self::activiteit( $moment ) );
			}
		}
		$regels[] = 'END:VCALENDAR';
		return implode( "\r\n", array_map( array( self::class, 'vouw' ), $regels ) ) . "\r\n";
	}

	/** @return array<string,string> */
	private static function namen(): array {
		return array(
			'alles'    => __( 'De Schutse: diensten en activiteiten', 'baptistengemeente-de-schutse' ),
			'diensten' => __( 'De Schutse: diensten', 'baptistengemeente-de-schutse' ),
			'agenda'   => __( 'De Schutse: activiteiten', 'baptistengemeente-de-schutse' ),
		);
	}

	/** @return string[] */
	private static function dienst( array $dienst ): array {
		$tekst = array();
		if ( '' !== $dienst['thema'] ) {
			/* translators: %s: thema van de dienst. */
			$tekst[] = sprintf( __( 'Thema: %s', 'baptistengemeente-de-schutse' ), $dienst['thema'] );
		}
		if ( '' !== $dienst['spreker'] ) {
			/* translators: %s: naam van de spreker. */
			$tekst[] = sprintf( __( 'Spreker: %s', 'baptistengemeente-de-schutse' ), $dienst['spreker'] );
		}
		if ( '' !== $dienst['medewerking'] ) {
			$tekst[] = Diensten::met( $dienst );
		}
		if ( '' !== $dienst['bijzonderheden'] ) {
			$tekst[] = Opmaak::kaal( $dienst['bijzonderheden'] );
		}
		if ( $dienst['livestream'] ) {
			/* translators: %s: webadres. */
			$tekst[] = sprintf( __( 'Bekijk de dienst online: %s', 'baptistengemeente-de-schutse' ), Dienstentab::livestream() );
		}
		return self::afspraak(
			'dienst-' . $dienst['id'],
			$dienst['id'],
			$dienst['start'],
			$dienst['einde'],
			$dienst['titel'] . ( '' !== $dienst['spreker'] ? ' - ' . $dienst['spreker'] : '' ),
			implode( "\n", $tekst ),
			Detailpagina::regel( $dienst['locatie'] ),
			$dienst['url'],
			false
		);
	}

	/** @return string[] */
	private static function activiteit( array $moment ): array {
		$activiteit = $moment['activiteit'];
		$vervalt    = 'vervalt' === $moment['status'];
		$tekst      = array();
		if ( 'verplaatst' === $moment['status'] ) {
			/* translators: 1: oorspronkelijke datum, 2: oorspronkelijke tijd. */
			$tekst[] = sprintf( __( 'Verplaatst van %1$s, %2$s uur', 'baptistengemeente-de-schutse' ), Tijd::toon( $moment['gepland'], 'l j F' ), Tijd::toon( $moment['gepland'], 'H:i' ) );
		}
		if ( '' !== $activiteit['omschrijving'] ) {
			$tekst[] = $activiteit['omschrijving'];
		}
		return self::afspraak(
			// De geplande datum, zodat een verplaatste afspraak dezelfde blijft.
			'activiteit-' . $activiteit['id'] . '-' . $moment['gepland']->format( 'Ymd' ),
			$activiteit['id'],
			$moment['start'],
			$moment['einde'],
			/* translators: %s: naam van de activiteit. */
			$vervalt ? sprintf( __( 'Vervalt: %s', 'baptistengemeente-de-schutse' ), $activiteit['titel'] ) : $activiteit['titel'],
			implode( "\n", $tekst ),
			Detailpagina::regel( $activiteit['locatie'] . "\n" . $activiteit['adres'] ),
			$activiteit['url'],
			$vervalt
		);
	}

	/** @return string[] */
	private static function afspraak( string $uid, int $post_id, \DateTimeImmutable $start, \DateTimeImmutable $einde, string $titel, string $tekst, string $locatie, string $url, bool $vervalt ): array {
		$gewijzigd = gmdate( 'Ymd\THis\Z', (int) get_post_timestamp( $post_id, 'modified' ) );
		$regels    = array(
			'BEGIN:VEVENT',
			'UID:' . $uid . '@' . wp_parse_url( home_url(), PHP_URL_HOST ),
			'DTSTAMP:' . $gewijzigd,
			'LAST-MODIFIED:' . $gewijzigd,
			// UTC, zodat elke agenda-app zelf de juiste zomer- of wintertijd toont.
			'DTSTART:' . gmdate( 'Ymd\THis\Z', $start->getTimestamp() ),
			'DTEND:' . gmdate( 'Ymd\THis\Z', $einde->getTimestamp() ),
			'SUMMARY:' . self::tekst( $titel ),
			'STATUS:' . ( $vervalt ? 'CANCELLED' : 'CONFIRMED' ),
			'URL:' . esc_url_raw( $url ),
		);
		if ( '' !== $tekst ) {
			$regels[] = 'DESCRIPTION:' . self::tekst( $tekst );
		}
		if ( '' !== $locatie ) {
			$regels[] = 'LOCATION:' . self::tekst( $locatie );
		}
		$regels[] = 'END:VEVENT';
		return $regels;
	}

	/** Platte tekst volgens RFC 5545; regeleinden en scheidingstekens krijgen een backslash. */
	private static function tekst( string $tekst ): string {
		$tekst = html_entity_decode( wp_strip_all_tags( $tekst ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$tekst = str_replace( array( "\r\n", "\r" ), "\n", $tekst );
		$tekst = (string) preg_replace( '/[\x00-\x09\x0B-\x1F\x7F]/', ' ', $tekst );
		return str_replace( array( '\\', ';', ',', "\n" ), array( '\\\\', '\;', '\,', '\n' ), $tekst );
	}

	/** Breekt regels af op 75 bytes, zonder een letter met accent te splitsen. */
	private static function vouw( string $regel ): string {
		$uit    = '';
		$lengte = 0;
		foreach ( preg_split( '//u', $regel, -1, PREG_SPLIT_NO_EMPTY ) ?: array() as $teken ) {
			if ( $lengte + strlen( $teken ) > 75 ) {
				$uit   .= "\r\n ";
				$lengte = 1;
			}
			$uit    .= $teken;
			$lengte += strlen( $teken );
		}
		return $uit;
	}

	/**
	 * Eén kleine knop. Die opent een venstertje met de keuze per agenda-app, zonder JavaScript.
	 *
	 * @param array<string,mixed> $attributen
	 */
	public function blok( array $attributen ): string {
		$feed   = in_array( $attributen['feed'] ?? '', self::FEEDS, true ) ? $attributen['feed'] : 'alles';
		// Op de knop zelf, zodat de keuze blijft gelden als naast_elkaar() rijen samenvoegt.
		$plek   = in_array( $attributen['uitlijning'] ?? '', array( 'midden', 'rechts' ), true ) ? ' is-' . $attributen['uitlijning'] : '';
		$soort  = 'agenda' === $feed ? ' is-activiteit' : '';
		$url    = self::url( $feed );
		$webcal = (string) preg_replace( '#^https?:#', 'webcal:', $url );
		$id     = wp_unique_prefixed_id( 'bgds-abonneren-' );
		$namen  = array(
			'alles'    => __( 'Agenda', 'baptistengemeente-de-schutse' ),
			'diensten' => __( 'Diensten', 'baptistengemeente-de-schutse' ),
			'agenda'   => __( 'Activiteiten', 'baptistengemeente-de-schutse' ),
		);
		$titels = array(
			'alles'    => __( 'Abonneren op de hele agenda', 'baptistengemeente-de-schutse' ),
			'diensten' => __( 'Abonneren op de diensten', 'baptistengemeente-de-schutse' ),
			'agenda'   => __( 'Abonneren op de activiteiten', 'baptistengemeente-de-schutse' ),
		);
		$lijn   = 'fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"';

		return '<div ' . get_block_wrapper_attributes( array( 'class' => 'bgds-abonneren' ) ) . '>' . self::BEGIN
			. '<button type="button" class="bgds-mini' . $plek . $soort . '" popovertarget="' . esc_attr( $id ) . '" aria-haspopup="dialog" aria-label="' . esc_attr( $titels[ $feed ] ) . '">'
			. '<span class="bgds-mini__vak"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Zm-1 5h16M8 3v4m8-4v4m-4 6v4m-2-2h4" ' . $lijn . '/></svg></span>'
			. '<span class="bgds-mini__tekst"><span class="bgds-mini__titel">' . esc_html( $namen[ $feed ] ) . '</span><span class="bgds-mini__sub">' . esc_html__( 'Abonneren', 'baptistengemeente-de-schutse' ) . '</span></span>'
			. '<svg class="bgds-mini__pijl" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M4 12h16m-6-6 6 6-6 6" ' . $lijn . '/></svg></button>'
			. '<div class="bgds-venster' . $soort . '" id="' . esc_attr( $id ) . '" popover role="dialog" aria-labelledby="' . esc_attr( $id ) . '-titel">'
			. '<p class="bgds-venster__titel" id="' . esc_attr( $id ) . '-titel">' . esc_html( $titels[ $feed ] ) . '</p>'
			. '<p>' . esc_html__( 'Kies je agenda-app. Wijzigingen komen daarna vanzelf mee.', 'baptistengemeente-de-schutse' ) . '</p>'
			. '<p class="bgds-venster__knoppen"><a class="wp-element-button" href="' . esc_url( $webcal ) . '">' . esc_html__( 'Apple Agenda of Outlook', 'baptistengemeente-de-schutse' ) . '</a> '
			. '<a class="wp-element-button" href="' . esc_url( 'https://calendar.google.com/calendar/r?cid=' . rawurlencode( $webcal ) ) . '" rel="noopener">' . esc_html__( 'Google Agenda', 'baptistengemeente-de-schutse' ) . '</a></p>'
			. '<p class="bgds-venster__adres">' . esc_html__( 'Lukt het niet? Voeg dan dit adres toe in je agenda-app:', 'baptistengemeente-de-schutse' ) . ' <a href="' . esc_url( $url ) . '">' . esc_html( $url ) . '</a></p>'
			. '<button type="button" class="bgds-venster__sluit" popovertarget="' . esc_attr( $id ) . '" popovertargetaction="hide">' . esc_html__( 'Sluiten', 'baptistengemeente-de-schutse' ) . '</button>'
			. '</div>' . self::EINDE . '</div>';
	}

	/** Zet abonneerknoppen die direct na elkaar komen in één rij, ook als de codes op dezelfde regel staan. */
	public function naast_elkaar( string $html ): string {
		if ( ! str_contains( $html, self::BEGIN ) ) {
			return $html;
		}
		$begin = '<div [^>]*>' . preg_quote( self::BEGIN, '#' );
		$einde = preg_quote( self::EINDE, '#' ) . '</div>';
		$html  = preg_replace( "#<p>((?:\s|<br ?/?>|$begin.*?$einde)+)</p>#s", '$1', $html ) ?? $html;
		return preg_replace( "#$einde(?:\s|<br ?/?>)*$begin#", '', $html ) ?? $html;
	}
}
