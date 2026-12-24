<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Datum en tijd, altijd in Europe/Amsterdam, ongeacht de instelling van de site.
 */
final class Tijd {

	public const OPSLAG = 'Y-m-d H:i';

	public static function zone(): \DateTimeZone {
		return new \DateTimeZone( 'Europe/Amsterdam' );
	}

	public static function nu(): \DateTimeImmutable {
		return new \DateTimeImmutable( 'now', self::zone() );
	}

	public static function is_datum( string $datum ): bool {
		return 1 === preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/D', $datum, $d )
			&& checkdate( (int) $d[2], (int) $d[3], (int) $d[1] );
	}

	public static function is_tijd( string $tijd ): bool {
		return 1 === preg_match( '/^([01]\d|2[0-3]):[0-5]\d$/D', $tijd );
	}

	/** Aantal minuten na middernacht. */
	public static function minuten( string $tijd ): int {
		return (int) substr( $tijd, 0, 2 ) * 60 + (int) substr( $tijd, 3, 2 );
	}

	/** Leest een opgeslagen lokale tijd ("2027-03-28 10:00"). */
	public static function lees( string $waarde ): ?\DateTimeImmutable {
		$delen = explode( ' ', $waarde );
		if ( 2 !== count( $delen ) || ! self::is_datum( $delen[0] ) || ! self::is_tijd( $delen[1] ) ) {
			return null;
		}
		return new \DateTimeImmutable( $waarde, self::zone() );
	}

	/** Datum met tijd als HTML: "zondag 28 maart 2027, 10:00–11:30 uur". */
	public static function moment( \DateTimeImmutable $start, ?\DateTimeImmutable $einde ): string {
		return sprintf(
			'<time datetime="%1$s">%2$s</time>',
			esc_attr( $start->format( 'c' ) ),
			/* translators: 1: datum, 2: tijd. */
			esc_html( sprintf( __( '%1$s, %2$s uur', 'baptistengemeente-de-schutse' ), self::toon( $start, 'l j F Y' ), self::tijden( $start, $einde ) ) )
		);
	}

	public static function tijden( \DateTimeImmutable $start, ?\DateTimeImmutable $einde ): string {
		return self::toon( $start, 'H:i' ) . ( $einde ? '–' . self::toon( $einde, 'H:i' ) : '' );
	}

	public static function toon( \DateTimeImmutable $moment, string $formaat ): string {
		return (string) wp_date( $formaat, $moment->getTimestamp(), self::zone() );
	}
}
