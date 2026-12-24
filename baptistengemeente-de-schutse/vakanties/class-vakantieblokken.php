<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Het blok Vakanties: lopende en komende vakanties.
 */
final class Vakantieblokken {

	public function start(): void {
		add_action( 'init', array( $this, 'registreer' ), 11 );
	}

	public function registreer(): void {
		Blokken::voeg_toe( 'vakanties', array( 'vakanties' => array( $this, 'lijst' ) ) );
	}

	/** @param array<string,mixed> $attributen */
	public function lijst( array $attributen ): string {
		$vakanties = Vakanties::komend( min( 50, max( 1, (int) ( $attributen['aantal'] ?? 10 ) ) ) );
		if ( ! $vakanties ) {
			return '<p ' . get_block_wrapper_attributes() . '>' . esc_html__( 'Er zijn nog geen vakanties bekend.', 'baptistengemeente-de-schutse' ) . '</p>';
		}
		$items = '';
		foreach ( $vakanties as $vakantie ) {
			$van    = Tijd::toon( $vakantie['van'], 'l j F Y' );
			$items .= '<li class="bgds-lijst__item"><span class="bgds-lijst__moment">' . esc_html(
				$vakantie['van'] == $vakantie['tot'] // phpcs:ignore Universal.Operators.StrictComparisons -- datums vergelijken op waarde.
					? $van
					/* translators: 1: eerste dag, 2: laatste dag. */
					: sprintf( __( '%1$s t/m %2$s', 'baptistengemeente-de-schutse' ), $van, Tijd::toon( $vakantie['tot'], 'l j F Y' ) )
			) . '</span>' . esc_html( $vakantie['titel'] ) . '</li>';
		}
		return '<ul ' . get_block_wrapper_attributes( array( 'class' => 'bgds-lijst' ) ) . '>' . $items . '</ul>';
	}
}
