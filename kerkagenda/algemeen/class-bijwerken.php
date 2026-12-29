<?php
namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

/**
 * Nieuwe versies van GitHub aanbieden in het gewone updatescherm van WordPress.
 *
 * WordPress vraagt hiernaar door de Update URI in kerkagenda.php en doet zelf het downloaden, vervangen en terugzetten bij een fout.
 * Een release telt mee als de tag "v1.2.3" is en kerkagenda.zip erbij staat.
 */
final class Bijwerken {

	private const SLUG   = 'kerkagenda';
	private const PAGINA = 'https://github.com/wilfredsmit/kerkagenda';
	private const API    = 'https://api.github.com/repos/wilfredsmit/kerkagenda';

	public static function start(): void {
		add_filter( 'update_plugins_github.com', array( self::class, 'aanbod' ), 10, 3 );
		add_filter( 'plugins_api', array( self::class, 'details' ), 10, 3 );
	}

	/**
	 * Antwoord op de updatecontrole van WordPress, die zelf de versies vergelijkt.
	 *
	 * @param array<string,mixed>|false $update
	 * @param array<string,string>      $kop
	 * @return array<string,mixed>|false
	 */
	public static function aanbod( mixed $update, array $kop, string $bestand ): mixed {
		if ( plugin_basename( BESTAND ) !== $bestand ) {
			return $update;
		}
		$release = self::release();
		return $release ? array(
			'slug'    => self::SLUG,
			'version' => $release['versie'],
			'url'     => self::PAGINA,
			'package' => $release['zip'],
			'icons'   => array( 'svg' => self::beeld( 'logo' ) ),
		) : $update;
	}

	/**
	 * Het venster "Details bekijken", bij Plugins en bij een update.
	 *
	 * Bij een update gaat het over de nieuwe versie; anders, of zonder verbinding met GitHub, over de geïnstalleerde.
	 */
	public static function details( mixed $antwoord, string $actie, mixed $vraag ): mixed {
		if ( 'plugin_information' !== $actie || self::SLUG !== ( $vraag->slug ?? '' ) ) {
			return $antwoord;
		}
		$release  = self::release();
		$verschil = $release ? version_compare( $release['versie'], VERSIE ) : -1;
		$nieuw    = $verschil > 0;
		$leesmij  = $nieuw ? self::leesmij( $release['versie'] ) : Leesmij::eigen();
		$tabs     = Leesmij::tabbladen( $leesmij ?? Leesmij::eigen() );
		if ( null === $leesmij ) {
			// De eisen van de nieuwe versie zijn dan niet bekend; wat er verandert wel.
			$tabs['changelog'] = '<h3>' . esc_html( $release['versie'] ) . '</h3>' . wpautop( esc_html( str_replace( array( '**', '`' ), '', $release['tekst'] ) ) ) . ( $tabs['changelog'] ?? '' );
		}
		return (object) ( array(
			'name'     => 'Kerkagenda',
			'slug'     => self::SLUG,
			'version'  => $nieuw ? $release['versie'] : VERSIE,
			'author'   => '<a href="' . esc_url( self::PAGINA ) . '">Kerkagenda</a>',
			'homepage' => self::PAGINA,
			'external' => true,
			'banners'  => array( 'low' => self::beeld( 'banner' ) ),
			'sections' => $tabs,
		) + ( null === $leesmij ? array() : Leesmij::vereisten( $leesmij ) )
			+ ( $verschil >= 0 && $release['datum'] ? array( 'last_updated' => $release['datum'] ) : array() )
			+ ( $verschil >= 0 ? array( 'download_link' => $release['zip'] ) : array() ) );
	}

	/** Adres van een afbeelding in de plug-in zelf, dus niets van een andere website. */
	public static function beeld( string $naam ): string {
		return plugins_url( "algemeen/beeld/$naam.svg", BESTAND );
	}

	/**
	 * De nieuwste release, of null als die er niet is of niet klopt.
	 *
	 * @return array{versie:string,zip:string,tekst:string,datum:string}|null
	 */
	private static function release(): ?array {
		$gegevens = json_decode( self::haal( '/releases/latest', 'application/vnd.github+json' ) ?? '', true );
		$tag      = is_array( $gegevens ) ? ( $gegevens['tag_name'] ?? '' ) : '';
		if ( ! is_string( $tag ) || 1 !== preg_match( '/^v(\d+\.\d+\.\d+)$/D', $tag, $deel ) ) {
			return null;
		}
		// Het adres bouwen we zelf, zodat er nooit iets van een andere plek wordt geïnstalleerd.
		$zip      = self::PAGINA . "/releases/download/$tag/kerkagenda.zip";
		$datum    = $gegevens['published_at'] ?? '';
		$bijlagen = is_array( $gegevens['assets'] ?? null ) ? array_column( $gegevens['assets'], 'browser_download_url' ) : array();
		return in_array( $zip, $bijlagen, true ) ? array(
			'versie' => $deel[1],
			'zip'    => $zip,
			'tekst'  => is_string( $gegevens['body'] ?? null ) ? $gegevens['body'] : '',
			'datum'  => is_string( $datum ) && preg_match( '/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/D', $datum ) ? $datum : '',
		) : null;
	}

	/** De readme.txt van een andere versie dan de geïnstalleerde, of null als die niet op te halen is. */
	private static function leesmij( string $versie ): ?string {
		$tekst = self::haal( "/contents/kerkagenda/readme.txt?ref=v$versie", 'application/vnd.github.raw+json' );
		return $tekst && wp_is_valid_utf8( $tekst ) && str_starts_with( $tekst, '=== Kerkagenda ===' ) ? $tekst : null;
	}

	/** Antwoord van GitHub, of null als dat niet lukt. */
	private static function haal( string $pad, string $soort ): ?string {
		$antwoord = wp_remote_get(
			self::API . $pad,
			array(
				'timeout'             => 10,
				'limit_response_size' => 500 * KB_IN_BYTES,
				'headers'             => array( 'Accept' => $soort ),
				// Anders stuurt WordPress het adres van de website mee.
				'user-agent'          => 'Kerkagenda/' . VERSIE,
			)
		);
		return is_wp_error( $antwoord ) || 200 !== wp_remote_retrieve_response_code( $antwoord ) ? null : wp_remote_retrieve_body( $antwoord );
	}

	/** Regel voor de instellingenpagina: een knop om bij te werken, of om te controleren. Alleen voor wie plug-ins mag bijwerken. */
	public static function regel(): string {
		if ( ! current_user_can( 'update_plugins' ) ) {
			return '';
		}
		$bestand = plugin_basename( BESTAND );
		$nieuw   = get_site_transient( 'update_plugins' )->response[ $bestand ]->new_version ?? '';
		if ( ! is_string( $nieuw ) || ! version_compare( $nieuw, VERSIE, '>' ) ) {
			return ' &middot; <a href="' . esc_url( self_admin_url( 'update-core.php?force-check=1' ) ) . '">' . esc_html__( 'Zoeken naar updates', 'kerkagenda' ) . '</a>';
		}
		$adres = wp_nonce_url( self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( $bestand ) ), 'upgrade-plugin_' . $bestand );
		/* translators: %s: versienummer. */
		return ' <a class="button button-primary" href="' . esc_url( $adres ) . '">' . esc_html( sprintf( __( 'Bijwerken naar versie %s', 'kerkagenda' ), $nieuw ) ) . '</a>';
	}
}
