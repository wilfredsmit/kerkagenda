<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * YouTube-links controleren en tonen zonder contact met YouTube vóór de klik.
 */
final class Video {

	/**
	 * Maakt van een YouTube-link een vaste vorm. Geeft null bij alles wat geen video is.
	 */
	public static function normaliseer( string $url ): ?string {
		$video = self::ontleed( $url );
		if ( null === $video ) {
			return null;
		}
		return 'https://www.youtube.com/watch?v=' . $video['id'] . ( $video['start'] > 0 ? '&t=' . $video['start'] . 's' : '' );
	}

	/** @return array{id:string,start:int}|null */
	public static function ontleed( string $url ): ?array {
		$url = trim( $url );
		if ( '' !== $url && ! preg_match( '#^[a-z][a-z0-9+.-]*:#i', $url ) ) {
			$url = 'https://' . ltrim( $url, '/' );
		}
		$delen = wp_parse_url( $url );
		if ( ! is_array( $delen ) || ! in_array( strtolower( $delen['scheme'] ?? '' ), array( 'http', 'https' ), true ) ) {
			return null;
		}
		$host = preg_replace( '/^(www|m)\./', '', strtolower( $delen['host'] ?? '' ) );
		$pad  = $delen['path'] ?? '';
		wp_parse_str( $delen['query'] ?? '', $query );

		$id = '';
		if ( 'youtu.be' === $host ) {
			$id = trim( $pad, '/' );
		} elseif ( in_array( $host, array( 'youtube.com', 'youtube-nocookie.com' ), true ) ) {
			if ( '/watch' === rtrim( $pad, '/' ) ) {
				$id = is_string( $query['v'] ?? null ) ? $query['v'] : '';
			} elseif ( preg_match( '#^/(?:live|embed|shorts)/([^/]+)/?$#', $pad, $treffer ) ) {
				$id = $treffer[1];
			}
		}
		if ( ! preg_match( '/^[A-Za-z0-9_-]{11}$/D', $id ) ) {
			return null;
		}

		$start = $query['t'] ?? $query['start'] ?? '';
		return array(
			'id'    => $id,
			'start' => is_string( $start ) ? self::seconden( $start ) : 0,
		);
	}

	/** Zet "90", "90s" of "1h2m3s" om naar seconden. */
	private static function seconden( string $waarde ): int {
		if ( ! preg_match( '/^(?:(\d{1,2})h)?(?:(\d{1,3})m)?(?:(\d{1,5})s?)?$/D', $waarde, $d ) ) {
			return 0;
		}
		return (int) ( $d[1] ?? 0 ) * 3600 + (int) ( $d[2] ?? 0 ) * 60 + (int) ( $d[3] ?? 0 );
	}

	/**
	 * Knop die pas na een klik de speler laadt. Zonder JavaScript is het een gewone link.
	 */
	public static function html( string $url, string $titel ): string {
		$video = self::ontleed( $url );
		if ( null === $video ) {
			return '';
		}
		wp_enqueue_script( 'bgds-video' );

		return sprintf(
			'<div class="bgds-video" data-video="%1$s" data-start="%2$d" data-titel="%3$s"><a class="bgds-video__knop wp-element-button" href="%4$s" rel="noopener">%5$s</a><p class="bgds-video__uitleg">%6$s</p></div>',
			esc_attr( $video['id'] ),
			$video['start'],
			esc_attr( $titel ),
			esc_url( (string) self::normaliseer( $url ) ),
			esc_html__( 'Bekijk de video', 'baptistengemeente-de-schutse' ),
			esc_html__( 'Na het klikken maakt je browser verbinding met YouTube.', 'baptistengemeente-de-schutse' )
		);
	}
}
