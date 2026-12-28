<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Eén beheermenu "Kerkagenda" voor diensten, activiteiten, vakanties, sprekers, medewerking, locaties, reservekopie en instellingen.
 */
final class Beheermenu {

	/** Het menu van de diensten draagt de rest. */
	public const OUDER = 'edit.php?post_type=' . Diensten::TYPE;

	public static function start(): void {
		add_action( 'admin_menu', array( self::class, 'orden' ), 99 );
		add_filter( 'submenu_file', array( self::class, 'actief' ) );
	}

	/** Een nieuwe activiteit of vakantie heeft geen eigen menu-item; dan is de lijst het actieve onderdeel. */
	public static function actief( ?string $bestand ): ?string {
		foreach ( array( Activiteiten::TYPE, Vakanties::TYPE ) as $type ) {
			if ( 'post-new.php?post_type=' . $type === $bestand ) {
				return 'edit.php?post_type=' . $type;
			}
		}
		return $bestand;
	}

	/** Zet alles op volgorde; onderdelen van andere plug-ins blijven onderaan staan. */
	public static function orden(): void {
		global $submenu;
		if ( empty( $submenu[ self::OUDER ] ) ) {
			return;
		}
		$volgorde = array(
			self::OUDER,
			'post-new.php?post_type=' . Diensten::TYPE,
			Dienstimport::PAGINA,
			'edit.php?post_type=' . Activiteiten::TYPE,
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
