<?php
namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

/**
 * Tabblad Activiteiten: standaardduur en kleuren.
 */
final class Activiteitentab extends Instellingentab {

	public const DUUR = 'kagenda_activiteit_duur';

	private const STANDAARDDUUR = 90;

	public function sleutel(): string {
		return 'activiteiten';
	}

	public function naam(): string {
		return __( 'Activiteiten', 'kerkagenda' );
	}

	/** Duur in minuten als er geen eindtijd is ingevuld. */
	public static function duur(): int {
		return absint( get_option( self::DUUR ) ) ?: self::STANDAARDDUUR;
	}

	public function opties(): array {
		return array( self::DUUR => array( self::class, 'controleer_duur' ) );
	}

	public static function controleer_duur( mixed $invoer ): int {
		return self::controleer_minuten( $invoer, self::DUUR, self::duur() );
	}

	public function velden(): void {
		self::rij_duur( 'kagenda-activiteit-duur', self::DUUR, self::duur(), __( 'Zo lang duurt een activiteit als er geen eindtijd is ingevuld. Geldt meteen voor alle activiteiten zonder eindtijd.', 'kerkagenda' ) );
	}

	public function kleuren(): array {
		return array(
			__( 'Kaarten van activiteiten', 'kerkagenda' ) => Kleuren::kaart( true ),
			__( 'Activiteiten die vervallen', 'kerkagenda' ) => array(
				'vervallen-accent' => array( __( 'Datum, icoontjes en "Details"', 'kerkagenda' ), '#5f6368' ),
				'vervallen-vlak'   => array( __( 'Vakje achter de datum', 'kerkagenda' ), '#ececec' ),
			),
		);
	}

	public function kleuruitleg(): string {
		return __( 'Deze kleuren gelden ook voor de knop Terug bij een activiteit en de abonneerknop voor alleen activiteiten. Diensten hebben eigen kleuren op het tabblad Diensten.', 'kerkagenda' );
	}

	public function kleurvoorbeeld(): string {
		return ( new Agendablokken() )->voorbeeld( true );
	}
}
