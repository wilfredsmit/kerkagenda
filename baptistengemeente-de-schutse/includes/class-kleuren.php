<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Aanpasbare kleuren, op de pagina Agenda > Instellingen.
 *
 * Een lege kleur betekent: de standaard uit stijl.css, of de kleur van het thema.
 */
final class Kleuren {

	public const OPTIE = 'bgds_kleuren';

	/** Achtergronden; hiervan is ook de transparantie instelbaar, bewaard als {naam}-transparant in procenten. */
	private const ACHTERGRONDEN = array( 'vlak', 'kaart', 'vervallen-vlak', 'knop' );

	public static function start(): void {
		add_action( 'init', array( self::class, 'stijl' ), 12 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'scripts' ) );
	}

	/**
	 * Alle kleuren per groep: label, standaardkleur en zo nodig een eigen CSS-regel.
	 * Zonder eigen regel wordt de variabele --bgds-{naam} uit stijl.css gevuld.
	 *
	 * @return array<string,array<string,array{0:string,1:string,2?:string}>>
	 */
	private static function groepen(): array {
		return array(
			__( 'Kaarten in de agenda en abonneerknoppen', 'baptistengemeente-de-schutse' ) => array(
				'accent'  => array( __( 'Datum, klokje en "Details"', 'baptistengemeente-de-schutse' ), '#8a5d22' ),
				'vlak'    => array( __( 'Vakje achter de datum', 'baptistengemeente-de-schutse' ), '#f4e9da' ),
				'titel'   => array( __( 'Titel en omschrijving', 'baptistengemeente-de-schutse' ), '#1a1a1a' ),
				'moment'  => array( __( 'Tijd, spreker en locatie', 'baptistengemeente-de-schutse' ), '#50504c' ),
				'kaart'   => array( __( 'Achtergrond van de kaart', 'baptistengemeente-de-schutse' ), '#ffffff' ),
				'rand'    => array( __( 'Rand van de kaart', 'baptistengemeente-de-schutse' ), '#e9e7e1' ),
				'schaduw' => array( __( 'Schaduw onder de kaart', 'baptistengemeente-de-schutse' ), '#3c3214' ),
			),
			__( 'Kaarten die vervallen', 'baptistengemeente-de-schutse' ) => array(
				'vervallen-accent' => array( __( 'Datum, klokje en "Details"', 'baptistengemeente-de-schutse' ), '#5f6368' ),
				'vervallen-vlak'   => array( __( 'Vakje achter de datum', 'baptistengemeente-de-schutse' ), '#ececec' ),
			),
			__( 'Overig (leeg is de kleur van het thema)', 'baptistengemeente-de-schutse' ) => array(
				'kop'       => array( __( 'Maand en tussenkop in de agenda', 'baptistengemeente-de-schutse' ), '', '.bgds-maand__kop,.bgds-maand__eerder{color:%s}' ),
				'knop'      => array( __( 'Achtergrond van overige knoppen', 'baptistengemeente-de-schutse' ), '', '.bgds-abonneren .wp-element-button,.bgds-video .wp-element-button{background:%s}' ),
				'knoptekst' => array( __( 'Tekst op overige knoppen', 'baptistengemeente-de-schutse' ), '', '.bgds-abonneren .wp-element-button,.bgds-video .wp-element-button{color:%s}' ),
			),
		);
	}

	/** @return array<string,array{0:string,1:string,2?:string}> */
	private static function velden(): array {
		return array_merge( ...array_values( self::groepen() ) );
	}

	/** @return array<string,string> */
	private static function gekozen(): array {
		$waarden = get_option( self::OPTIE, array() );
		return is_array( $waarden ) ? $waarden : array();
	}

	/** Bewaart alleen geldige kleuren die afwijken van de standaard; bij een fout blijft de oude kleur staan. */
	public static function controleer( mixed $invoer ): array {
		$oud = self::gekozen();
		if ( ! is_array( $invoer ) ) {
			return $oud;
		}
		$goed = array();
		foreach ( self::velden() as $naam => $veld ) {
			$waarde = is_string( $invoer[ $naam ] ?? '' ) ? strtolower( trim( $invoer[ $naam ] ?? '' ) ) : 'x';
			if ( 1 === preg_match( '/^([0-9a-f]{3}|[0-9a-f]{6})$/D', $waarde ) ) {
				$waarde = '#' . $waarde;
			}
			if ( '' !== $waarde && ! sanitize_hex_color( $waarde ) ) {
				/* translators: %s: naam van de kleur. */
				add_settings_error( self::OPTIE, 'bgds_kleur_' . $naam, sprintf( __( '%s: vul een geldige kleurcode in, bijvoorbeeld #8a5d22. De oude kleur is bewaard.', 'baptistengemeente-de-schutse' ), $veld[0] ) );
				$waarde = $oud[ $naam ] ?? '';
			}
			if ( '' !== $waarde && $veld[1] !== $waarde ) {
				$goed[ $naam ] = $waarde;
			}
			// Zonder kleur (dan geldt het thema) valt er niets doorzichtig te maken.
			$procent = self::procent( $invoer, $naam );
			if ( $procent && ( '' !== $waarde || '' !== $veld[1] ) ) {
				$goed[ $naam . '-transparant' ] = $procent;
			}
		}
		return $goed;
	}

	/** Transparantie van een achtergrond: 0 is dekkend, 100 onzichtbaar. */
	private static function procent( array $waarden, string $naam ): int {
		$procent = $waarden[ $naam . '-transparant' ] ?? 0;
		return in_array( $naam, self::ACHTERGRONDEN, true ) && is_numeric( $procent ) ? min( 100, max( 0, (int) $procent ) ) : 0;
	}

	/** Voegt de transparantie toe als laatste twee tekens van de kleurcode. */
	private static function doorzichtig( string $kleur, int $procent ): string {
		if ( 4 === strlen( $kleur ) ) {
			$kleur = (string) preg_replace( '/[0-9a-f]/i', '$0$0', $kleur );
		}
		return $kleur . sprintf( '%02x', (int) round( ( 100 - $procent ) * 2.55 ) );
	}

	/** De gekozen kleuren als CSS, achter stijl.css. */
	public static function css(): string {
		$variabelen = '';
		$regels     = '';
		$gekozen    = self::gekozen();
		foreach ( self::velden() as $naam => $veld ) {
			$kleur = sanitize_hex_color( is_string( $gekozen[ $naam ] ?? null ) ? $gekozen[ $naam ] : '' );
			$procent = self::procent( $gekozen, $naam );
			if ( $procent ) {
				$kleur = $kleur ?: $veld[1];
			}
			if ( ! $kleur ) {
				continue;
			}
			if ( $procent ) {
				$kleur = self::doorzichtig( $kleur, $procent );
			}
			if ( isset( $veld[2] ) ) {
				$regels .= sprintf( $veld[2], $kleur );
			} else {
				$variabelen .= "--bgds-$naam:$kleur;";
			}
		}
		return ( $variabelen ? ":root{{$variabelen}}" : '' ) . $regels;
	}

	public static function stijl(): void {
		$css = self::css();
		if ( '' !== $css ) {
			wp_add_inline_style( 'bgds-stijl', $css );
		}
	}

	public static function scripts( string $scherm ): void {
		if ( Instellingen::scherm() !== $scherm ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'bgds-stijl' );
		wp_enqueue_style( 'bgds-beheer', plugins_url( 'assets/beheer.css', BESTAND ), array(), VERSIE );
		wp_enqueue_script( 'bgds-kleuren', plugins_url( 'assets/kleuren.js', BESTAND ), array( 'jquery', 'wp-color-picker' ), VERSIE, true );
	}

	private static function schuif( string $naam, int $procent ): string {
		return sprintf(
			'<div class="bgds-schuif"><label for="bgds-transparant-%1$s">%2$s</label> <input type="range" min="0" max="100" step="5" id="bgds-transparant-%1$s" name="%3$s[%1$s-transparant]" value="%4$d" data-voor="%1$s"> <output for="bgds-transparant-%1$s">%4$d%%</output></div>',
			esc_attr( $naam ),
			esc_html__( 'Transparantie', 'baptistengemeente-de-schutse' ),
			esc_attr( self::OPTIE ),
			$procent
		);
	}

	/** De kleurvelden op de instellingenpagina, met een voorbeeld dat meeverandert. */
	public static function formulier(): void {
		$gekozen = self::gekozen();
		echo '<h2>' . esc_html__( 'Kleuren', 'baptistengemeente-de-schutse' ) . '</h2><p>' . esc_html__( 'Kies kleuren die genoeg van elkaar verschillen, zodat de tekst goed leesbaar blijft. Het voorbeeld verandert mee; de website pas na opslaan.', 'baptistengemeente-de-schutse' ) . '</p>';
		echo '<div class="bgds-kleuren"><div>';
		foreach ( self::groepen() as $titel => $velden ) {
			echo '<h3>' . esc_html( $titel ) . '</h3><table class="form-table" role="presentation">';
			foreach ( $velden as $naam => $veld ) {
				printf(
					'<tr><th scope="row"><label for="bgds-kleur-%1$s">%2$s</label></th><td><input type="text" class="bgds-kleur" id="bgds-kleur-%1$s" name="%3$s[%1$s]" value="%4$s" data-naam="%1$s" data-default-color="%5$s" maxlength="7">%6$s</td></tr>',
					esc_attr( $naam ),
					esc_html( $veld[0] ),
					esc_attr( self::OPTIE ),
					esc_attr( $gekozen[ $naam ] ?? $veld[1] ),
					esc_attr( $veld[1] ),
					in_array( $naam, self::ACHTERGRONDEN, true ) ? self::schuif( $naam, self::procent( $gekozen, $naam ) ) : '' // phpcs:ignore WordPress.Security.EscapeOutput -- ge-escaped in schuif().
				);
			}
			echo '</table>';
		}
		echo '</div>';
		echo '<div class="bgds-maand" id="bgds-voorbeeld" inert>' . ( new Agendablokken() )->voorbeeld() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- ge-escaped in rij().
		echo '</div>';
	}
}
