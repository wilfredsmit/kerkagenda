<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Lijst met sprekers, zodat een naam overal gelijk wordt geschreven.
 */
final class Sprekers {

	public const TAXONOMIE = 'bgds_spreker';

	public static function start(): void {
		add_action( 'init', array( self::class, 'registreer' ), 9 );
	}

	public static function registreer(): void {
		register_taxonomy(
			self::TAXONOMIE,
			array(),
			array(
				'labels'            => array(
					'name'          => __( 'Sprekers', 'baptistengemeente-de-schutse' ),
					'singular_name' => __( 'Spreker', 'baptistengemeente-de-schutse' ),
					'menu_name'     => __( 'Sprekers', 'baptistengemeente-de-schutse' ),
					'all_items'     => __( 'Alle sprekers', 'baptistengemeente-de-schutse' ),
					'edit_item'     => __( 'Spreker bewerken', 'baptistengemeente-de-schutse' ),
					'update_item'   => __( 'Spreker bijwerken', 'baptistengemeente-de-schutse' ),
					'add_new_item'  => __( 'Nieuwe spreker toevoegen', 'baptistengemeente-de-schutse' ),
					'new_item_name' => __( 'Naam van de spreker', 'baptistengemeente-de-schutse' ),
					'search_items'  => __( 'Sprekers zoeken', 'baptistengemeente-de-schutse' ),
					'not_found'     => __( 'Geen sprekers gevonden.', 'baptistengemeente-de-schutse' ),
					'back_to_items' => __( '&larr; Naar sprekers', 'baptistengemeente-de-schutse' ),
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
