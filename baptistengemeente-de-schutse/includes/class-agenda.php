<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Berekent alle data van activiteiten. Website en iCal gebruiken allebei deze klasse.
 */
final class Agenda {

	/**
	 * Alle momenten van gepubliceerde activiteiten die (deels) binnen de periode vallen.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function momenten( \DateTimeImmutable $van, \DateTimeImmutable $tot, ?int $activiteit_id = null ): array {
		$vakanties = Vakanties::periodes();
		$momenten  = array();
		foreach ( Activiteiten::gepubliceerd( $activiteit_id ) as $activiteit ) {
			array_push( $momenten, ...self::bereken( $activiteit, $vakanties, $van, $tot ) );
		}
		usort( $momenten, static fn( array $a, array $b ): int => array( $a['start'], $a['activiteit']['titel'] ) <=> array( $b['start'], $b['activiteit']['titel'] ) );
		return $momenten;
	}

	/**
	 * Momenten van één activiteit. Een uitzondering gaat altijd vóór een vakantie.
	 *
	 * @param array<string,mixed>                $activiteit
	 * @param array<int,array{0:string,1:string}> $vakanties
	 * @return array<int,array<string,mixed>>
	 */
	public static function bereken( array $activiteit, array $vakanties, \DateTimeImmutable $van, \DateTimeImmutable $tot ): array {
		$uitzonderingen = array_column( $activiteit['uitzonderingen'], null, 'datum' );
		$momenten       = array();

		// Een activiteit kan net voor de periode begonnen zijn, daarom één dag marge.
		$van_dag = $van->setTimezone( Tijd::zone() )->modify( '-1 day' )->format( 'Y-m-d' );
		$tot_dag = $tot->setTimezone( Tijd::zone() )->format( 'Y-m-d' );
		foreach ( self::datums( $activiteit, $van_dag, $tot_dag ) as $datum ) {
			if ( isset( $uitzonderingen[ $datum ] ) || self::in_vakantie( $activiteit, $vakanties, $datum ) ) {
				continue;
			}
			$momenten[] = self::moment( $activiteit, $datum, null );
		}
		// Los van de periode bekeken: verplaatsen kan een datum de periode in of uit schuiven.
		foreach ( $uitzonderingen as $datum => $uitzondering ) {
			if ( self::is_datum_van( $activiteit, $datum ) ) {
				$momenten[] = self::moment( $activiteit, $datum, $uitzondering );
			}
		}
		return array_values( array_filter( $momenten, static fn( array $m ): bool => $m['einde'] > $van && $m['start'] < $tot ) );
	}

	/** Hoort deze datum bij het ritme van de activiteit? */
	public static function is_datum_van( array $activiteit, string $datum ): bool {
		return array( $datum ) === self::datums( $activiteit, $datum, $datum );
	}

	/**
	 * Data volgens het ritme, zonder uitzonderingen en vakanties.
	 *
	 * @return string[]
	 */
	private static function datums( array $activiteit, string $van, string $tot ): array {
		$eerste = $activiteit['datum'];
		if ( ! $activiteit['wekelijks'] ) {
			return $eerste >= $van && $eerste <= $tot ? array( $eerste ) : array();
		}
		if ( '' !== $activiteit['einddatum'] ) {
			$tot = min( $tot, $activiteit['einddatum'] );
		}
		// Rekenen met kale datums in UTC, zodat zomertijd geen dag verschuift.
		$utc   = new \DateTimeZone( 'UTC' );
		$dag   = new \DateTimeImmutable( $eerste, $utc );
		$dagen = (int) $dag->diff( new \DateTimeImmutable( $van, $utc ) )->format( '%r%a' );
		if ( $dagen > 0 ) {
			$dag = $dag->modify( '+' . (int) ceil( $dagen / 7 ) . ' weeks' );
		}
		$datums = array();
		while ( $dag->format( 'Y-m-d' ) <= $tot ) {
			$datums[] = $dag->format( 'Y-m-d' );
			$dag      = $dag->modify( '+1 week' );
		}
		return $datums;
	}

	/** @param array<int,array{0:string,1:string}> $vakanties */
	private static function in_vakantie( array $activiteit, array $vakanties, string $datum ): bool {
		if ( ! $activiteit['wekelijks'] || ! $activiteit['vakantiestop'] ) {
			return false;
		}
		foreach ( $vakanties as list( $eerste, $laatste ) ) {
			if ( $datum >= $eerste && $datum <= $laatste ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @param array<string,string>|null $uitzondering
	 * @return array<string,mixed>
	 */
	private static function moment( array $activiteit, string $datum, ?array $uitzondering ): array {
		$gepland    = Tijd::lees( $datum . ' ' . $activiteit['begintijd'] );
		$verplaatst = 'verplaatst' === ( $uitzondering['wat'] ?? '' );
		$dag        = $verplaatst && '' !== $uitzondering['nieuwe_datum'] ? $uitzondering['nieuwe_datum'] : $datum;
		$begin      = $verplaatst && '' !== $uitzondering['nieuwe_begintijd'] ? $uitzondering['nieuwe_begintijd'] : $activiteit['begintijd'];
		$start      = Tijd::lees( $dag . ' ' . $begin );
		$heeft_eind = '' !== $activiteit['eindtijd'];

		if ( $verplaatst && '' !== $uitzondering['nieuwe_eindtijd'] ) {
			$einde      = Tijd::lees( $dag . ' ' . $uitzondering['nieuwe_eindtijd'] );
			$heeft_eind = true;
		} else {
			// Zonder nieuwe eindtijd blijft de duur gelijk.
			$minuten = $heeft_eind ? Tijd::minuten( $activiteit['eindtijd'] ) - Tijd::minuten( $activiteit['begintijd'] ) : Activiteiten::STANDAARDDUUR;
			$einde   = $start->modify( '+' . $minuten . ' minutes' );
		}
		return array(
			'activiteit'     => $activiteit,
			'gepland'        => $gepland,
			'start'          => $start,
			'einde'          => $einde,
			'heeft_eindtijd' => $heeft_eind,
			'status'         => $uitzondering['wat'] ?? 'normaal',
		);
	}
}
