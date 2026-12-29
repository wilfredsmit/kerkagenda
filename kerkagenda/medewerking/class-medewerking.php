<?php
namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

/**
 * Lijst met wie er meewerken aan een dienst, zoals een koor of combo. Werkt net als Sprekers.
 */
final class Medewerking {

	public const TAXONOMIE = 'kagenda_medewerking';

	public static function start(): void {
		add_action( 'init', array( self::class, 'registreer' ), 9 );
	}

	public static function registreer(): void {
		register_taxonomy(
			self::TAXONOMIE,
			array(),
			array(
				'labels'            => array(
					'name'          => __( 'Medewerking', 'kerkagenda' ),
					'singular_name' => __( 'Medewerking', 'kerkagenda' ),
					'menu_name'     => __( 'Medewerking', 'kerkagenda' ),
					'all_items'     => __( 'Alle medewerking', 'kerkagenda' ),
					'edit_item'     => __( 'Medewerking bewerken', 'kerkagenda' ),
					'update_item'   => __( 'Medewerking bijwerken', 'kerkagenda' ),
					'add_new_item'  => __( 'Nieuwe medewerking toevoegen', 'kerkagenda' ),
					'new_item_name' => __( 'Naam van het koor, combo of de groep', 'kerkagenda' ),
					'search_items'  => __( 'Medewerking zoeken', 'kerkagenda' ),
					'not_found'     => __( 'Geen medewerking gevonden.', 'kerkagenda' ),
					'back_to_items' => __( '&larr; Naar medewerking', 'kerkagenda' ),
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
