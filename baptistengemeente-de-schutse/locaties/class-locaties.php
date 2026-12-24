<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Lijst met locaties voor diensten en activiteiten: een naam met eventueel een adres.
 */
final class Locaties {

	public const TAXONOMIE = 'bgds_locatie';

	/** Adres bij een locatie, met regeleinden. */
	public const ADRES = 'bgds_adres';

	/** Tot versie 1.21.0 stond de locatie als losse tekst bij elke dienst of activiteit. */
	private const OUD = '_bgds_locatie';

	private const NONCE = 'bgds_adres_nonce';

	public static function start(): void {
		add_action( 'init', array( self::class, 'registreer' ), 9 );
		add_action( self::TAXONOMIE . '_add_form_fields', array( self::class, 'veld_nieuw' ), 10, 0 );
		add_action( self::TAXONOMIE . '_edit_form_fields', array( self::class, 'veld_bewerken' ) );
		add_action( 'created_' . self::TAXONOMIE, array( self::class, 'opslaan' ) );
		add_action( 'edited_' . self::TAXONOMIE, array( self::class, 'opslaan' ) );
		add_filter( 'manage_edit-' . self::TAXONOMIE . '_columns', array( self::class, 'kolommen' ) );
		add_filter( 'manage_' . self::TAXONOMIE . '_custom_column', array( self::class, 'kolom' ), 10, 3 );
		add_filter( 'map_meta_cap', array( self::class, 'bescherm' ), 10, 4 );
	}

	public static function registreer(): void {
		register_taxonomy(
			self::TAXONOMIE,
			array(),
			array(
				'labels'             => array(
					'name'                   => __( 'Locaties', 'baptistengemeente-de-schutse' ),
					'singular_name'          => __( 'Locatie', 'baptistengemeente-de-schutse' ),
					'menu_name'              => __( 'Locaties', 'baptistengemeente-de-schutse' ),
					'all_items'              => __( 'Alle locaties', 'baptistengemeente-de-schutse' ),
					'edit_item'              => __( 'Locatie bewerken', 'baptistengemeente-de-schutse' ),
					'update_item'            => __( 'Locatie bijwerken', 'baptistengemeente-de-schutse' ),
					'add_new_item'           => __( 'Nieuwe locatie toevoegen', 'baptistengemeente-de-schutse' ),
					'new_item_name'          => __( 'Naam van de locatie', 'baptistengemeente-de-schutse' ),
					'name_field_description' => __( 'Bijvoorbeeld Grote zaal of de naam van een andere kerk. Een wijziging geldt voor alle diensten en activiteiten op deze locatie.', 'baptistengemeente-de-schutse' ),
					'search_items'           => __( 'Locaties zoeken', 'baptistengemeente-de-schutse' ),
					'not_found'              => __( 'Geen locaties gevonden.', 'baptistengemeente-de-schutse' ),
					'back_to_items'          => __( '&larr; Naar locaties', 'baptistengemeente-de-schutse' ),
				),
				'public'             => false,
				'show_ui'            => true,
				'show_in_rest'       => false,
				'show_in_quick_edit' => false,
				'meta_box_cb'        => false,
				'rewrite'            => false,
				'capabilities'       => array(
					'manage_terms' => 'edit_others_pages',
					'edit_terms'   => 'edit_others_pages',
					'delete_terms' => 'edit_others_pages',
					'assign_terms' => 'edit_pages',
				),
			)
		);
	}

	/** Alleen de naam; leeg als er geen locatie is gekozen. */
	public static function van( int $post_id ): string {
		$term = self::term( $post_id );
		return $term ? self::naam( $term ) : Detailpagina::regel( (string) get_post_meta( $post_id, self::OUD, true ) );
	}

	/** Alleen het adres; leeg als dat niet is ingevuld. */
	public static function adres( int $post_id ): string {
		$term = self::term( $post_id );
		return $term ? (string) get_term_meta( $term->term_id, self::ADRES, true ) : '';
	}

