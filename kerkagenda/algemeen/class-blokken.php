<?php
namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

/**
 * Gedeelde basis voor de blokken van elk onderdeel, en het sjabloon voor detailpagina's.
 */
final class Blokken {

	public static function start(): void {
		add_action( 'init', array( self::class, 'registreer' ), 9 );
	}

	public static function registreer(): void {
		wp_register_style( 'kagenda-stijl', plugins_url( 'algemeen/stijl.css', BESTAND ), array(), VERSIE );
		wp_register_script(
			'kagenda-video',
			plugins_url( 'algemeen/video.js', BESTAND ),
			array(),
			VERSIE,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_register_script(
			'kagenda-terug',
			plugins_url( 'algemeen/terug.js', BESTAND ),
			array(),
			VERSIE,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_register_script(
			'kagenda-blokken',
			plugins_url( 'algemeen/blokken.js', BESTAND ),
			array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
			VERSIE,
			true
		);
	}

	/**
	 * Registreert blokken uit {onderdeel}/blokken/, met stijl.css en blokken.js van dat onderdeel.
	 *
	 * @param array<string,callable> $blokken Mapnaam van het blok => functie die de HTML maakt.
	 */
	public static function voeg_toe( string $onderdeel, array $blokken ): void {
		$map = plugin_dir_path( BESTAND ) . $onderdeel . '/';
		if ( is_file( $map . 'stijl.css' ) ) {
			wp_register_style( 'kagenda-' . $onderdeel, plugins_url( $onderdeel . '/stijl.css', BESTAND ), array( 'kagenda-stijl' ), VERSIE );
		}
		wp_register_script( 'kagenda-' . $onderdeel . '-blokken', plugins_url( $onderdeel . '/blokken.js', BESTAND ), array( 'kagenda-blokken' ), VERSIE, true );
		foreach ( $blokken as $naam => $maak ) {
			register_block_type( $map . 'blokken/' . $naam, array( 'render_callback' => $maak ) );
		}
	}

	/**
	 * Registreert het sjabloon voor de detailpagina van een contenttype.
	 *
	 * Alleen voor blokthema's: een klassiek thema heeft geen blokken voor kop en voet, zie Detailpagina::sjabloon().
	 */
	public static function sjabloon( string $type, string $titel, string $omschrijving, string $inhoud ): void {
		if ( ! wp_is_block_theme() ) {
			return;
		}
		register_block_template(
			'kerkagenda//single-' . $type,
			array(
				'title'       => $titel,
				'description' => $omschrijving,
				'content'     => '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->'
					. '<!-- wp:group {"tagName":"main","layout":{"type":"constrained"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}}} -->'
					. '<main class="wp-block-group" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">'
					. $inhoud . '</main><!-- /wp:group -->'
					. '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->',
			)
		);
	}
}
