<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Tabblad Agenda: kleuren van de kaarten, en de codes voor de agenda en het abonneren.
 */
final class Agendatab extends Instellingentab {

	public function sleutel(): string {
		return 'agenda';
	}

	public function naam(): string {
		return __( 'Agenda', 'baptistengemeente-de-schutse' );
	}

	/** De standaardkleuren zijn gelijk aan die bovenaan algemeen/stijl.css. */
	public function kleuren(): array {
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
			__( 'Koppen (leeg is de kleur van het thema)', 'baptistengemeente-de-schutse' ) => array(
				'kop' => array( __( 'Maand en tussenkop in de agenda', 'baptistengemeente-de-schutse' ), '', '.bgds-maand__kop,.bgds-maand__eerder{color:%s}' ),
			),
		);
	}

	public function kleurvoorbeeld(): string {
		return ( new Agendablokken() )->voorbeeld();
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
