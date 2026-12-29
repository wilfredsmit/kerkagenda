<?php
namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

/**
 * Lijst met sprekers, zodat een naam overal gelijk wordt geschreven.
 */
final class Sprekers {

	public const TAXONOMIE = 'kagenda_spreker';

	public static function start(): void {
		add_action( 'init', array( self::class, 'registreer' ), 9 );
	}

	public static function registreer(): void {
		register_taxonomy(
			self::TAXONOMIE,
			array(),
			array(
				'labels'            => array(
					'name'          => __( 'Sprekers', 'kerkagenda' ),
					'singular_name' => __( 'Spreker', 'kerkagenda' ),
					'menu_name'     => __( 'Sprekers', 'kerkagenda' ),
					'all_items'     => __( 'Alle sprekers', 'kerkagenda' ),
					'edit_item'     => __( 'Spreker bewerken', 'kerkagenda' ),
					'update_item'   => __( 'Spreker bijwerken', 'kerkagenda' ),
					'add_new_item'  => __( 'Nieuwe spreker toevoegen', 'kerkagenda' ),
					'new_item_name' => __( 'Naam van de spreker', 'kerkagenda' ),
					'search_items'  => __( 'Sprekers zoeken', 'kerkagenda' ),
					'not_found'     => __( 'Geen sprekers gevonden.', 'kerkagenda' ),
					'back_to_items' => __( '&larr; Naar sprekers', 'kerkagenda' ),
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
}
