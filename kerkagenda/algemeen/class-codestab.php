<?php
namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

/**
 * Tabblad Codes: uitleg over alle codes bij elkaar. Er is niets in te stellen; de codes zelf staan in Codes.
 */
final class Codestab extends Instellingentab {

	public function sleutel(): string {
		return 'codes';
	}

	public function naam(): string {
		return __( 'Codes', 'kerkagenda' );
	}

	/** @return array<string,array<string,string>> Per onderdeel: voorbeeld van een code => uitleg voor redacteuren. */
	private static function uitleg(): array {
		return array(
			__( 'Agenda en abonneren', 'kerkagenda' ) => array(
				'[kerkagenda_agenda]'                        => __( 'Agenda per maand, met diensten en activiteiten', 'kerkagenda' ),
				'[kerkagenda_overzicht]'                     => __( 'De komende 10 diensten en activiteiten samen, zonder bladeren', 'kerkagenda' ),
				'[kerkagenda_overzicht aantal="5"]'          => __( 'Hetzelfde overzicht met de eerstvolgende 5; kies zelf een aantal van 1 tot en met 50', 'kerkagenda' ),
				'[kerkagenda_abonneren]'                     => __( 'Kleine knop om te abonneren op de hele agenda', 'kerkagenda' ),
				'[kerkagenda_abonneren feed="diensten"]'     => __( 'Dezelfde knop voor alleen diensten; met feed="agenda" voor alleen activiteiten. Zet je de codes direct onder elkaar, dan staan de knoppen naast elkaar.', 'kerkagenda' ),
				'[kerkagenda_abonneren uitlijning="midden"]' => __( 'Knop in het midden; ook links of rechts. Bij knoppen naast elkaar is het genoeg om dit in één code te zetten.', 'kerkagenda' ),
			),
			__( 'Diensten', 'kerkagenda' ) => array(
				'[kerkagenda_eerstvolgende_dienst]'                    => __( 'Eerstvolgende dienst', 'kerkagenda' ),
				'[kerkagenda_eerstvolgende_dienst weergave="kaart"]'   => __( 'Eerstvolgende dienst als kaart, zoals in de agenda. Compact, bijvoorbeeld voor de startpagina.', 'kerkagenda' ),
				'[kerkagenda_diensten]'                                => __( 'De komende 10 diensten', 'kerkagenda' ),
				'[kerkagenda_diensten weergave="kaart"]'               => __( 'De komende 10 diensten als kaarten, zoals in de agenda. Kan ook samen met een periode, aantal of spreker.', 'kerkagenda' ),
				'[kerkagenda_diensten periode="afgelopen" aantal="5"]' => __( 'De laatste 5 diensten', 'kerkagenda' ),
				'[kerkagenda_diensten spreker="ds. Jansen"]'           => __( 'Alleen diensten van deze spreker. Schrijf de naam precies als bij Kerkagenda > Sprekers.', 'kerkagenda' ),
			),
			__( 'Activiteiten', 'kerkagenda' ) => array(
				'[kerkagenda_activiteiten]'            => __( 'De komende 10 activiteiten op volgorde van datum. Een wekelijkse activiteit staat er elke week in.', 'kerkagenda' ),
				'[kerkagenda_activiteiten aantal="5"]' => __( 'De komende 5 activiteiten', 'kerkagenda' ),
			),
			__( 'Alles van één dienst of activiteit', 'kerkagenda' ) => array(
				'[kerkagenda_details]'                 => __( 'Alle gegevens van de eerstvolgende dienst, met afbeelding, spreker en locatie. Gaat na afloop vanzelf over op de volgende dienst.', 'kerkagenda' ),
				'[kerkagenda_details id="123"]'        => __( 'Hetzelfde voor één vaste dienst of activiteit. De juiste code staat bij het bewerken in het vak Publiceren.', 'kerkagenda' ),
				'[kerkagenda_details breedte="breed"]' => __( 'Breder dan de tekst eromheen, als het thema dat ondersteunt. Kan ook samen met een nummer.', 'kerkagenda' ),
			),
		);
	}

	public function extra(): void {
		echo '<h2>' . esc_html__( 'Op een pagina zetten', 'kerkagenda' ) . '</h2><p>' . esc_html__( 'Gebruik in de editor bij voorkeur de blokken met dezelfde naam. Of plak een van deze codes op een pagina, in een bericht of in een widget.', 'kerkagenda' ) . '</p>';
		foreach ( self::uitleg() as $onderdeel => $codes ) {
			echo '<h3>' . esc_html( $onderdeel ) . '</h3><table class="widefat striped" style="max-width:60rem"><tbody>';
			foreach ( $codes as $code => $tekst ) {
				echo '<tr><td style="width:40%"><code>' . esc_html( $code ) . '</code></td><td>' . esc_html( $tekst ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
	}
}
