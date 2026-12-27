<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Lijst met wie er meewerken aan een dienst, zoals een koor of combo. Werkt net als Sprekers.
 */
final class Medewerking {

	public const TAXONOMIE = 'bgds_medewerking';

	public static function start(): void {
		add_action( 'init', array( self::class, 'registreer' ), 9 );
		add_filter( 'wp_update_term_data', array( self::class, 'slug' ), 10, 3 );
		add_action( self::TAXONOMIE . '_add_form_fields', array( self::class, 'verberg_slug' ), 10, 0 );
		add_action( self::TAXONOMIE . '_edit_form_fields', array( self::class, 'verberg_slug' ), 10, 0 );
	}

	/**
	 * Laat de slug meelopen met de naam. Bij een nieuwe naam doet WordPress dat zelf, bij wijzigen niet.
	 *
	 * @param array<string,mixed> $data
	 * @return array<string,mixed>
	 */
	public static function slug( array $data, int $term_id, string $taxonomie ): array {
		$slug = self::TAXONOMIE === $taxonomie ? sanitize_title( $data['name'] ) : '';
		if ( '' === $slug ) {
			return $data;
		}
		$zelfde = get_term_by( 'slug', $slug, self::TAXONOMIE );
		if ( $zelfde && $zelfde->term_id !== $term_id ) {
			// Bezet: een nummer erachter. Heeft deze naam dat al, dan blijft het zo.
			$term = get_term( $term_id, self::TAXONOMIE );
			$slug = preg_match( '/^' . preg_quote( $slug, '/' ) . '-\d+$/D', $term->slug ) ? $term->slug : wp_unique_term_slug( $slug, $term );
		}
		$data['slug'] = $slug;
		return $data;
	}

	/** De slug gaat vanzelf; het veld is dan alleen verwarrend. Geldt ook voor Snel bewerken in de lijst. */
	public static function verberg_slug(): void {
		echo '<style>.term-slug-wrap,.inline-edit-row label:has(input[name="slug"]){display:none}</style>';
	}

	public static function registreer(): void {
		register_taxonomy(
			self::TAXONOMIE,
			array(),
			array(
				'labels'            => array(
					'name'          => __( 'Medewerking', 'baptistengemeente-de-schutse' ),
					'singular_name' => __( 'Medewerking', 'baptistengemeente-de-schutse' ),
					'menu_name'     => __( 'Medewerking', 'baptistengemeente-de-schutse' ),
					'all_items'     => __( 'Alle medewerking', 'baptistengemeente-de-schutse' ),
					'edit_item'     => __( 'Medewerking bewerken', 'baptistengemeente-de-schutse' ),
					'update_item'   => __( 'Medewerking bijwerken', 'baptistengemeente-de-schutse' ),
					'add_new_item'  => __( 'Nieuwe medewerking toevoegen', 'baptistengemeente-de-schutse' ),
					'new_item_name' => __( 'Naam van het koor, combo of de groep', 'baptistengemeente-de-schutse' ),
					'search_items'  => __( 'Medewerking zoeken', 'baptistengemeente-de-schutse' ),
					'not_found'     => __( 'Geen medewerking gevonden.', 'baptistengemeente-de-schutse' ),
					'back_to_items' => __( '&larr; Naar medewerking', 'baptistengemeente-de-schutse' ),
				),
				'public'            => false,
				'show_ui'           => true,
				'show_in_rest'      => false,
				'show_in_quick_edit' => false,
				'show_admin_column' => true,
				'meta_box_cb'       => false,
				'rewrite'           => false,
				'capabilities'      => array(
					'manage_terms' => 'edit_others_pages',
					'edit_terms'   => 'edit_others_pages',
					'delete_terms' => 'edit_others_pages',
					'assign_terms' => 'edit_pages',
				),
			)
		);
	}

	public static function van( int $post_id ): string {
		$termen = get_the_terms( $post_id, self::TAXONOMIE );
		return is_array( $termen ) ? implode( ', ', wp_list_pluck( $termen, 'name' ) ) : '';
	}

	/** @return string[] */
	public static function namen(): array {
		$termen = get_terms(
			array(
				'taxonomy'   => self::TAXONOMIE,
				'hide_empty' => false,
				'fields'     => 'names',
			)
		);
		return is_array( $termen ) ? $termen : array();
	}

	/**
	 * Haalt regels als "Medewerking: Combo" uit een tekst. Tot versie 1.29.0 stond medewerking bij de bijzonderheden.
	 *
	 * @return array{0:string,1:string} De medewerking zonder het woord ervoor, en de overige tekst.
	 */
	public static function uit_tekst( string $tekst ): array {
		$regel = '/^\h*Medewerking\h*:\h*(\S.*?)\h*$\R?/miu';
		$namen = preg_match_all( $regel, $tekst, $treffers ) ? implode( ', ', $treffers[1] ) : '';
		// Een lange tekst is geen naam; die blijft staan.
		if ( '' === $namen || mb_strlen( $namen ) > 200 ) {
			return array( '', $tekst );
		}
		return array( $namen, trim( (string) preg_replace( $regel, '', $tekst ) ) );
	}
}
