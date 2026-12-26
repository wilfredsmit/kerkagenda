<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Eén beheermenu "Kerkagenda" voor diensten, activiteiten, vakanties, sprekers, medewerking, locaties, export en instellingen.
 */
final class Beheermenu {

	/** Het menu van de diensten draagt de rest. */
	public const OUDER = 'edit.php?post_type=' . Diensten::TYPE;

	public static function start(): void {
		add_action( 'admin_menu', array( self::class, 'orden' ), 99 );
	}

	/** Zet alles op volgorde; onderdelen van andere plug-ins blijven onderaan staan. */
	public static function orden(): void {
		global $submenu;
		if ( empty( $submenu[ self::OUDER ] ) ) {
			return;
		}
		add_submenu_page(
			self::OUDER,
			__( 'Nieuwe activiteit', 'baptistengemeente-de-schutse' ),
			__( 'Nieuwe activiteit', 'baptistengemeente-de-schutse' ),
			get_post_type_object( Activiteiten::TYPE )->cap->create_posts,
			'post-new.php?post_type=' . Activiteiten::TYPE
		);
		$volgorde = array(
			self::OUDER,
			'post-new.php?post_type=' . Diensten::TYPE,
			Dienstimport::PAGINA,
			'edit.php?post_type=' . Activiteiten::TYPE,
			'post-new.php?post_type=' . Activiteiten::TYPE,
			'edit.php?post_type=' . Vakanties::TYPE,
			'edit-tags.php?taxonomy=' . Sprekers::TAXONOMIE . '&amp;post_type=' . Diensten::TYPE,
			'edit-tags.php?taxonomy=' . Medewerking::TAXONOMIE . '&amp;post_type=' . Diensten::TYPE,
			'edit-tags.php?taxonomy=' . Locaties::TAXONOMIE . '&amp;post_type=' . Diensten::TYPE,
			Reservekopiescherm::PAGINA,
			Instellingen::PAGINA,
		);
		$plek     = static function ( array $item ) use ( $volgorde ): int {
			$index = array_search( $item[2], $volgorde, true );
			return false === $index ? count( $volgorde ) : $index;
		};
		$items    = array_values( $submenu[ self::OUDER ] );
		usort( $items, static fn( array $a, array $b ): int => $plek( $a ) <=> $plek( $b ) );
		foreach ( $items as &$item ) {
			if ( $volgorde[1] === $item[2] ) {
				$item[0] = __( 'Nieuwe dienst', 'baptistengemeente-de-schutse' );
			}
		}
		unset( $item );
		$submenu[ self::OUDER ] = $items; // phpcs:ignore WordPress.WP.GlobalVariablesOverride -- alleen de volgorde van het eigen menu.
	}
}
