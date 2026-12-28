<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Tabblad Agenda: de codes voor de agenda en het abonneren.
 */
final class Agendatab extends Instellingentab {

	public function sleutel(): string {
		return 'agenda';
	}

	public function naam(): string {
		return __( 'Agenda', 'baptistengemeente-de-schutse' );
	}

	public function codes(): array {
		return array(
			'bgds_agenda'    => array( 'bgds/agenda', array() ),
			'bgds_overzicht' => array( 'bgds/overzicht', array( 'aantal' => 10 ) ),
			'bgds_abonneren' => array(
				'bgds/abonneren',
				array(
					'feed'       => 'alles',
					'uitlijning' => 'links',
				),
			),
		);
	}

	public function uitleg(): array {
		return array(
			'[bgds_agenda]'                        => __( 'Agenda per maand, met diensten en activiteiten', 'baptistengemeente-de-schutse' ),
			'[bgds_overzicht]'                     => __( 'De komende 10 diensten en activiteiten samen, zonder bladeren', 'baptistengemeente-de-schutse' ),
			'[bgds_overzicht aantal="5"]'          => __( 'Hetzelfde overzicht met de eerstvolgende 5; kies zelf een aantal van 1 tot en met 50', 'baptistengemeente-de-schutse' ),
			'[bgds_abonneren]'                     => __( 'Kleine knop om te abonneren op de hele agenda', 'baptistengemeente-de-schutse' ),
			'[bgds_abonneren feed="diensten"]'     => __( 'Dezelfde knop voor alleen diensten; met feed="agenda" voor alleen activiteiten. Zet je de codes direct onder elkaar, dan staan de knoppen naast elkaar.', 'baptistengemeente-de-schutse' ),
			'[bgds_abonneren uitlijning="midden"]' => __( 'Knop in het midden; ook links of rechts. Bij knoppen naast elkaar is het genoeg om dit in één code te zetten.', 'baptistengemeente-de-schutse' ),
		);
	}
}
