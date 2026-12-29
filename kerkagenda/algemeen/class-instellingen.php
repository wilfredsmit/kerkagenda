<?php
namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

/**
 * De pagina Kerkagenda > Instellingen, met per onderdeel een tabblad. Een Redacteur mag alles wijzigen.
 *
 * Elk tabblad heeft een eigen groep opties: WordPress wist bij opslaan alles uit dezelfde groep dat niet is meegestuurd.
 */
final class Instellingen {

	public const PAGINA = 'kagenda_instellingen';

	private const RECHT = 'edit_others_pages';

	/** @var array<string,Instellingentab> */
	private static array $tabs = array();

	public static function start( Instellingentab ...$tabs ): void {
		foreach ( $tabs as $tab ) {
			self::$tabs[ $tab->sleutel() ] = $tab;
			add_filter( 'option_page_capability_' . self::groep( $tab ), static fn(): string => self::RECHT );
		}
		add_action( 'admin_init', array( self::class, 'registreer' ) );
		add_action( 'admin_menu', array( self::class, 'menu' ) );
	}

	/** @return array<string,Instellingentab> */
	public static function tabs(): array {
		return self::$tabs;
	}

	private static function groep( Instellingentab $tab ): string {
		return self::PAGINA . '_' . $tab->sleutel();
	}

	public static function pagina_url( string $tab ): string {
		return add_query_arg( 'tab', $tab, admin_url( Beheermenu::OUDER . '&page=' . self::PAGINA ) );
	}

	/** Naam van dit beheerscherm, zoals WordPress die gebruikt. */
	public static function scherm(): string {
		return Diensten::TYPE . '_page_' . self::PAGINA;
	}

	public static function registreer(): void {
		foreach ( self::$tabs as $tab ) {
			$opties = $tab->opties();
			if ( $tab->kleuren() ) {
				$opties[ Kleuren::OPTIE ] = array( Kleuren::class, 'controleer' );
			}
			foreach ( $opties as $optie => $controle ) {
				register_setting( self::groep( $tab ), $optie, array( 'sanitize_callback' => $controle ) );
			}
		}
	}

	public static function menu(): void {
		add_submenu_page(
			Beheermenu::OUDER,
			__( 'Instellingen voor diensten en agenda', 'kerkagenda' ),
			__( 'Instellingen', 'kerkagenda' ),
			self::RECHT,
			self::PAGINA,
			array( self::class, 'pagina' )
		);
	}

	/** Het gekozen tabblad; een onbekende naam geeft het eerste. */
	private static function gekozen(): Instellingentab {
		$tab = $_GET['tab'] ?? ''; // phpcs:ignore WordPress.Security -- alleen lezen, en vergeleken met de vaste lijst.
		return self::$tabs[ is_string( $tab ) ? $tab : '' ] ?? reset( self::$tabs );
	}

	/** Naam, versie en GitHub-adres; ze komen uit de kop van het hoofdbestand. */
	private static function over(): void {
		$kop = get_file_data(
			BESTAND,
			array(
				'naam'  => 'Plugin Name',
				'adres' => 'Plugin URI',
			)
		);
		printf(
			'<p class="description"><img src="%6$s" alt="" width="32" height="32" style="vertical-align:middle;margin-right:8px"><strong>%1$s</strong> %2$s &middot; <a href="%3$s" target="_blank" rel="noopener">%4$s</a>%5$s</p>',
			esc_html( $kop['naam'] ),
			/* translators: %s: versienummer. */
			esc_html( sprintf( __( 'versie %s', 'kerkagenda' ), VERSIE ) ),
			esc_url( $kop['adres'] ),
			esc_html( (string) preg_replace( '#^https?://#', '', $kop['adres'] ) ),
			Bijwerken::regel(), // phpcs:ignore WordPress.Security.EscapeOutput -- ge-escaped in regel().
			esc_url( Bijwerken::beeld( 'logo' ) )
		);
	}

	public static function pagina(): void {
		if ( ! current_user_can( self::RECHT ) ) {
			return;
		}
		$gekozen = self::gekozen();
		echo '<div class="wrap"><h1>' . esc_html( get_admin_page_title() ) . '</h1>';
		self::over();
		settings_errors();
		echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr__( 'Onderdelen', 'kerkagenda' ) . '">';
		foreach ( self::$tabs as $sleutel => $tab ) {
			printf(
				'<a class="nav-tab%1$s" href="%2$s"%3$s>%4$s</a>',
				$tab === $gekozen ? ' nav-tab-active' : '',
				esc_url( self::pagina_url( $sleutel ) ),
				$tab === $gekozen ? ' aria-current="page"' : '',
				esc_html( $tab->naam() )
			);
		}
		echo '</nav>';
		if ( $gekozen->opties() || $gekozen->kleuren() ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
			settings_fields( self::groep( $gekozen ) );
			if ( $gekozen->opties() ) {
				echo '<table class="form-table" role="presentation">';
				$gekozen->velden();
				echo '</table>';
			}
			$gekozen->extra();
			if ( $gekozen->kleuren() ) {
				Kleuren::formulier( $gekozen );
			}
			submit_button();
			echo '</form>';
		} else {
			$gekozen->extra();
		}
		echo '</div>';
	}
}
