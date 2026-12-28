<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Opent een dienst of activiteit in een venster over de pagina heen (lightbox), als dat bij Instellingen aanstaat.
 *
 * Het venster haalt de gewone detailpagina op en toont daaruit het deel van Detailpagina. De links veranderen niet,
 * dus zonder JavaScript, in een nieuw tabblad en voor zoekmachines blijft alles werken zoals het was.
 */
final class Lichtbak {

	public const OPTIE = 'bgds_lichtbak';

	public static function start(): void {
		add_action( 'init', array( self::class, 'registreer' ) );
	}

	public static function registreer(): void {
		wp_register_script(
			'bgds-lichtbak',
			plugins_url( 'algemeen/lichtbak.js', BESTAND ),
			array( 'bgds-video' ), // De video in het venster start pas na een klik, net als op de pagina.
			VERSIE,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_localize_script(
			'bgds-lichtbak',
			'bgdsLichtbak',
			array(
				'sluiten' => __( 'Sluiten', 'baptistengemeente-de-schutse' ),
				'laden'   => __( 'Bezig met laden…', 'baptistengemeente-de-schutse' ),
			)
		);
	}

	public static function aan(): bool {
		return 1 === self::controleer( get_option( self::OPTIE, 0 ) );
	}

	/** Een vinkje: 1 of 0. WordPress geeft null als het niet is aangezet. */
	public static function controleer( mixed $invoer ): int {
		return (int) in_array( $invoer, array( 1, '1', true ), true );
	}

	/** Aanroepen bij elke lijst met links naar diensten of activiteiten; doet niets als het uitstaat. */
	public static function laad(): void {
		if ( self::aan() ) {
			wp_enqueue_script( 'bgds-lichtbak' );
		}
	}
}
