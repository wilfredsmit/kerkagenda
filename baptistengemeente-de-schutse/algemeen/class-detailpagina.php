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
		return plugin_dir_path( BESTAND ) . 'algemeen/detailpagina.php';
	}

	/**
	 * De titel hoort hierbij, want die staat boven de afbeelding. Zonder moment komt alleen de titel in beeld.
	 *
	 * @param string $onder Datum en tijd onder de titel, nog niet ge-escaped.
	 * @param string $tekst HTML, al ge-escaped.
	 * @param string $zij   Uitkomsten van gegeven() en adres().
	 * @param string $knop  Uitkomst van knop(), boven aan de zijkolom.
	 */
	public static function html( int $post_id, string $onder = '', string $tekst = '', string $zij = '', string $knop = '' ): string {
		$html = '<h1 class="bgds-pagina__titel">' . esc_html( wp_strip_all_tags( get_the_title( $post_id ) ) ) . '</h1>';
		// Alleen op de eigen pagina; met de code [bgds_details] op een andere pagina is er niets om naar terug te gaan.
		if ( is_singular( array( Diensten::TYPE, Activiteiten::TYPE ) ) && get_queried_object_id() === $post_id ) {
			$html = '<div class="bgds-pagina__regel">' . $html . self::terug() . '</div>';
		}
		if ( '' !== $onder ) {
			$beeld = get_the_post_thumbnail( $post_id, 'full', array( 'loading' => 'eager' ) );
			$html  = '<header class="bgds-pagina__kop">' . $html . '<p class="bgds-pagina__datum">' . esc_html( $onder ) . '</p>'
				. ( '' !== $beeld ? '<div class="bgds-pagina__beeld">' . $beeld . '</div>' : '' ) . '</header>';
			$tekst = '' !== $tekst ? '<div class="bgds-pagina__tekst"><h2>' . esc_html__( 'Details', 'baptistengemeente-de-schutse' ) . '</h2>' . $tekst . '</div>' : '';
			$zij   = '' !== $zij ? '<dl class="bgds-pagina__zij">' . $zij . '</dl>' : '';
			$zij   = '' !== $knop . $zij ? '<div class="bgds-pagina__kolom">' . $knop . $zij . '</div>' : '';
			$html .= '' !== $tekst . $zij ? '<div class="bgds-pagina__inhoud">' . $tekst . $zij . '</div>' : '';
		}
		if ( post_password_required( $post_id ) ) {
			$html .= get_the_password_form( $post_id );
		}
		return '<div ' . get_block_wrapper_attributes( array( 'class' => 'bgds-pagina' . ( Activiteiten::TYPE === get_post_type( $post_id ) ? ' is-activiteit' : '' ) ) ) . '>' . $html . '</div>';
	}

	/** Naar de vorige pagina via terug.js; zonder vorige pagina op deze website naar de startpagina. */
	private static function terug(): string {
		wp_enqueue_script( 'bgds-terug' );
		return '<a class="bgds-pagina__terug" href="' . esc_url( home_url( '/' ) ) . '">'
			. '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="m15 5-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>'
			. esc_html__( 'Terug', 'baptistengemeente-de-schutse' ) . '</a>';
	}

	/** Kopje met waarde in de zijkolom, eventueel met een naam uit Icoon; de waarde is al ge-escaped. */
	public static function gegeven( string $label, string $waarde, string $icoon = '' ): string {
		return '<div><dt>' . ( '' !== $icoon ? Icoon::html( $icoon ) : '' ) . esc_html( $label ) . '</dt><dd>' . $waarde . '</dd></div>';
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

	/** Adres met knoppen voor kaart en route; niets als het leeg is. De afbeelding is al HTML. */
	public static function adres( string $adres, string $beeld = '' ): string {
		if ( '' === $adres ) {
			return '';
		}
		$zoek = rawurlencode( self::regel( $adres ) );
		return self::gegeven(
			__( 'Locatie', 'baptistengemeente-de-schutse' ),
			nl2br( esc_html( $adres ) ) . $beeld . '<span class="bgds-pagina__knoppen">'
				. self::knop( 'https://www.google.com/maps/search/?api=1&query=' . $zoek, __( 'Toon kaart', 'baptistengemeente-de-schutse' ) )
				. self::knop( 'https://www.google.com/maps/dir/?api=1&destination=' . $zoek, __( 'Route', 'baptistengemeente-de-schutse' ) ) . '</span>',
			'locatie'
		);
	}

	/** Knop, eventueel met een naam uit Icoon; die krijgt dan de kleuren van het label op de kaart. */
	public static function knop( string $url, string $tekst, string $icoon = '' ): string {
		return '<a class="bgds-pagina__knop' . ( '' !== $icoon ? ' is-' . $icoon : '' ) . '" href="' . esc_url( $url ) . '" rel="noopener">'
			. ( '' !== $icoon ? Icoon::html( $icoon ) : '' ) . esc_html( $tekst ) . '</a>';
	}
}
