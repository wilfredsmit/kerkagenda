<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Tabblad Algemeen: wat meer dan één onderdeel gebruikt.
 */
final class Algemeentab extends Instellingentab {

	public const LOCATIE = 'bgds_locatie';

	public function sleutel(): string {
		return 'algemeen';
	}

	public function naam(): string {
		return __( 'Algemeen', 'baptistengemeente-de-schutse' );
	}

	/** Adres van het kerkgebouw, met regeleinden; leeg als het niet is ingevuld. */
	public static function locatie(): string {
		return (string) get_option( self::LOCATIE, '' );
	}

	public function opties(): array {
		return array(
			self::LOCATIE   => array( self::class, 'controleer_locatie' ),
			Lichtbak::OPTIE => array( Lichtbak::class, 'controleer' ),
		) + Vorm::opties();
	}

	/** Adres zonder opmaak en lege regels. */
	public static function controleer_locatie( mixed $invoer ): string {
		return is_string( $invoer ) ? trim( (string) preg_replace( '/\s*\R\s*/u', "\n", sanitize_textarea_field( $invoer ) ) ) : '';
	}

	public function velden(): void {
		self::rij(
			'bgds-locatie',
			__( 'Adres van de kerk', 'baptistengemeente-de-schutse' ),
			sprintf( '<textarea class="large-text" rows="3" id="bgds-locatie" name="%1$s" aria-describedby="bgds-locatie-uitleg">%2$s</textarea>', esc_attr( self::LOCATIE ), esc_textarea( self::locatie() ) ),
			__( 'Naam, straat en plaats onder elkaar. Staat op de pagina van elke dienst of activiteit zonder eigen locatie, met knoppen voor kaart en route. Leeg laten kan ook.', 'baptistengemeente-de-schutse' )
		);
		self::rij(
			'bgds-lichtbak',
			__( 'Details openen in een venster', 'baptistengemeente-de-schutse' ),
			sprintf( '<input type="checkbox" id="bgds-lichtbak" name="%1$s" value="1" aria-describedby="bgds-lichtbak-uitleg"%2$s>', esc_attr( Lichtbak::OPTIE ), checked( Lichtbak::aan(), true, false ) ),
			__( 'Een klik op een dienst of activiteit opent een venster over de pagina heen (lightbox), en de bezoeker blijft op dezelfde plek. De gewone detailpagina blijft bestaan voor zoekmachines en gedeelde links.', 'baptistengemeente-de-schutse' )
		);
	}

	public function extra(): void {
		Vorm::formulier();
	}

	public function kleuren(): array {
		$knop = '.bgds-abonneren .wp-element-button,.bgds-video .wp-element-button';
		return array(
			__( 'Maandtitel (leeg is de kleur van het thema)', 'baptistengemeente-de-schutse' ) => array(
				'kop' => array( __( 'Maand en tussenkop in de agenda', 'baptistengemeente-de-schutse' ), '', '.bgds-maand__kop,.bgds-maand__eerder{color:%s}' ),
			),
			__( 'Knoppen in het abonneervenster en bij video (leeg is de kleur van het thema)', 'baptistengemeente-de-schutse' ) => array(
				'knop'      => array( __( 'Achtergrond van de knop', 'baptistengemeente-de-schutse' ), '', $knop . '{background:%s}' ),
				'knoptekst' => array( __( 'Tekst op de knop', 'baptistengemeente-de-schutse' ), '', $knop . '{color:%s}' ),
			),
		);
	}

	public function kleuruitleg(): string {
		return __( 'De kleuren van de kaarten staan op de tabbladen Diensten en Activiteiten. De knoppen hieronder zijn "Apple Agenda of Outlook" en "Google Agenda" in het venster na een klik op Abonneren, en de videoknop bij een dienst.', 'baptistengemeente-de-schutse' );
	}
}
