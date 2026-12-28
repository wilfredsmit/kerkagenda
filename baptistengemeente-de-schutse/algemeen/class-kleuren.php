<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Aanpasbare kleuren. Welke er zijn, staat in het tabblad van elk onderdeel, zie Instellingentab::kleuren().
 *
 * Een lege kleur betekent: de standaard uit algemeen/stijl.css, of de kleur van het thema.
 */
final class Kleuren {

	public const OPTIE = 'bgds_kleuren';

	/** Achtergronden; hiervan is ook de transparantie instelbaar, bewaard als {naam}-transparant in procenten. */
	private const ACHTERGRONDEN = array( 'vlak', 'kaart', 'activiteit-vlak', 'activiteit-kaart', 'vervallen-vlak', 'knop' );

	/** Randen van een kaart; hiervan is ook de dikte instelbaar, bewaard als {naam}-dikte in pixels. */
	private const RANDEN = array( 'rand', 'activiteit-rand' );

	/** Dikte van de rand in pixels, gelijk aan algemeen/stijl.css, en de dikste die kan. */
	private const DIKTE     = 1;
	private const MAX_DIKTE = 10;

	/** Kleuren van een kaart en de detailpagina: naam => standaardkleur, gelijk aan die bovenaan algemeen/stijl.css; leeg is de kleur van het thema. */
	private const KAART = array(
		'titel'       => '#1a1a1a',
		'paginatitel' => '',
		'paginaicoon' => '',
		'tekst'       => '#1a1a1a',
		'moment'      => '#50504c',
		'accent'      => '#8a5d22',
		'vlak'        => '#f4e9da',
		'kaart'       => '#ffffff',
		'rand'        => '#e9e7e1',
		'schaduw'     => '#3c3214',
	);

	/** Activiteiten hebben dezelfde kleuren als diensten, met dit ervoor. */
	private const ACTIVITEIT = 'activiteit-';

