<?php
namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

/**
 * Verwerkt de shortcodes; de uitleg voor redacteuren staat in Codestab. Het zijn dezelfde onderdelen als de blokken, voor plekken waar je alleen tekst kunt invoeren.
 */
final class Codes {

	/** Code => blok, met de instellingen die in de code mogen staan en hun standaard. */
	private const CODES = array(
		'kerkagenda_agenda'               => array( 'kagenda/agenda', array() ),
		'kerkagenda_overzicht'            => array( 'kagenda/overzicht', array( 'aantal' => 10 ) ),
		'kerkagenda_abonneren'            => array(
			'kagenda/abonneren',
			array(
				'feed'       => 'alles',
				'uitlijning' => 'links',
			),
		),
		'kerkagenda_diensten'             => array(
			'kagenda/dienstenlijst',
			array(
				'periode'  => 'komend',
				'aantal'   => 10,
				'spreker'  => '',
				'weergave' => 'lijst',
			),
		),
		'kerkagenda_eerstvolgende_dienst' => array( 'kagenda/eerstvolgende-dienst', array( 'weergave' => 'tekst' ) ),
		'kerkagenda_activiteiten'         => array( 'kagenda/activiteitenlijst', array( 'aantal' => 10 ) ),
	);

	/** Voor diensten én activiteiten, en daarom geen vast blok. */
	private const DETAILS = 'kerkagenda_details';

	public static function start(): void {
		foreach ( self::namen() as $code ) {
			add_shortcode( $code, array( self::class, 'voer_uit' ) );
		}
		add_action( 'post_submitbox_misc_actions', array( self::class, 'code_bij_item' ) );
	}

	/** @return string[] Alle codes. */
	private static function namen(): array {
		return array( ...array_keys( self::CODES ), self::DETAILS );
	}

	/** @param array<string,string>|string $instellingen */
	public static function voer_uit( array|string $instellingen, ?string $inhoud, string $code ): string {
		return self::DETAILS === $code ? self::details( $instellingen ) : self::toon( $instellingen, $code );
	}

	/**
	 * Laat WordPress het blok maken, zodat controle, opmaak en scripts gelijk zijn.
	 *
	 * @param array<string,string>|string $instellingen
	 */
	private static function toon( array|string $instellingen, string $code ): string {
		list( $blok, $standaard ) = self::CODES[ $code ];
		$attributen               = shortcode_atts( $standaard, (array) $instellingen );
		if ( isset( $attributen['aantal'] ) ) {
			$attributen['aantal'] = (int) $attributen['aantal'];
		}
		return render_block(
			array(
				'blockName'    => $blok,
				'attrs'        => $attributen,
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			)
		);
	}

	/**
	 * De detailpagina van één dienst of activiteit; zonder nummer de eerstvolgende dienst.
	 *
	 * @param array<string,string>|string $instellingen
	 */
	private static function details( array|string $instellingen ): string {
		$keuze = shortcode_atts(
			array(
				'id'      => '',
				'breedte' => 'normaal',
			),
			(array) $instellingen
		);
		if ( '' === $keuze['id'] ) {
			$id = Diensten::zoek( true, 1 )[0]['id'] ?? 0;
			if ( ! $id ) {
				return '<p>' . esc_html__( 'Er is nog geen volgende dienst bekend.', 'kerkagenda' ) . '</p>';
			}
		} else {
			$id = ctype_digit( $keuze['id'] ) ? (int) $keuze['id'] : 0;
		}
		$post = $id ? get_post( $id ) : null;
		$blok = array(
			Diensten::TYPE     => 'kagenda/dienst-details',
			Activiteiten::TYPE => 'kagenda/activiteit-details',
		)[ $post->post_type ?? '' ] ?? null;
		// Een code mag nooit iets tonen dat zelf niet openbaar is.
		if ( ! $blok || 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return current_user_can( 'edit_pages' )
				? '<p><em>' . esc_html__( 'Alleen zichtbaar voor redacteuren: het nummer in deze code hoort niet bij een gepubliceerde dienst of activiteit.', 'kerkagenda' ) . '</em></p>'
				: '';
		}
		$html = ( new \WP_Block(
			array(
				'blockName'    => $blok,
				'attrs'        => 'breed' === $keuze['breedte'] ? array( 'align' => 'wide' ) : array(),
				'innerBlocks'  => array(),
				'innerHTML'    => '',
				'innerContent' => array(),
			),
			array(
				'postId'   => $id,
				'postType' => $post->post_type,
			)
		) )->render();
		// De pagina heeft zelf al een hoofdtitel, dus alle koppen gaan een niveau omlaag.
		return strtr(
			$html,
			array(
				'<h1 '  => '<h2 ',
				'</h1>' => '</h2>',
				'<h2>'  => '<h3>',
				'</h2>' => '</h3>',
			)
		);
	}

	/** Toont in het vak Publiceren welke code bij deze dienst of activiteit hoort. */
	public static function code_bij_item( \WP_Post $post ): void {
		if ( 'auto-draft' !== $post->post_status && in_array( $post->post_type, array( Diensten::TYPE, Activiteiten::TYPE ), true ) ) {
			echo '<div class="misc-pub-section">' . esc_html__( 'Code voor op een pagina:', 'kerkagenda' ) . '<br><code style="user-select:all">[kerkagenda_details id="' . (int) $post->ID . '"]</code></div>';
		}
	}
}
