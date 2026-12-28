<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Namen in de lijsten met sprekers, medewerking en locaties beheren.
 *
 * De slug gaat vanzelf en de velden die niets doen, zijn weg. Een naam die nog in gebruik is, kan niet weg: die zou ongemerkt van alle diensten of activiteiten verdwijnen.
 */
final class Lijstbeheer {

	public static function start(): void {
		add_filter( 'map_meta_cap', array( self::class, 'bescherm' ), 10, 4 );
		add_filter( 'wp_update_term_data', array( self::class, 'slug' ), 10, 3 );
		foreach ( Lijstafbeelding::lijsten() as $lijst ) {
			add_action( 'delete_' . $lijst, array( Cache::class, 'instelling' ), 10, 0 );
			add_action( $lijst . '_add_form_fields', array( self::class, 'verberg_velden' ), 10, 0 );
			add_action( $lijst . '_edit_form_fields', array( self::class, 'verberg_velden' ), 10, 0 );
			add_filter( 'manage_edit-' . $lijst . '_columns', array( self::class, 'kolommen' ) );
			add_action( 'after-' . $lijst . '-table', array( self::class, 'uitleg' ), 10, 0 );
		}
	}

	/**
	 * Laat de slug meelopen met de naam. Bij een nieuwe naam doet WordPress dat zelf, bij wijzigen niet.
	 * Anders komt een nieuwe naam die op de oude lijkt, bij de verkeerde terecht: WordPress zoekt ook op slug.
	 *
	 * @param array<string,mixed> $data
	 * @return array<string,mixed>
	 */
	public static function slug( array $data, int $term_id, string $taxonomie ): array {
		$slug = in_array( $taxonomie, Lijstafbeelding::lijsten(), true ) ? sanitize_title( $data['name'] ) : '';
		if ( '' === $slug ) {
			return $data;
		}
		$zelfde = get_term_by( 'slug', $slug, $taxonomie );
		if ( $zelfde && $zelfde->term_id !== $term_id ) {
			// Bezet: een nummer erachter. Heeft deze naam dat al, dan blijft het zo.
			$term = get_term( $term_id, $taxonomie );
			$slug = preg_match( '/^' . preg_quote( $slug, '/' ) . '-\d+$/D', $term->slug ) ? $term->slug : wp_unique_term_slug( $slug, $term );
		}
		$data['slug'] = $slug;
		return $data;
	}

	/** "Slug" en "Beschrijving" van WordPress doen hier niets. Geldt ook voor Snel bewerken in de lijst. */
	public static function verberg_velden(): void {
		echo '<style>.term-slug-wrap,.term-description-wrap,.inline-edit-row label:has(input[name="slug"]){display:none}</style>';
	}

	/** @param array<string,string> $kolommen */
	public static function kolommen( array $kolommen ): array {
		return array_diff_key( $kolommen, array_flip( array( 'slug', 'description' ) ) );
	}

	/**
	 * Zonder dit recht toont WordPress geen link of vinkje om te verwijderen.
	 *
	 * @param string[]         $rechten
	 * @param array<int,mixed> $args
	 * @return string[]
	 */
	public static function bescherm( array $rechten, string $recht, int $gebruiker, array $args ): array {
		if ( 'delete_term' === $recht && isset( $args[0] ) ) {
			$term = get_term( (int) $args[0] );
			if ( $term instanceof \WP_Term && in_array( $term->taxonomy, Lijstafbeelding::lijsten(), true ) && self::gebruikt_bij( $term->term_id, $term->taxonomy ) ) {
				$rechten[] = 'do_not_allow';
			}
		}
		return $rechten;
	}

	/** Ook concepten en items in de prullenbak. @return int[] */
	public static function gebruikt_bij( int $term_id, string $lijst ): array {
		$ids = get_objects_in_term( $term_id, $lijst );
		return is_array( $ids ) ? array_map( 'intval', $ids ) : array();
	}

	public static function uitleg(): void {
		echo '<p class="description">' . esc_html__( 'Een naam die nog bij een dienst of activiteit staat, kun je niet verwijderen. Concepten en de prullenbak tellen mee. Kies daar eerst een andere naam, of maak het veld leeg.', 'baptistengemeente-de-schutse' ) . '</p>';
	}
}
