<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Gedeelde opmaak van de pagina van een dienst of activiteit:
 * titel, moment en afbeelding onder elkaar, daaronder de tekst en een zijkolom met gegevens.
 */
final class Detailpagina {

	public static function start(): void {
		add_filter( 'template_include', array( self::class, 'sjabloon' ) );
	}

	/**
	 * Klassiek thema: de detailpagina tussen de kop en voet van het thema.
	 * Een eigen sjabloon van het thema (single-bgds_dienst.php) gaat voor.
	 */
	public static function sjabloon( string $bestand ): string {
		if ( wp_is_block_theme() || ! is_singular( array( Diensten::TYPE, Activiteiten::TYPE ) )
			|| str_starts_with( basename( $bestand ), 'single-' . get_post_type( get_queried_object_id() ) ) ) {
			return $bestand;
		}
		return plugin_dir_path( BESTAND ) . 'templates/detailpagina.php';
	}

	/**
	 * De titel hoort hierbij, want die staat boven de afbeelding. Zonder moment komt alleen de titel in beeld.
	 *
	 * @param string $onder Datum en tijd onder de titel, nog niet ge-escaped.
	 * @param string $tekst HTML, al ge-escaped.
	 * @param string $zij   Uitkomsten van gegeven() en adres().
	 */
	public static function html( int $post_id, string $onder = '', string $tekst = '', string $zij = '' ): string {
		$html = '<h1 class="bgds-pagina__titel">' . esc_html( wp_strip_all_tags( get_the_title( $post_id ) ) ) . '</h1>';
		if ( '' !== $onder ) {
			$beeld = get_the_post_thumbnail( $post_id, 'full', array( 'loading' => 'eager' ) );
			$html  = '<header class="bgds-pagina__kop">' . $html . '<p class="bgds-pagina__datum">' . esc_html( $onder ) . '</p>'
				. ( '' !== $beeld ? '<div class="bgds-pagina__beeld">' . $beeld . '</div>' : '' ) . '</header>';
			$tekst = '' !== $tekst ? '<div class="bgds-pagina__tekst"><h2>' . esc_html__( 'Details', 'baptistengemeente-de-schutse' ) . '</h2>' . $tekst . '</div>' : '';
			$zij   = '' !== $zij ? '<dl class="bgds-pagina__zij">' . $zij . '</dl>' : '';
			$html .= '' !== $tekst . $zij ? '<div class="bgds-pagina__inhoud">' . $tekst . $zij . '</div>' : '';
		}
		if ( post_password_required( $post_id ) ) {
			$html .= get_the_password_form( $post_id );
		}
		return '<div ' . get_block_wrapper_attributes( array( 'class' => 'bgds-pagina' ) ) . '>' . $html . '</div>';
	}

	/** Kopje met waarde in de zijkolom; de waarde is al ge-escaped. */
	public static function gegeven( string $label, string $waarde ): string {
		return '<div><dt>' . esc_html( $label ) . '</dt><dd>' . $waarde . '</dd></div>';
	}

	/** Datum met de tijden eronder. */
	public static function moment( \DateTimeImmutable $start, ?\DateTimeImmutable $einde ): string {
		/* translators: %s: begin- en eindtijd. */
		return esc_html( Tijd::toon( $start, 'l j F Y' ) ) . '<br>' . esc_html( sprintf( __( '%s uur', 'baptistengemeente-de-schutse' ), Tijd::tijden( $start, $einde ) ) );
	}

	/** Adres van meer regels op één regel. */
	public static function regel( string $adres ): string {
		return (string) preg_replace( '/\s*\R\s*/u', ', ', trim( $adres ) );
	}

	/** Adres met knoppen voor kaart en route; niets als het leeg is. */
	public static function adres( string $adres ): string {
		if ( '' === $adres ) {
			return '';
		}
		$zoek = rawurlencode( self::regel( $adres ) );
		return self::gegeven(
			__( 'Locatie', 'baptistengemeente-de-schutse' ),
			nl2br( esc_html( $adres ) ) . '<span class="bgds-pagina__knoppen">'
				. self::knop( 'https://www.google.com/maps/search/?api=1&query=' . $zoek, __( 'Toon kaart', 'baptistengemeente-de-schutse' ) )
				. self::knop( 'https://www.google.com/maps/dir/?api=1&destination=' . $zoek, __( 'Route', 'baptistengemeente-de-schutse' ) ) . '</span>'
		);
	}

	public static function knop( string $url, string $tekst ): string {
		return '<a class="bgds-pagina__knop" href="' . esc_url( $url ) . '" rel="noopener">' . esc_html( $tekst ) . '</a>';
	}
}