	/** Naam en adres onder elkaar. */
	public static function volledig( int $post_id ): string {
		$term = self::term( $post_id );
		return $term ? trim( self::naam( $term ) . "\n" . self::adres( $post_id ) ) : (string) get_post_meta( $post_id, self::OUD, true );
	}

	/** @return string[] */
	public static function namen(): array {
		$termen = get_terms(
			array(
				'taxonomy'   => self::TAXONOMIE,
				'hide_empty' => false,
			)
		);
		return is_array( $termen ) ? array_map( array( self::class, 'naam' ), $termen ) : array();
	}

	/** Koppelt een locatie op naam; een onbekende naam komt vanzelf in de lijst. */
	public static function koppel( int $post_id, string $naam ): bool {
		if ( is_wp_error( wp_set_object_terms( $post_id, '' === $naam ? array() : array( $naam ), self::TAXONOMIE ) ) ) {
			return false;
		}
		delete_post_meta( $post_id, self::OUD );
		return true;
	}

	private static function term( int $post_id ): ?\WP_Term {
		$termen = get_the_terms( $post_id, self::TAXONOMIE );
		return is_array( $termen ) ? ( $termen[0] ?? null ) : null;
	}

	/** WordPress bewaart "&" in een naam als "&amp;". */
	private static function naam( \WP_Term $term ): string {
		return html_entity_decode( $term->name, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}

	/** Zet losse teksten van vóór 1.21.0 in de lijst. Wat niet lukt, blijft als tekst staan en zichtbaar. */
	public static function neem_over(): void {
		$ids = get_posts(
			array(
				'post_type'      => array( Diensten::TYPE, Activiteiten::TYPE ),
				'post_status'    => array_keys( get_post_stati() ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'meta_key'       => self::OUD, // phpcs:ignore WordPress.DB.SlowDBQuery -- alleen na een update.
			)
		);
		foreach ( $ids as $id ) {
			$tekst = Algemeentab::controleer_locatie( get_post_meta( $id, self::OUD, true ) );
			// De eerste regel is de naam, de rest het adres.
			list( $naam, $adres ) = explode( "\n", $tekst, 2 ) + array( '', '' );
			$bekend = '' !== $naam ? term_exists( $naam, self::TAXONOMIE ) : null;
			if ( $bekend && '' !== $adres && ! in_array( (string) get_term_meta( (int) $bekend['term_id'], self::ADRES, true ), array( '', $adres ), true ) ) {
				// Zelfde naam op een ander adres: apart houden.
				$naam  = Detailpagina::regel( $tekst );
				$adres = '';
			}
			if ( '' === $naam || mb_strlen( $naam ) > 200 || ! self::koppel( $id, $naam ) ) {
				continue;
			}
			$term = self::term( $id );
			if ( $term && '' !== $adres ) {
				update_term_meta( $term->term_id, self::ADRES, wp_slash( $adres ) );
			}
		}
	}

	public static function veld_nieuw(): void {
		echo '<div class="form-field"><label for="bgds-adres">' . esc_html__( 'Adres', 'baptistengemeente-de-schutse' ) . '</label>';
		self::veld( '' );
		echo '</div>';
	}

	public static function veld_bewerken( \WP_Term $term ): void {
		echo '<tr class="form-field"><th scope="row"><label for="bgds-adres">' . esc_html__( 'Adres', 'baptistengemeente-de-schutse' ) . '</label></th><td>';
		self::veld( (string) get_term_meta( $term->term_id, self::ADRES, true ) );
		echo '</td></tr>';
	}

	private static function veld( string $adres ): void {
		wp_nonce_field( self::ADRES, self::NONCE, false );
		// "Slug" en "Beschrijving" van WordPress doen hier niets.
		echo '<style>.term-slug-wrap,.term-description-wrap{display:none}</style>'
			. '<textarea id="bgds-adres" name="' . esc_attr( self::ADRES ) . '" rows="3" aria-describedby="bgds-adres-uitleg">' . esc_textarea( $adres ) . '</textarea>'
			. '<p class="description" id="bgds-adres-uitleg">' . esc_html__( 'Straat en plaats onder elkaar. Hiermee staan er knoppen voor kaart en route op de website. Laat leeg bij een zaal in de eigen kerk.', 'baptistengemeente-de-schutse' ) . '</p>';
	}

	public static function opslaan( int $term_id ): void {
		// Ook bij het opslaan van een dienst kan een locatie ontstaan; dan is dit formulier er niet.
		if ( ! isset( $_POST[ self::ADRES ], $_POST[ self::NONCE ] )
			|| ! is_string( $_POST[ self::NONCE ] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), self::ADRES )
			|| ! current_user_can( 'edit_term', $term_id )
		) {
			return;
		}
		$adres = Algemeentab::controleer_locatie( wp_unslash( $_POST[ self::ADRES ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- opgeschoond in controleer_locatie().
		if ( '' === $adres ) {
			delete_term_meta( $term_id, self::ADRES );
		} else {
			update_term_meta( $term_id, self::ADRES, wp_slash( $adres ) );
		}
	}

	/** @param array<string,string> $kolommen */
	public static function kolommen( array $kolommen ): array {
		return array_intersect_key( $kolommen, array_flip( array( 'cb', 'name' ) ) ) + array(
			self::ADRES     => __( 'Adres', 'baptistengemeente-de-schutse' ),
			'bgds_gebruikt' => __( 'Gebruikt bij', 'baptistengemeente-de-schutse' ),
		);
	}

	public static function kolom( string $html, string $kolom, int $term_id ): string {
		if ( self::ADRES === $kolom ) {
			$adres = (string) get_term_meta( $term_id, self::ADRES, true );
			return '' === $adres ? '&mdash;' : nl2br( esc_html( $adres ) );
		}
		if ( 'bgds_gebruikt' === $kolom ) {
			$typen      = array_count_values( array_map( 'get_post_type', self::gebruikt_bij( $term_id ) ) );
			$diensten   = $typen[ Diensten::TYPE ] ?? 0;
			$activiteit = $typen[ Activiteiten::TYPE ] ?? 0;
			$delen      = array_filter(
				array(
					/* translators: %d: aantal. */
					$diensten ? sprintf( _n( '%d dienst', '%d diensten', $diensten, 'baptistengemeente-de-schutse' ), $diensten ) : '',
					/* translators: %d: aantal. */
					$activiteit ? sprintf( _n( '%d activiteit', '%d activiteiten', $activiteit, 'baptistengemeente-de-schutse' ), $activiteit ) : '',
				)
			);
			return $delen ? esc_html( implode( ', ', $delen ) ) : '&mdash;';
		}
		return $html;
	}

	/**
	 * Een locatie die nog in gebruik is, kan niet weg: de website zou dan ongemerkt het adres van de kerk tonen.
	 *
	 * @param string[]         $rechten
	 * @param array<int,mixed> $args
	 * @return string[]
	 */
	public static function bescherm( array $rechten, string $recht, int $gebruiker, array $args ): array {
		if ( 'delete_term' === $recht && isset( $args[0] ) ) {
			$term = get_term( (int) $args[0] );
			if ( $term instanceof \WP_Term && self::TAXONOMIE === $term->taxonomy && self::gebruikt_bij( $term->term_id ) ) {
				$rechten[] = 'do_not_allow';
			}
		}
		return $rechten;
	}

	/** Ook concepten en items in de prullenbak. @return int[] */
	private static function gebruikt_bij( int $term_id ): array {
		$ids = get_objects_in_term( $term_id, self::TAXONOMIE );
		return is_array( $ids ) ? array_map( 'intval', $ids ) : array();
	}
}
