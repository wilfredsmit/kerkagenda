<?php
namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

/**
 * Tabblad Diensten: online kijken, standaardtijden en kleuren.
 */
final class Dienstentab extends Instellingentab {

	public const LIVESTREAM = 'kagenda_livestream_url';
	public const BEGINTIJD  = 'kagenda_dienst_begintijd';
	public const DUUR       = 'kagenda_dienst_duur';

	private const STANDAARDTIJD = '10:00';
	private const STANDAARDDUUR = 75;

	public function sleutel(): string {
		return 'diensten';
	}

	public function naam(): string {
		return __( 'Diensten', 'kerkagenda' );
	}

	/** Adres waar bezoekers de diensten online bekijken; leeg als de kerk niet uitzendt. */
	public static function livestream(): string {
		return (string) get_option( self::LIVESTREAM, '' );
	}

	/** Begintijd die bij een nieuwe dienst al is ingevuld. */
	public static function begintijd(): string {
		$tijd = get_option( self::BEGINTIJD );
		return is_string( $tijd ) && Tijd::is_tijd( $tijd ) ? $tijd : self::STANDAARDTIJD;
	}

	/** Duur in minuten als er geen eindtijd is ingevuld. */
	public static function duur(): int {
		return absint( get_option( self::DUUR ) ) ?: self::STANDAARDDUUR;
	}

	public function opties(): array {
		return array(
			self::LIVESTREAM => array( self::class, 'controleer_link' ),
			self::BEGINTIJD  => array( self::class, 'controleer_begintijd' ),
			self::DUUR       => array( self::class, 'controleer_duur' ),
		);
	}

	/** Geeft een geldig webadres terug, of niets; bij een fout blijft het oude adres staan. */
	public static function controleer_link( mixed $invoer ): string {
		if ( is_string( $invoer ) && '' === trim( $invoer ) ) {
			return '';
		}
		$link = is_string( $invoer ) ? trim( $invoer ) : '';
		if ( '' !== $link && ! preg_match( '#^[a-z][a-z0-9+.-]*:#i', $link ) ) {
			$link = 'https://' . ltrim( $link, '/' );
		}
		$link = esc_url_raw( $link, array( 'https', 'http' ) );
		$host = (string) wp_parse_url( $link, PHP_URL_HOST );
		if ( false === filter_var( $link, FILTER_VALIDATE_URL ) || ! str_contains( $host, '.' ) ) {
			add_settings_error( self::LIVESTREAM, 'kagenda_link', __( 'Vul een geldig webadres in, bijvoorbeeld https://www.voorbeeld.nl/live. Het oude adres is bewaard.', 'kerkagenda' ) );
			return self::livestream();
		}
		return $link;
	}

	/** Bij een fout blijft de oude tijd staan. */
	public static function controleer_begintijd( mixed $invoer ): string {
		if ( is_string( $invoer ) && Tijd::is_tijd( $invoer ) ) {
			return $invoer;
		}
		add_settings_error( self::BEGINTIJD, self::BEGINTIJD, __( 'Vul een geldige begintijd in, bijvoorbeeld 10:00. De oude tijd is bewaard.', 'kerkagenda' ) );
		return self::begintijd();
	}

	public static function controleer_duur( mixed $invoer ): int {
		return self::controleer_minuten( $invoer, self::DUUR, self::duur() );
	}

	public function velden(): void {
		self::rij(
			'kagenda-livestream-url',
			__( 'Link naar de online diensten', 'kerkagenda' ),
			sprintf( '<input type="text" inputmode="url" class="large-text" id="kagenda-livestream-url" name="%1$s" value="%2$s" aria-describedby="kagenda-livestream-url-uitleg">', esc_attr( self::LIVESTREAM ), esc_attr( self::livestream() ) ),
			__( 'Bezoekers gaan hierheen via "Bekijk de dienst online". Elke videoaanbieder is mogelijk. Laat dit leeg als jullie diensten niet online te zien zijn; dan staat er nergens een link. Een wijziging geldt voor alle diensten waarbij het vinkje aanstaat.', 'kerkagenda' )
		);
		self::rij(
			'kagenda-dienst-begintijd',
			__( 'Begintijd bij een nieuwe dienst', 'kerkagenda' ),
			sprintf( '<input type="time" id="kagenda-dienst-begintijd" name="%1$s" value="%2$s" aria-describedby="kagenda-dienst-begintijd-uitleg" required>', esc_attr( self::BEGINTIJD ), esc_attr( self::begintijd() ) ),
			__( 'Staat alvast ingevuld en is per dienst te wijzigen. Bestaande diensten veranderen niet mee.', 'kerkagenda' )
		);
		self::rij_duur( 'kagenda-dienst-duur', self::DUUR, self::duur(), __( 'Zo lang duurt een dienst als er geen eindtijd is ingevuld. Geldt meteen voor alle komende diensten zonder eindtijd.', 'kerkagenda' ) );
	}

	public function kleuren(): array {
		return array( __( 'Kaarten van diensten', 'kerkagenda' ) => Kleuren::kaart( false ) );
	}

	public function kleuruitleg(): string {
		return __( 'Deze kleuren gelden ook voor de pijlknoppen in de agenda, de knop Terug bij een dienst en de abonneerknoppen voor diensten en de hele agenda. Activiteiten hebben eigen kleuren op het tabblad Activiteiten.', 'kerkagenda' );
	}

	public function kleurvoorbeeld(): string {
		return ( new Agendablokken() )->voorbeeld( false );
	}
}
