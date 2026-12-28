<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Tabblad Activiteiten: standaardduur, kleuren en de codes voor activiteiten.
 */
final class Activiteitentab extends Instellingentab {

	public const DUUR = 'bgds_activiteit_duur';

	private const STANDAARDDUUR = 90;

	public function sleutel(): string {
		return 'activiteiten';
	}

	public function naam(): string {
		return __( 'Activiteiten', 'baptistengemeente-de-schutse' );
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
		self::rij_duur( 'bgds-activiteit-duur', self::DUUR, self::duur(), __( 'Zo lang duurt een activiteit als er geen eindtijd is ingevuld. Geldt meteen voor alle activiteiten zonder eindtijd.', 'baptistengemeente-de-schutse' ) );
	}

	public function kleuren(): array {
		return array(
			__( 'Kaarten van activiteiten', 'baptistengemeente-de-schutse' ) => Kleuren::kaart( true ),
			__( 'Activiteiten die vervallen', 'baptistengemeente-de-schutse' ) => array(
				'vervallen-accent' => array( __( 'Datum, icoontjes en "Details"', 'baptistengemeente-de-schutse' ), '#5f6368' ),
				'vervallen-vlak'   => array( __( 'Vakje achter de datum', 'baptistengemeente-de-schutse' ), '#ececec' ),
			),
		);
	}

	public function kleuruitleg(): string {
		return __( 'Deze kleuren gelden ook voor de knop Terug bij een activiteit en de abonneerknop voor alleen activiteiten. Diensten hebben eigen kleuren op het tabblad Diensten.', 'baptistengemeente-de-schutse' );
	}

	public function kleurvoorbeeld(): string {
		return ( new Agendablokken() )->voorbeeld( true );
	}

	public function codes(): array {
		return array( 'bgds_activiteiten' => array( 'bgds/activiteitenlijst', array( 'aantal' => 10 ) ) );
	}

	public function uitleg(): array {
		return array(
			'[bgds_activiteiten]'            => __( 'De komende 10 activiteiten op volgorde van datum. Een wekelijkse activiteit staat er elke week in.', 'baptistengemeente-de-schutse' ),
			'[bgds_activiteiten aantal="5"]' => __( 'De komende 5 activiteiten', 'baptistengemeente-de-schutse' ),
			'[bgds_details id="123"]'        => __( 'Alle gegevens van één activiteit. De juiste code staat bij het bewerken van de activiteit in het vak Publiceren.', 'baptistengemeente-de-schutse' ),
		);
	}
}
