<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Vakantieperiodes waarin wekelijkse activiteiten kunnen stilliggen.
 */
final class Vakanties extends Inhoudstype {

	public const TYPE = 'bgds_vakantie';

	private const META = array(
		'begindatum' => '_bgds_begindatum',
		'einddatum'  => '_bgds_einddatum',
	);

	public function registreer(): void {
		register_post_type(
			self::TYPE,
			array(
				'labels'          => array(
					'name'               => __( 'Vakanties', 'baptistengemeente-de-schutse' ),
					'singular_name'      => __( 'Vakantie', 'baptistengemeente-de-schutse' ),
					'add_new'            => __( 'Nieuwe vakantie', 'baptistengemeente-de-schutse' ),
					'add_new_item'       => __( 'Nieuwe vakantie toevoegen', 'baptistengemeente-de-schutse' ),
					'edit_item'          => __( 'Vakantie bewerken', 'baptistengemeente-de-schutse' ),
					'new_item'           => __( 'Nieuwe vakantie', 'baptistengemeente-de-schutse' ),
					'search_items'       => __( 'Vakanties zoeken', 'baptistengemeente-de-schutse' ),
					'not_found'          => __( 'Geen vakanties gevonden.', 'baptistengemeente-de-schutse' ),
					'not_found_in_trash' => __( 'Geen vakanties in de prullenbak.', 'baptistengemeente-de-schutse' ),
					'all_items'          => __( 'Vakanties', 'baptistengemeente-de-schutse' ),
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
				'label'     => __( 'Eerste dag', 'baptistengemeente-de-schutse' ),
				'soort'     => 'date',
				'verplicht' => true,
			),
			'einddatum'  => array(
				'label'     => __( 'Laatste dag', 'baptistengemeente-de-schutse' ),
				'soort'     => 'date',
				'verplicht' => true,
				'uitleg'    => __( 'Deze dag hoort nog bij de vakantie.', 'baptistengemeente-de-schutse' ),
			),
		);
	}

	public function controleer( array $invoer ): array {
		$fouten = array();
		if ( ! Tijd::is_datum( $invoer['begindatum'] ) || ! Tijd::is_datum( $invoer['einddatum'] ) ) {
			$fouten[] = __( 'Vul een geldige eerste en laatste dag in.', 'baptistengemeente-de-schutse' );
		} elseif ( $invoer['einddatum'] < $invoer['begindatum'] ) {
			$fouten[] = __( 'De laatste dag mag niet voor de eerste dag liggen.', 'baptistengemeente-de-schutse' );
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
		return __( 'Vakantie', 'baptistengemeente-de-schutse' );
	}

	protected function titelhint(): string {
		return __( 'Naam, bijvoorbeeld Kerstvakantie', 'baptistengemeente-de-schutse' );
	}

	protected function kolomlabels(): array {
		return array(
			'bgds_start' => __( 'Eerste dag', 'baptistengemeente-de-schutse' ),
			'bgds_einde' => __( 'Laatste dag', 'baptistengemeente-de-schutse' ),
		);
	}

	protected function kolomwaarde( string $kolom, int $post_id ): string {
		$dag = Tijd::lees( $this->waarde( $post_id, 'bgds_start' === $kolom ? 'begindatum' : 'einddatum' ) . ' 00:00' );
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

	/**
	 * Gepubliceerde vakanties die nog niet voorbij zijn, de eerste bovenaan.
	 *
	 * @return array<int,array{titel:string,van:\DateTimeImmutable,tot:\DateTimeImmutable}>
	 */
	public static function komend( int $aantal, ?\DateTimeImmutable $nu = null ): array {
		$ids       = get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => 'publish',
				'has_password'   => false,
				'posts_per_page' => $aantal,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery -- klein aantal vakanties.
					'start' => array(
						'key'     => self::META_START,
						'compare' => 'EXISTS',
					),
					'einde' => array(
						'key'     => self::META['einddatum'],
						'value'   => ( $nu ?? Tijd::nu() )->setTimezone( Tijd::zone() )->format( 'Y-m-d' ),
						'compare' => '>=',
					),
				),
				'orderby'        => array( 'start' => 'ASC' ),
			)
		);
		$vakanties = array();
		foreach ( self::laad( $ids ) as $id ) {
			$van = Tijd::lees( get_post_meta( $id, self::META['begindatum'], true ) . ' 00:00' );
			$tot = Tijd::lees( get_post_meta( $id, self::META['einddatum'], true ) . ' 00:00' );
			if ( $van && $tot ) {
				$vakanties[] = array(
					'titel' => wp_strip_all_tags( get_the_title( $id ) ),
					'van'   => $van,
					'tot'   => $tot,
				);
			}
		}
		return $vakanties;
	}
}
