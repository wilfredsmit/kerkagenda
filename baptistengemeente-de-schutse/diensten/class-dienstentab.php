<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Tabblad Diensten: online kijken, standaardtijden, kleuren en de codes voor diensten.
 */
final class Dienstentab extends Instellingentab {

	public const LIVESTREAM = 'bgds_livestream_url';
	public const BEGINTIJD  = 'bgds_dienst_begintijd';
	public const DUUR       = 'bgds_dienst_duur';

	private const STANDAARDLINK = 'https://www.youtube.com/@deschutsebaptistengemeente870/streams';
	private const STANDAARDTIJD = '10:00';
	private const STANDAARDDUUR = 75;

	public function sleutel(): string {
		return 'diensten';
	}

	public function naam(): string {
		return __( 'Diensten', 'baptistengemeente-de-schutse' );
	}

	/** Adres waar bezoekers de diensten online bekijken. */
	public static function livestream(): string {
		return (string) get_option( self::LIVESTREAM, self::STANDAARDLINK );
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

	/** Geeft een geldig webadres terug; bij een fout blijft het oude adres staan. */
	public static function controleer_link( mixed $invoer ): string {
		$link = is_string( $invoer ) ? trim( $invoer ) : '';
		if ( '' !== $link && ! preg_match( '#^[a-z][a-z0-9+.-]*:#i', $link ) ) {
			$link = 'https://' . ltrim( $link, '/' );
		}
		$link = esc_url_raw( $link, array( 'https', 'http' ) );
		$host = (string) wp_parse_url( $link, PHP_URL_HOST );
		if ( false === filter_var( $link, FILTER_VALIDATE_URL ) || ! str_contains( $host, '.' ) ) {
			add_settings_error( self::LIVESTREAM, 'bgds_link', __( 'Vul een geldig webadres in, bijvoorbeeld https://www.voorbeeld.nl/live. Het oude adres is bewaard.', 'baptistengemeente-de-schutse' ) );
			return self::livestream();
		}
		return $link;
	}

	/** Bij een fout blijft de oude tijd staan. */
	public static function controleer_begintijd( mixed $invoer ): string {
		if ( is_string( $invoer ) && Tijd::is_tijd( $invoer ) ) {
			return $invoer;
		}
		add_settings_error( self::BEGINTIJD, self::BEGINTIJD, __( 'Vul een geldige begintijd in, bijvoorbeeld 10:00. De oude tijd is bewaard.', 'baptistengemeente-de-schutse' ) );
		return self::begintijd();
	}

	public static function controleer_duur( mixed $invoer ): int {
		return self::controleer_minuten( $invoer, self::DUUR, self::duur() );
	}

	public function velden(): void {
		self::rij(
			'bgds-livestream-url',
			__( 'Link naar de online diensten', 'baptistengemeente-de-schutse' ),
			sprintf( '<input type="text" inputmode="url" class="large-text" id="bgds-livestream-url" name="%1$s" value="%2$s" aria-describedby="bgds-livestream-url-uitleg" required>', esc_attr( self::LIVESTREAM ), esc_attr( self::livestream() ) ),
			__( 'Bezoekers gaan hierheen via "Bekijk de dienst online". Elke videoaanbieder is mogelijk. Een wijziging geldt voor alle diensten waarbij het vinkje aanstaat.', 'baptistengemeente-de-schutse' )
		);
		self::rij(
			'bgds-dienst-begintijd',
			__( 'Begintijd bij een nieuwe dienst', 'baptistengemeente-de-schutse' ),
			sprintf( '<input type="time" id="bgds-dienst-begintijd" name="%1$s" value="%2$s" aria-describedby="bgds-dienst-begintijd-uitleg" required>', esc_attr( self::BEGINTIJD ), esc_attr( self::begintijd() ) ),
			__( 'Staat alvast ingevuld en is per dienst te wijzigen. Bestaande diensten veranderen niet mee.', 'baptistengemeente-de-schutse' )
		);
		self::rij_duur( 'bgds-dienst-duur', self::DUUR, self::duur(), __( 'Zo lang duurt een dienst als er geen eindtijd is ingevuld. Geldt meteen voor alle komende diensten zonder eindtijd.', 'baptistengemeente-de-schutse' ) );
	}

	public function kleuren(): array {
		return array( __( 'Kaarten van diensten', 'baptistengemeente-de-schutse' ) => Kleuren::kaart( false ) );
	}

	public function kleuruitleg(): string {
		return __( 'Deze kleuren gelden ook voor de pijlknoppen in de agenda, de knop Terug bij een dienst en de abonneerknoppen voor diensten en de hele agenda. Activiteiten hebben eigen kleuren op het tabblad Activiteiten.', 'baptistengemeente-de-schutse' );
	}

	public function kleurvoorbeeld(): string {
		return ( new Agendablokken() )->voorbeeld( false );
	}

	public function codes(): array {
		return array(
			'bgds_diensten'             => array(
				'bgds/dienstenlijst',
				array(
					'periode'  => 'komend',
					'aantal'   => 10,
					'spreker'  => '',
					'weergave' => 'lijst',
				),
			),
			'bgds_eerstvolgende_dienst' => array( 'bgds/eerstvolgende-dienst', array( 'weergave' => 'tekst' ) ),
		);
	}

	public function uitleg(): array {
		return array(
			'[bgds_eerstvolgende_dienst]'                    => __( 'Eerstvolgende dienst', 'baptistengemeente-de-schutse' ),
			'[bgds_eerstvolgende_dienst weergave="kaart"]'   => __( 'Eerstvolgende dienst als kaart, zoals in de agenda. Compact, bijvoorbeeld voor de startpagina.', 'baptistengemeente-de-schutse' ),
			'[bgds_diensten]'                                => __( 'De komende 10 diensten', 'baptistengemeente-de-schutse' ),
			'[bgds_diensten weergave="kaart"]'               => __( 'De komende 10 diensten als kaarten, zoals in de agenda. Kan ook samen met een periode, aantal of spreker.', 'baptistengemeente-de-schutse' ),
			'[bgds_diensten periode="afgelopen" aantal="5"]' => __( 'De laatste 5 diensten', 'baptistengemeente-de-schutse' ),
			'[bgds_diensten spreker="ds. Jansen"]'           => __( 'Alleen diensten van deze spreker. Schrijf de naam precies als bij Kerkagenda > Sprekers.', 'baptistengemeente-de-schutse' ),
			'[bgds_details]'                                 => __( 'Alle gegevens van de eerstvolgende dienst, met afbeelding, spreker en locatie. Gaat na afloop vanzelf over op de volgende dienst.', 'baptistengemeente-de-schutse' ),
			'[bgds_details id="123"]'                        => __( 'Hetzelfde voor één vaste dienst. De juiste code staat bij het bewerken van de dienst in het vak Publiceren.', 'baptistengemeente-de-schutse' ),
			'[bgds_details breedte="breed"]'                 => __( 'Breder dan de tekst eromheen, als het thema dat ondersteunt. Kan ook samen met een nummer.', 'baptistengemeente-de-schutse' ),
		);
	}
}
