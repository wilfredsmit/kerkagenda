<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Instellingen die een Redacteur zelf kan wijzigen, onder Agenda > Instellingen.
 */
final class Instellingen {

	public const LIVESTREAM = 'bgds_livestream_url';

	public const LOCATIE    = 'bgds_locatie';

	public const GROEP       = 'bgds_instellingen';
	private const RECHT      = 'edit_others_pages';
	private const STANDAARD  = 'https://www.youtube.com/@deschutsebaptistengemeente870/streams';

	public static function start(): void {
		add_action( 'admin_init', array( self::class, 'registreer' ) );
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_filter( 'option_page_capability_' . self::GROEP, static fn(): string => self::RECHT );
	}

	/** Adres waar bezoekers de diensten online bekijken. */
	public static function livestream(): string {
		return (string) get_option( self::LIVESTREAM, self::STANDAARD );
	}

	/** Adres van het kerkgebouw, met regeleinden; leeg als het niet is ingevuld. */
	public static function locatie(): string {
		return (string) get_option( self::LOCATIE, '' );
	}

	public static function pagina_url(): string {
		return admin_url( Beheermenu::OUDER . '&page=' . self::GROEP );
	}

	/** Naam van dit beheerscherm, zoals WordPress die gebruikt. */
	public static function scherm(): string {
		return Diensten::TYPE . '_page_' . self::GROEP;
	}

	public static function registreer(): void {
		register_setting(
			self::GROEP,
			Kleuren::OPTIE,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Kleuren::class, 'controleer' ),
			)
		);
		register_setting(
			self::GROEP,
			self::LIVESTREAM,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( self::class, 'controleer_link' ),
			)
		);
		register_setting(
			self::GROEP,
			self::LOCATIE,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( self::class, 'controleer_locatie' ),
			)
		);
	}

	/** Adres zonder opmaak en lege regels. */
	public static function controleer_locatie( mixed $invoer ): string {
		return is_string( $invoer ) ? trim( (string) preg_replace( '/\s*\R\s*/u', "\n", sanitize_textarea_field( $invoer ) ) ) : '';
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

	public static function menu(): void {
		add_submenu_page(
			Beheermenu::OUDER,
			__( 'Instellingen voor diensten en agenda', 'baptistengemeente-de-schutse' ),
			__( 'Instellingen', 'baptistengemeente-de-schutse' ),
			self::RECHT,
			self::GROEP,
			array( self::class, 'pagina' )
		);
	}

	public static function pagina(): void {
		if ( ! current_user_can( self::RECHT ) ) {
			return;
		}
		echo '<div class="wrap"><h1>' . esc_html( get_admin_page_title() ) . '</h1>';
		settings_errors();
		echo '<form method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		settings_fields( self::GROEP );
		printf(
			'<table class="form-table" role="presentation"><tr><th scope="row"><label for="bgds-livestream-url">%1$s</label></th><td><input type="text" inputmode="url" class="large-text" id="bgds-livestream-url" name="%2$s" value="%3$s" aria-describedby="bgds-livestream-uitleg" required><p class="description" id="bgds-livestream-uitleg">%4$s</p></td></tr>',
			esc_html__( 'Link naar de online diensten', 'baptistengemeente-de-schutse' ),
			esc_attr( self::LIVESTREAM ),
			esc_attr( self::livestream() ),
			esc_html__( 'Bezoekers gaan hierheen via "Bekijk de dienst online". Elke videoaanbieder is mogelijk. Een wijziging geldt voor alle diensten waarbij het vinkje aanstaat.', 'baptistengemeente-de-schutse' )
		);
		printf(
			'<tr><th scope="row"><label for="bgds-locatie">%1$s</label></th><td><textarea class="large-text" rows="3" id="bgds-locatie" name="%2$s" aria-describedby="bgds-locatie-uitleg">%3$s</textarea><p class="description" id="bgds-locatie-uitleg">%4$s</p></td></tr></table>',
			esc_html__( 'Adres van de kerk', 'baptistengemeente-de-schutse' ),
			esc_attr( self::LOCATIE ),
			esc_textarea( self::locatie() ),
			esc_html__( 'Naam, straat en plaats onder elkaar. Staat op de pagina van elke dienst, met knoppen voor kaart en route. Leeg laten kan ook.', 'baptistengemeente-de-schutse' )
		);
		Kleuren::formulier();
		submit_button();
		echo '</form>';
		Codes::uitleg();
		echo '</div>';
	}
}