	public static function start(): void {
		add_action( 'init', array( self::class, 'stijl' ), 12 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'scripts' ) );
	}

	/**
	 * Alle kleuren van één tabblad, of van alle samen: naam => label, standaardkleur en zo nodig een eigen CSS-regel.
	 * Zonder eigen regel wordt de variabele --bgds-{naam} uit algemeen/stijl.css gevuld.
	 *
	 * @return array<string,array{0:string,1:string,2?:string}>
	 */
	private static function velden( ?string $tab = null ): array {
		$velden = array();
		foreach ( Instellingen::tabs() as $sleutel => $onderdeel ) {
			if ( null === $tab || $tab === $sleutel ) {
				$velden = array_merge( $velden, ...array_values( $onderdeel->kleuren() ) );
			}
		}
		return $velden;
	}

	/**
	 * De kleurvelden voor de kaarten van diensten of activiteiten.
	 *
	 * @return array<string,array{0:string,1:string,2?:string}>
	 */
	public static function kaart( bool $activiteit ): array {
		$labels = array(
			'titel'       => __( 'Titel op de kaart', 'baptistengemeente-de-schutse' ),
			'paginatitel' => __( 'Titel op de detailpagina (leeg is de kleur van het thema)', 'baptistengemeente-de-schutse' ),
			'paginaicoon' => __( 'Icoontjes op de detailpagina (leeg is de kleur van de tekst)', 'baptistengemeente-de-schutse' ),
			'tekst'       => __( 'Omschrijving', 'baptistengemeente-de-schutse' ),
			'moment'      => $activiteit ? __( 'Tijd en locatie', 'baptistengemeente-de-schutse' ) : __( 'Tijd en spreker', 'baptistengemeente-de-schutse' ),
			'accent'      => __( 'Datum, icoontjes en "Details" op de kaart', 'baptistengemeente-de-schutse' ),
			'vlak'        => __( 'Vakje achter de datum', 'baptistengemeente-de-schutse' ),
			'kaart'       => __( 'Achtergrond van de kaart', 'baptistengemeente-de-schutse' ),
			'rand'        => __( 'Rand van de kaart', 'baptistengemeente-de-schutse' ),
			'schaduw'     => __( 'Schaduw onder de kaart', 'baptistengemeente-de-schutse' ),
		);
		$velden = array();
		foreach ( self::KAART as $naam => $standaard ) {
			$velden[ ( $activiteit ? self::ACTIVITEIT : '' ) . $naam ] = array( $labels[ $naam ], $standaard );
		}
		// Een eigen regel, zodat zonder keuze de kleur van het thema blijft. De pagina heeft een andere achtergrond dan de kaart.
		$pagina = '.bgds-pagina' . ( $activiteit ? '.is-activiteit' : ':not(.is-activiteit)' );
		$velden[ ( $activiteit ? self::ACTIVITEIT : '' ) . 'paginatitel' ][] = $pagina . ' .bgds-pagina__titel{color:%s}';
		$velden[ ( $activiteit ? self::ACTIVITEIT : '' ) . 'paginaicoon' ][] = $pagina . ' .bgds-pagina__zij .bgds-icoon{color:%s}';
		return $velden;
	}

	/**
	 * Tot 1.33.0 hadden diensten en activiteiten dezelfde kleuren. Geeft de activiteiten die kleuren ook, zodat er niets verandert.
	 *
	 * @param array<string,mixed> $kleuren
	 * @return array<string,mixed>
	 */
	public static function splits( array $kleuren ): array {
		foreach ( array_keys( self::KAART ) as $naam ) {
			foreach ( array( $naam, $naam . '-transparant' ) as $sleutel ) {
				if ( isset( $kleuren[ $sleutel ] ) ) {
					$kleuren += array( self::ACTIVITEIT . $sleutel => $kleuren[ $sleutel ] );
				}
			}
		}
		return $kleuren;
	}

	/**
	 * Tot 1.37.0 hadden titel en omschrijving dezelfde kleur. Geeft de omschrijving die kleur ook, zodat die niet verandert.
	 *
	 * @param array<string,mixed> $kleuren
	 * @return array<string,mixed>
	 */
	public static function splits_tekst( array $kleuren ): array {
		foreach ( array( '', self::ACTIVITEIT ) as $soort ) {
			if ( isset( $kleuren[ $soort . 'titel' ] ) ) {
				$kleuren += array( $soort . 'tekst' => $kleuren[ $soort . 'titel' ] );
			}
		}
		return $kleuren;
	}

	/**
	 * Eén keer, na een update.
	 *
	 * @param callable(array<string,mixed>):array<string,mixed> $splits splits() of splits_tekst().
	 */
	public static function neem_over( callable $splits ): void {
		$kleuren = self::gekozen();
		if ( $kleuren ) {
			update_option( self::OPTIE, $splits( $kleuren ) );
		}
	}

	/** @return array<string,string> */
	private static function gekozen(): array {
		$waarden = get_option( self::OPTIE, array() );
		return is_array( $waarden ) ? $waarden : array();
	}

	/**
	 * Bewaart alleen geldige kleuren die afwijken van de standaard; bij een fout blijft de oude kleur staan.
	 * Alle kleuren zitten in één optie: '_tab' zegt van welk tabblad ze komen, de rest blijft dan ongemoeid.
	 */
	public static function controleer( mixed $invoer ): array {
		$oud = self::gekozen();
		if ( ! is_array( $invoer ) ) {
			return $oud;
		}
		$tab    = is_string( $invoer['_tab'] ?? null ) ? $invoer['_tab'] : null;
		$velden = self::velden( $tab );
		$goed   = array();
		if ( null !== $tab ) {
			$goed = array_filter( $oud, static fn( string $naam ): bool => ! isset( $velden[ preg_replace( '/-(transparant|dikte)$/', '', $naam ) ] ), ARRAY_FILTER_USE_KEY );
		}
		foreach ( $velden as $naam => $veld ) {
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
			$dikte = self::dikte( $invoer, $naam );
			if ( self::DIKTE !== $dikte ) {
				$goed[ $naam . '-dikte' ] = $dikte;
			}
		}
		return $goed;
	}

	/** Transparantie van een achtergrond: 0 is dekkend, 100 onzichtbaar. */
	private static function procent( array $waarden, string $naam ): int {
		$procent = $waarden[ $naam . '-transparant' ] ?? 0;
		return in_array( $naam, self::ACHTERGRONDEN, true ) && is_numeric( $procent ) ? min( 100, max( 0, (int) $procent ) ) : 0;
	}

	/** Dikte van een rand; bij iets anders dan een rand of een getal de standaard. */
	private static function dikte( array $waarden, string $naam ): int {
		$dikte = $waarden[ $naam . '-dikte' ] ?? self::DIKTE;
		return in_array( $naam, self::RANDEN, true ) && is_numeric( $dikte ) ? min( self::MAX_DIKTE, max( 0, (int) $dikte ) ) : self::DIKTE;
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
			$dikte = self::dikte( $gekozen, $naam );
			if ( self::DIKTE !== $dikte ) {
				$variabelen .= "--bgds-$naam-dikte:{$dikte}px;";
			}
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
		wp_enqueue_style( 'bgds-agenda' ); // Voor het voorbeeld.
		wp_enqueue_style( 'bgds-kleuren', plugins_url( 'algemeen/kleuren.css', BESTAND ), array(), VERSIE );
		wp_enqueue_script( 'bgds-kleuren', plugins_url( 'algemeen/kleuren.js', BESTAND ), array( 'jquery', 'wp-color-picker' ), VERSIE, true );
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

	private static function schuif_dikte( string $naam, int $dikte ): string {
		return sprintf(
			'<div class="bgds-schuif"><label for="bgds-dikte-%1$s">%2$s</label> <input type="range" min="0" max="%3$d" id="bgds-dikte-%1$s" name="%4$s[%1$s-dikte]" value="%5$d" data-dikte="%1$s"> <output for="bgds-dikte-%1$s">%5$d px</output></div>',
			esc_attr( $naam ),
			esc_html__( 'Dikte (0 is geen rand)', 'baptistengemeente-de-schutse' ),
			self::MAX_DIKTE,
			esc_attr( self::OPTIE ),
			$dikte
		);
	}

	/** De kleurvelden van een tabblad, zo mogelijk met een voorbeeld dat meeverandert. */
	public static function formulier( Instellingentab $tab ): void {
		$gekozen   = self::gekozen();
		$voorbeeld = $tab->kleurvoorbeeld();
		echo '<h2>' . esc_html__( 'Kleuren', 'baptistengemeente-de-schutse' ) . '</h2><p>' . esc_html__( 'Kies kleuren die genoeg van elkaar verschillen, zodat de tekst goed leesbaar blijft.', 'baptistengemeente-de-schutse' );
		echo '' !== $voorbeeld ? ' ' . esc_html__( 'Het voorbeeld verandert mee; de website pas na opslaan.', 'baptistengemeente-de-schutse' ) : '';
		printf( '</p><input type="hidden" name="%1$s[_tab]" value="%2$s">', esc_attr( self::OPTIE ), esc_attr( $tab->sleutel() ) );
		echo '' !== $tab->kleuruitleg() ? '<p>' . esc_html( $tab->kleuruitleg() ) . '</p>' : '';
		echo '' !== $voorbeeld ? '<div class="bgds-kleuren"><div>' : '<div><div>';
		foreach ( $tab->kleuren() as $titel => $velden ) {
			echo '<h3>' . esc_html( $titel ) . '</h3><table class="form-table" role="presentation">';
			foreach ( $velden as $naam => $veld ) {
				printf(
					'<tr><th scope="row"><label for="bgds-kleur-%1$s">%2$s</label></th><td><input type="text" class="bgds-kleur" id="bgds-kleur-%1$s" name="%3$s[%1$s]" value="%4$s" data-naam="%1$s" data-default-color="%5$s" maxlength="7">%6$s</td></tr>',
					esc_attr( $naam ),
					esc_html( $veld[0] ),
					esc_attr( self::OPTIE ),
					esc_attr( $gekozen[ $naam ] ?? $veld[1] ),
					esc_attr( $veld[1] ),
					in_array( $naam, self::ACHTERGRONDEN, true ) ? self::schuif( $naam, self::procent( $gekozen, $naam ) ) : ( in_array( $naam, self::RANDEN, true ) ? self::schuif_dikte( $naam, self::dikte( $gekozen, $naam ) ) : '' ) // phpcs:ignore WordPress.Security.EscapeOutput -- ge-escaped in schuif() en schuif_dikte().
				);
			}
			echo '</table>';
		}
		echo '</div>';
		if ( '' !== $voorbeeld ) {
			echo '<div class="bgds-maand" id="bgds-voorbeeld" inert>' . $voorbeeld . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- ge-escaped door het onderdeel.
		}
		echo '</div>';
	}
}
