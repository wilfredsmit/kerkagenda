<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Tabblad Vakanties: alleen de code, er is nog niets in te stellen.
 */
final class Vakantietab extends Instellingentab {

	public function sleutel(): string {
		return 'vakanties';
	}

	public function naam(): string {
		return __( 'Vakanties', 'baptistengemeente-de-schutse' );
	}

	public function codes(): array {
		return array( 'bgds_vakanties' => array( 'bgds/vakanties', array( 'aantal' => 10 ) ) );
	}

	public function uitleg(): array {
		return array(
			'[bgds_vakanties]'            => __( 'De lopende en komende vakanties, met de eerste en laatste dag', 'baptistengemeente-de-schutse' ),
			'[bgds_vakanties aantal="1"]' => __( 'Alleen de lopende of eerstvolgende vakantie', 'baptistengemeente-de-schutse' ),
		);
	}
}
