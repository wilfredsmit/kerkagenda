<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Tabblad Codes: uitleg over alle codes bij elkaar. Er is niets in te stellen; de codes zelf staan in Codes.
 */
final class Codestab extends Instellingentab {

	public function sleutel(): string {
		return 'codes';
	}

	public function naam(): string {
		return __( 'Codes', 'baptistengemeente-de-schutse' );
	}

	/** @return array<string,array<string,string>> Per onderdeel: voorbeeld van een code => uitleg voor redacteuren. */
	private static function uitleg(): array {
		return array(
			__( 'Agenda en abonneren', 'baptistengemeente-de-schutse' ) => array(
				'[bgds_agenda]'                        => __( 'Agenda per maand, met diensten en activiteiten', 'baptistengemeente-de-schutse' ),
				'[bgds_overzicht]'                     => __( 'De komende 10 diensten en activiteiten samen, zonder bladeren', 'baptistengemeente-de-schutse' ),
				'[bgds_overzicht aantal="5"]'          => __( 'Hetzelfde overzicht met de eerstvolgende 5; kies zelf een aantal van 1 tot en met 50', 'baptistengemeente-de-schutse' ),
				'[bgds_abonneren]'                     => __( 'Kleine knop om te abonneren op de hele agenda', 'baptistengemeente-de-schutse' ),
				'[bgds_abonneren feed="diensten"]'     => __( 'Dezelfde knop voor alleen diensten; met feed="agenda" voor alleen activiteiten. Zet je de codes direct onder elkaar, dan staan de knoppen naast elkaar.', 'baptistengemeente-de-schutse' ),
				'[bgds_abonneren uitlijning="midden"]' => __( 'Knop in het midden; ook links of rechts. Bij knoppen naast elkaar is het genoeg om dit in één code te zetten.', 'baptistengemeente-de-schutse' ),
			),
			__( 'Diensten', 'baptistengemeente-de-schutse' ) => array(
				'[bgds_eerstvolgende_dienst]'                    => __( 'Eerstvolgende dienst', 'baptistengemeente-de-schutse' ),
				'[bgds_eerstvolgende_dienst weergave="kaart"]'   => __( 'Eerstvolgende dienst als kaart, zoals in de agenda. Compact, bijvoorbeeld voor de startpagina.', 'baptistengemeente-de-schutse' ),
				'[bgds_diensten]'                                => __( 'De komende 10 diensten', 'baptistengemeente-de-schutse' ),
				'[bgds_diensten weergave="kaart"]'               => __( 'De komende 10 diensten als kaarten, zoals in de agenda. Kan ook samen met een periode, aantal of spreker.', 'baptistengemeente-de-schutse' ),
				'[bgds_diensten periode="afgelopen" aantal="5"]' => __( 'De laatste 5 diensten', 'baptistengemeente-de-schutse' ),
				'[bgds_diensten spreker="ds. Jansen"]'           => __( 'Alleen diensten van deze spreker. Schrijf de naam precies als bij Kerkagenda > Sprekers.', 'baptistengemeente-de-schutse' ),
			),
			__( 'Activiteiten', 'baptistengemeente-de-schutse' ) => array(
				'[bgds_activiteiten]'            => __( 'De komende 10 activiteiten op volgorde van datum. Een wekelijkse activiteit staat er elke week in.', 'baptistengemeente-de-schutse' ),
				'[bgds_activiteiten aantal="5"]' => __( 'De komende 5 activiteiten', 'baptistengemeente-de-schutse' ),
			),
			__( 'Alles van één dienst of activiteit', 'baptistengemeente-de-schutse' ) => array(
				'[bgds_details]'                 => __( 'Alle gegevens van de eerstvolgende dienst, met afbeelding, spreker en locatie. Gaat na afloop vanzelf over op de volgende dienst.', 'baptistengemeente-de-schutse' ),
				'[bgds_details id="123"]'        => __( 'Hetzelfde voor één vaste dienst of activiteit. De juiste code staat bij het bewerken in het vak Publiceren.', 'baptistengemeente-de-schutse' ),
				'[bgds_details breedte="breed"]' => __( 'Breder dan de tekst eromheen, als het thema dat ondersteunt. Kan ook samen met een nummer.', 'baptistengemeente-de-schutse' ),
			),
			__( 'Vakanties', 'baptistengemeente-de-schutse' ) => array(
				'[bgds_vakanties]'            => __( 'De lopende en komende vakanties, met de eerste en laatste dag', 'baptistengemeente-de-schutse' ),
				'[bgds_vakanties aantal="1"]' => __( 'Alleen de lopende of eerstvolgende vakantie', 'baptistengemeente-de-schutse' ),
			),
		);
	}

	public function extra(): void {
		echo '<h2>' . esc_html__( 'Op een pagina zetten', 'baptistengemeente-de-schutse' ) . '</h2><p>' . esc_html__( 'Gebruik in de editor bij voorkeur de blokken met dezelfde naam. Of plak een van deze codes op een pagina, in een bericht of in een widget.', 'baptistengemeente-de-schutse' ) . '</p>';
		foreach ( self::uitleg() as $onderdeel => $codes ) {
			echo '<h3>' . esc_html( $onderdeel ) . '</h3><table class="widefat striped" style="max-width:60rem"><tbody>';
			foreach ( $codes as $code => $tekst ) {
				echo '<tr><td style="width:40%"><code>' . esc_html( $code ) . '</code></td><td>' . esc_html( $tekst ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
	}
}
