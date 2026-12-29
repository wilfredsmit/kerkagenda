<?php
namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

/**
 * Tabblad Algemeen: wat meer dan één onderdeel gebruikt.
 */
final class Algemeentab extends Instellingentab {

	public const LOCATIE = 'kagenda_locatie';
	public const NAAM    = 'kagenda_naam';

	public function sleutel(): string {
		return 'algemeen';
	}

	public function naam(): string {
		return __( 'Algemeen', 'kerkagenda' );
	}

	/** Naam van de kerk als gewone tekst; niet ingevuld is de naam van de website. */
	public static function kerk(): string {
		return (string) get_option( self::NAAM, '' ) ?: self::websitenaam();
	}

	private static function websitenaam(): string {
		return wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ?: 'Kerkagenda';
	}

	/** Naam op één regel, zonder opmaak. */
	public static function controleer_naam( mixed $invoer ): string {
		return is_string( $invoer ) ? mb_substr( sanitize_text_field( $invoer ), 0, 100 ) : '';
	}

	/** Adres van het kerkgebouw, met regeleinden; leeg als het niet is ingevuld. */
	public static function locatie(): string {
		return (string) get_option( self::LOCATIE, '' );
	}

	public function opties(): array {
		return array(
			self::NAAM      => array( self::class, 'controleer_naam' ),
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
			'kagenda-naam',
			__( 'Naam van de kerk', 'kerkagenda' ),
			sprintf( '<input type="text" class="regular-text" maxlength="100" id="kagenda-naam" name="%1$s" value="%2$s" placeholder="%3$s" aria-describedby="kagenda-naam-uitleg">', esc_attr( self::NAAM ), esc_attr( (string) get_option( self::NAAM, '' ) ), esc_attr( self::websitenaam() ) ),
			__( 'Zo heet de agenda in de agenda-app van mensen die zich abonneren, bijvoorbeeld "Voorbeeldkerk: diensten". Leeg is de naam van de website.', 'kerkagenda' )
		);
		self::rij(
			'kagenda-locatie',
			__( 'Adres van de kerk', 'kerkagenda' ),
			sprintf( '<textarea class="large-text" rows="3" id="kagenda-locatie" name="%1$s" aria-describedby="kagenda-locatie-uitleg">%2$s</textarea>', esc_attr( self::LOCATIE ), esc_textarea( self::locatie() ) ),
			__( 'Naam, straat en plaats onder elkaar. Staat op de pagina van elke dienst of activiteit zonder eigen locatie, met knoppen voor kaart en route. Leeg laten kan ook.', 'kerkagenda' )
		);
		self::rij(
			'kagenda-lichtbak',
			__( 'Details openen in een venster', 'kerkagenda' ),
			sprintf( '<input type="checkbox" id="kagenda-lichtbak" name="%1$s" value="1" aria-describedby="kagenda-lichtbak-uitleg"%2$s>', esc_attr( Lichtbak::OPTIE ), checked( Lichtbak::aan(), true, false ) ),
			__( 'Een klik op een dienst of activiteit opent een venster over de pagina heen (lightbox), en de bezoeker blijft op dezelfde plek. De gewone detailpagina blijft bestaan voor zoekmachines en gedeelde links.', 'kerkagenda' )
		);
	}

	public function extra(): void {
		Vorm::formulier();
	}

	public function kleuren(): array {
		$knop = '.kagenda-abonneren .wp-element-button,.kagenda-video .wp-element-button';
		return array(
			__( 'Maandtitel (leeg is de kleur van het thema)', 'kerkagenda' ) => array(
				'kop' => array( __( 'Maand en tussenkop in de agenda', 'kerkagenda' ), '', '.kagenda-maand__kop,.kagenda-maand__eerder{color:%s}' ),
			),
			__( 'Knoppen in het abonneervenster en bij video (leeg is de kleur van het thema)', 'kerkagenda' ) => array(
				'knop'      => array( __( 'Achtergrond van de knop', 'kerkagenda' ), '', $knop . '{background:%s}' ),
				'knoptekst' => array( __( 'Tekst op de knop', 'kerkagenda' ), '', $knop . '{color:%s}' ),
			),
		);
	}

	public function kleuruitleg(): string {
		return __( 'De kleuren van de kaarten staan op de tabbladen Diensten en Activiteiten. De knoppen hieronder zijn "Apple Agenda of Outlook" en "Google Agenda" in het venster na een klik op Abonneren, en de videoknop bij een dienst.', 'kerkagenda' );
	}
}
