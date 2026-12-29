<?php
namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

/**
 * Vakantieperiodes waarin wekelijkse activiteiten kunnen stilliggen.
 */
final class Vakanties extends Inhoudstype {

	public const TYPE = 'kagenda_vakantie';

	private const META = array(
		'begindatum' => '_kagenda_begindatum',
		'einddatum'  => '_kagenda_einddatum',
	);

	public function registreer(): void {
		register_post_type(
			self::TYPE,
			array(
				'labels'          => array(
					'name'               => __( 'Vakanties', 'kerkagenda' ),
					'singular_name'      => __( 'Vakantie', 'kerkagenda' ),
					'add_new'            => __( 'Nieuwe vakantie', 'kerkagenda' ),
					'add_new_item'       => __( 'Nieuwe vakantie toevoegen', 'kerkagenda' ),
					'edit_item'          => __( 'Vakantie bewerken', 'kerkagenda' ),
					'new_item'           => __( 'Nieuwe vakantie', 'kerkagenda' ),
					'search_items'       => __( 'Vakanties zoeken', 'kerkagenda' ),
					'not_found'          => __( 'Geen vakanties gevonden.', 'kerkagenda' ),
					'not_found_in_trash' => __( 'Geen vakanties in de prullenbak.', 'kerkagenda' ),
					'all_items'          => __( 'Vakanties', 'kerkagenda' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => Beheermenu::OUDER,
				'show_in_rest'    => false,
				'supports'        => array( 'title' ),
				'capability_type' => 'page',
				'map_meta_cap'    => true,
				'rewrite'         => false,
			)
		);
	}

	protected function velden(): array {
		return array(
			'begindatum' => array(
				'label'     => __( 'Eerste dag', 'kerkagenda' ),
				'soort'     => 'date',
				'verplicht' => true,
			),
			'einddatum'  => array(
				'label'     => __( 'Laatste dag', 'kerkagenda' ),
				'soort'     => 'date',
				'verplicht' => true,
				'uitleg'    => __( 'Deze dag hoort nog bij de vakantie.', 'kerkagenda' ),
			),
		);
	}

	public function controleer( array $invoer ): array {
		$fouten = array();
		if ( ! Tijd::is_datum( $invoer['begindatum'] ) || ! Tijd::is_datum( $invoer['einddatum'] ) ) {
			$fouten[] = __( 'Vul een geldige eerste en laatste dag in.', 'kerkagenda' );
		} elseif ( $invoer['einddatum'] < $invoer['begindatum'] ) {
			$fouten[] = __( 'De laatste dag mag niet voor de eerste dag liggen.', 'kerkagenda' );
		}
		return array( $invoer, $fouten );
	}

	protected function bewaar( int $post_id, array $waarden ): void {
		foreach ( self::META as $veld => $sleutel ) {
			update_post_meta( $post_id, $sleutel, $waarden[ $veld ] );
		}
		update_post_meta( $post_id, self::META_START, $waarden['begindatum'] . ' 00:00' );
	}

	protected function waarde( int $post_id, string $veld ): string {
		return (string) get_post_meta( $post_id, self::META[ $veld ], true );
	}

	protected function standaardtitel(): string {
		return __( 'Vakantie', 'kerkagenda' );
	}

	protected function titelhint(): string {
		return __( 'Naam, bijvoorbeeld Kerstvakantie', 'kerkagenda' );
	}

	protected function kolomlabels(): array {
		return array(
			'kagenda_start' => __( 'Eerste dag', 'kerkagenda' ),
			'kagenda_einde' => __( 'Laatste dag', 'kerkagenda' ),
		);
	}

	protected function kolomwaarde( string $kolom, int $post_id ): string {
		$dag = Tijd::lees( $this->waarde( $post_id, 'kagenda_start' === $kolom ? 'begindatum' : 'einddatum' ) . ' 00:00' );
		return $dag ? Tijd::toon( $dag, 'D j M Y' ) : '';
	}

	/** @return array<int,array{0:string,1:string}> Eerste en laatste dag van elke gepubliceerde vakantie. */
	public static function periodes(): array {
		$ids      = get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
			)
		);
		$periodes = array();
		foreach ( self::laad( $ids ) as $id ) {
			$van = (string) get_post_meta( $id, self::META['begindatum'], true );
			$tot = (string) get_post_meta( $id, self::META['einddatum'], true );
			if ( Tijd::is_datum( $van ) && Tijd::is_datum( $tot ) ) {
				$periodes[] = array( $van, $tot );
			}
		}
		return $periodes;
	}
}
