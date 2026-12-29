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
	private const API    = 'https://api.github.com/repos/wilfredsmit/kerkagenda/releases/latest';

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

	/** Het venster "Details bekijken" bij een update. */
	public static function details( mixed $antwoord, string $actie, mixed $vraag ): mixed {
		if ( 'plugin_information' !== $actie || self::SLUG !== ( $vraag->slug ?? '' ) ) {
			return $antwoord;
		}
		$release = self::release();
		if ( ! $release ) {
			return new \WP_Error( 'kagenda_github', __( 'GitHub is nu niet bereikbaar. Probeer het later opnieuw.', 'kerkagenda' ) );
		}
		return (object) array(
			'name'          => 'Kerkagenda',
			'slug'          => self::SLUG,
			'version'       => $release['versie'],
			'homepage'      => self::PAGINA,
			'download_link' => $release['zip'],
			'external'      => true,
			'banners'       => array( 'low' => self::beeld( 'banner' ) ),
			'sections'      => array( 'changelog' => wpautop( esc_html( str_replace( array( '**', '`' ), '', $release['tekst'] ) ) ) ),
		);
	}

	/** Adres van een afbeelding in de plug-in zelf, dus niets van een andere website. */
	public static function beeld( string $naam ): string {
		return plugins_url( "algemeen/beeld/$naam.svg", BESTAND );
	}

	/**
	 * De nieuwste release, of null als die er niet is of niet klopt.
	 *
	 * @return array{versie:string,zip:string,tekst:string}|null
	 */
	private static function release(): ?array {
		$antwoord = wp_remote_get(
			self::API,
			array(
				'timeout'    => 10,
				'headers'    => array( 'Accept' => 'application/vnd.github+json' ),
				// Anders stuurt WordPress het adres van de website mee.
				'user-agent' => 'Kerkagenda/' . VERSIE,
			)
		);
		if ( is_wp_error( $antwoord ) || 200 !== wp_remote_retrieve_response_code( $antwoord ) ) {
			return null;
		}
		$gegevens = json_decode( wp_remote_retrieve_body( $antwoord ), true );
		$tag      = is_array( $gegevens ) ? ( $gegevens['tag_name'] ?? '' ) : '';
		if ( ! is_string( $tag ) || 1 !== preg_match( '/^v(\d+\.\d+\.\d+)$/D', $tag, $deel ) ) {
			return null;
		}
		// Het adres bouwen we zelf, zodat er nooit iets van een andere plek wordt geïnstalleerd.
		$zip      = self::PAGINA . "/releases/download/$tag/kerkagenda.zip";
		$bijlagen = is_array( $gegevens['assets'] ?? null ) ? array_column( $gegevens['assets'], 'browser_download_url' ) : array();
		return in_array( $zip, $bijlagen, true ) ? array(
			'versie' => $deel[1],
			'zip'    => $zip,
			'tekst'  => is_string( $gegevens['body'] ?? null ) ? $gegevens['body'] : '',
		) : null;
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
