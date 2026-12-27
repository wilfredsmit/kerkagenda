<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Een afbeelding uit de mediabibliotheek bij een spreker, medewerking of locatie.
 * Die hoort bij de naam in de lijst en staat dus op de pagina van elke dienst of activiteit met die naam.
 */
final class Lijstafbeelding {

	/** Nummer in de mediabibliotheek. */
	public const META = 'bgds_afbeelding';

	private const NONCE = 'bgds_afbeelding_nonce';

	/** @return string[] */
	public static function lijsten(): array {
		return array( Sprekers::TAXONOMIE, Medewerking::TAXONOMIE, Locaties::TAXONOMIE );
	}

	public static function start(): void {
		foreach ( self::lijsten() as $lijst ) {
			// Na het adres van een locatie.
			add_action( $lijst . '_add_form_fields', array( self::class, 'veld_nieuw' ), 11, 0 );
			add_action( $lijst . '_edit_form_fields', array( self::class, 'veld_bewerken' ), 11 );
			add_action( 'created_' . $lijst, array( self::class, 'opslaan' ) );
			add_action( 'edited_' . $lijst, array( self::class, 'opslaan' ) );
			// Een andere naam, adres of afbeelding geldt voor veel pagina's tegelijk.
			add_action( 'edited_' . $lijst, array( Cache::class, 'leeg' ), 20, 0 );
			add_filter( 'manage_edit-' . $lijst . '_columns', array( self::class, 'kolommen' ), 11 );
			add_filter( 'manage_' . $lijst . '_custom_column', array( self::class, 'kolom' ), 11, 3 );
		}
		add_action( 'admin_enqueue_scripts', array( self::class, 'bestanden' ) );
	}

	/** Nummer van de afbeelding, of 0 als die er niet (meer) is. */
	public static function nummer( int $term_id ): int {
		$nummer = (int) get_term_meta( $term_id, self::META, true );
		return $nummer && wp_attachment_is_image( $nummer ) ? $nummer : 0;
	}

	/** HTML voor in de zijkolom van de detailpagina; leeg zonder afbeelding. */
	public static function html( int $post_id, string $lijst ): string {
		$termen = get_the_terms( $post_id, $lijst );
		$nummer = is_array( $termen ) && $termen ? self::nummer( $termen[0]->term_id ) : 0;
		$beeld  = $nummer ? wp_get_attachment_image( $nummer, 'medium_large', false, array( 'sizes' => '18rem' ) ) : '';
		return '' !== $beeld ? '<span class="bgds-pagina__foto">' . $beeld . '</span>' : '';
	}

	public static function bestanden(): void {
		$scherm = get_current_screen();
		if ( $scherm && in_array( $scherm->base, array( 'edit-tags', 'term' ), true ) && in_array( $scherm->taxonomy, self::lijsten(), true ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'bgds-lijstafbeelding', plugins_url( 'algemeen/lijstafbeelding.js', BESTAND ), array( 'jquery', 'media-editor', 'wp-i18n' ), VERSIE, true );
		}
	}

	public static function veld_nieuw(): void {
		echo '<div class="form-field"><label for="bgds-foto-kies">' . esc_html__( 'Afbeelding', 'baptistengemeente-de-schutse' ) . '</label>';
		self::veld( 0 );
		echo '</div>';
	}

	public static function veld_bewerken( \WP_Term $term ): void {
		echo '<tr class="form-field"><th scope="row"><label for="bgds-foto-kies">' . esc_html__( 'Afbeelding', 'baptistengemeente-de-schutse' ) . '</label></th><td>';
		self::veld( self::nummer( $term->term_id ) );
		echo '</td></tr>';
	}

	private static function veld( int $nummer ): void {
		$adres = $nummer ? (string) wp_get_attachment_image_url( $nummer, 'medium' ) : '';
		wp_nonce_field( self::META, self::NONCE, false );
		printf(
			'<div id="bgds-foto"><input type="hidden" name="%1$s" value="%2$s"><img alt="" style="max-width:150px;max-height:150px;margin-block-end:8px"%3$s><p style="margin:0">'
				. '<button type="button" class="button" id="bgds-foto-kies" aria-describedby="bgds-foto-uitleg">%4$s</button> <button type="button" class="button-link button-link-delete" id="bgds-foto-weg"%5$s>%6$s</button></p></div>'
				. '<p class="description" id="bgds-foto-uitleg">%7$s</p>',
			esc_attr( self::META ),
			$nummer ? (int) $nummer : '',
			'' !== $adres ? ' src="' . esc_url( $adres ) . '"' : ' hidden',
			esc_html__( 'Afbeelding kiezen', 'baptistengemeente-de-schutse' ),
			$nummer ? '' : ' hidden',
			esc_html__( 'Afbeelding weghalen', 'baptistengemeente-de-schutse' ),
			esc_html__( 'Niet verplicht. Staat op de website rechts op de pagina van elke dienst of activiteit met deze naam.', 'baptistengemeente-de-schutse' )
		);
	}

	public static function opslaan( int $term_id ): void {
		// Ook bij het opslaan van een dienst kan een naam ontstaan; dan is dit formulier er niet.
		if ( ! isset( $_POST[ self::META ], $_POST[ self::NONCE ] )
			|| ! is_string( $_POST[ self::META ] )
			|| ! is_string( $_POST[ self::NONCE ] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), self::META )
			|| ! current_user_can( 'edit_term', $term_id )
		) {
			return;
		}
		$nummer = sanitize_text_field( wp_unslash( $_POST[ self::META ] ) );
		if ( '' === $nummer ) {
			delete_term_meta( $term_id, self::META );
		} elseif ( ctype_digit( $nummer ) && wp_attachment_is_image( (int) $nummer ) ) {
			update_term_meta( $term_id, self::META, (int) $nummer );
		}
	}

	/** @param array<string,string> $kolommen */
	public static function kolommen( array $kolommen ): array {
		$nieuw = array();
		foreach ( $kolommen as $sleutel => $label ) {
			$nieuw[ $sleutel ] = $label;
			if ( 'name' === $sleutel ) {
				$nieuw[ self::META ] = __( 'Afbeelding', 'baptistengemeente-de-schutse' );
			}
		}
		return $nieuw;
	}

	public static function kolom( string $html, string $kolom, int $term_id ): string {
		if ( self::META !== $kolom ) {
			return $html;
		}
		$nummer = self::nummer( $term_id );
		return $nummer ? wp_get_attachment_image( $nummer, 'thumbnail', false, array( 'alt' => '', 'style' => 'width:50px;height:50px;object-fit:cover;border-radius:6px' ) ) : '&mdash;';
	}
}
