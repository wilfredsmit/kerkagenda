<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Ronding van de hoeken en sterkte van de schaduw, voor alle kaarten, knoppen en afbeeldingen van de plug-in.
 *
 * Beide zijn percentages van de standaard in algemeen/stijl.css.
 */
final class Vorm {

	public const RONDING = 'bgds_ronding';
	public const SCHADUW = 'bgds_schaduw';

	private const STANDAARD = 100;

	/** Hoogste percentage. */
	private const MAX = array(
		self::RONDING => 100,
		self::SCHADUW => 300,
	);

	/** Zichtbaarheid van de schaduw in rust en onder de muis, bij 100%; gelijk aan algemeen/stijl.css en kleuren.js. */
	private const RUST  = 9;
	private const ZWEEF = 16;

	public static function start(): void {
		add_action( 'init', array( self::class, 'stijl' ), 12 );
	}

	/** @return array<string,callable> */
	public static function opties(): array {
		return array(
			self::RONDING => static fn( mixed $invoer ): int => self::controleer( $invoer, self::RONDING ),
			self::SCHADUW => static fn( mixed $invoer ): int => self::controleer( $invoer, self::SCHADUW ),
		);
	}

	/** Een heel percentage binnen de grenzen; bij onzin blijft de oude waarde staan. */
	private static function controleer( mixed $invoer, string $optie ): int {
		return is_scalar( $invoer ) && is_numeric( $invoer ) ? min( self::MAX[ $optie ], max( 0, (int) $invoer ) ) : self::waarde( $optie );
	}

	private static function waarde( string $optie ): int {
		$waarde = get_option( $optie, self::STANDAARD );
		return is_numeric( $waarde ) ? min( self::MAX[ $optie ], max( 0, (int) $waarde ) ) : self::STANDAARD;
	}

	/** Alleen wat afwijkt van de standaard. */
	public static function css(): string {
		$ronding = self::waarde( self::RONDING );
		$schaduw = self::waarde( self::SCHADUW );
		$css     = self::STANDAARD === $ronding ? '' : '--bgds-ronding:' . self::deel( $ronding ) . ';';
		$css    .= self::STANDAARD === $schaduw ? '' : '--bgds-schaduw-rust:' . self::deel( $schaduw * self::RUST ) . '%;--bgds-schaduw-zweef:' . self::deel( $schaduw * self::ZWEEF ) . '%;';
		return '' === $css ? '' : ":root{{$css}}";
	}

	/** Honderdste deel, met een punt: in CSS mag geen komma staan. */
	private static function deel( int $getal ): string {
		return rtrim( rtrim( number_format( $getal / 100, 2, '.', '' ), '0' ), '.' );
	}

	public static function stijl(): void {
		$css = self::css();
		if ( '' !== $css ) {
			wp_add_inline_style( 'bgds-stijl', $css );
		}
	}

	/** De twee schuiven, met een voorbeeld dat meeverandert. */
	public static function formulier(): void {
		echo '<h2>' . esc_html__( 'Hoeken en schaduw', 'baptistengemeente-de-schutse' ) . '</h2><p>' . esc_html__( 'Geldt voor alle kaarten, knoppen en afbeeldingen van Kerkagenda, bij diensten en activiteiten. Het voorbeeld verandert mee; de website pas na opslaan.', 'baptistengemeente-de-schutse' ) . '</p>';
		echo '<div class="bgds-kleuren"><div><table class="form-table" role="presentation">';
		self::schuif( self::RONDING, 'ronding', __( 'Ronding van de hoeken', 'baptistengemeente-de-schutse' ), 5, __( '0% geeft rechte hoeken, 100% de volledige ronding.', 'baptistengemeente-de-schutse' ) );
		self::schuif( self::SCHADUW, 'schaduw', __( 'Sterkte van de schaduw', 'baptistengemeente-de-schutse' ), 10, __( '0% is geen schaduw, 100% de standaard en 300% het sterkst. De kleur van de schaduw kies je op de tabbladen Diensten en Activiteiten.', 'baptistengemeente-de-schutse' ) );
		$kaarten = new Agendablokken();
		echo '</table></div><div class="bgds-maand" id="bgds-voorbeeld" inert>' . $kaarten->voorbeeld( false ) . '<br>' . $kaarten->voorbeeld( true ) . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- ge-escaped in voorbeeld().
	}

	private static function schuif( string $optie, string $naam, string $label, int $stap, string $uitleg ): void {
		printf(
			'<tr><th scope="row"><label for="bgds-vorm-%1$s">%2$s</label></th><td><div class="bgds-schuif"><input type="range" min="0" max="%3$d" step="%4$d" id="bgds-vorm-%1$s" name="%5$s" value="%6$d" data-vorm="%1$s" aria-describedby="bgds-vorm-%1$s-uitleg"> <output for="bgds-vorm-%1$s">%6$d%%</output></div><p class="description" id="bgds-vorm-%1$s-uitleg">%7$s</p></td></tr>',
			esc_attr( $naam ),
			esc_html( $label ),
			(int) self::MAX[ $optie ],
			(int) $stap,
			esc_attr( $optie ),
			(int) self::waarde( $optie ),
			esc_html( $uitleg )
		);
	}
}
