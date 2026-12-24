<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Shortcodes: dezelfde onderdelen als de blokken, voor plekken waar je alleen tekst kunt invoeren.
 */
final class Codes {

	/** Code => blok, met de instellingen die in de code mogen staan en hun standaard. */
	private const CODES = array(
		'bgds_agenda'               => array( 'bgds/agenda', array() ),
		'bgds_diensten'             => array(
			'bgds/dienstenlijst',
			array(
				'periode' => 'komend',
				'aantal'  => 10,
			),
		),
		'bgds_eerstvolgende_dienst' => array( 'bgds/eerstvolgende-dienst', array() ),
		'bgds_abonneren'            => array(
			'bgds/abonneren',
			array(
				'feed'       => 'alles',
				'uitlijning' => 'links',
			),
		),
	);

	public static function start(): void {
		foreach ( array_keys( self::CODES ) as $code ) {
			add_shortcode( $code, array( self::class, 'toon' ) );
		}
		add_shortcode( 'bgds_details', array( self::class, 'details' ) );
		add_action( 'post_submitbox_misc_actions', array( self::class, 'code_bij_item' ) );
	}

	/**
	 * Laat WordPress het blok maken, zodat controle, opmaak en scripts gelijk zijn.
	 *
	 * @param array<string,string>|string $instellingen
	 */
	public static function toon( array|string $instellingen, ?string $inhoud, string $code ): string {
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
	public static function details( array|string $instellingen ): string {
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
				return '<p>' . esc_html__( 'Er is nog geen volgende dienst bekend.', 'baptistengemeente-de-schutse' ) . '</p>';
			}
		} else {
			$id = ctype_digit( $keuze['id'] ) ? (int) $keuze['id'] : 0;
		}
		$post = $id ? get_post( $id ) : null;
		$blok = array(
			Diensten::TYPE     => 'bgds/dienst-details',
			Activiteiten::TYPE => 'bgds/activiteit-details',
		)[ $post->post_type ?? '' ] ?? null;
		// Een code mag nooit iets tonen dat zelf niet openbaar is.
		if ( ! $blok || 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return current_user_can( 'edit_pages' )
				? '<p><em>' . esc_html__( 'Alleen zichtbaar voor redacteuren: het nummer in deze code hoort niet bij een gepubliceerde dienst of activiteit.', 'baptistengemeente-de-schutse' ) . '</em></p>'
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
			echo '<div class="misc-pub-section">' . esc_html__( 'Code voor op een pagina:', 'baptistengemeente-de-schutse' ) . '<br><code style="user-select:all">[bgds_details id="' . (int) $post->ID . '"]</code></div>';
		}
	}

	/** Uitleg op de instellingenpagina. */
	public static function uitleg(): void {
		$codes = array(
			'[bgds_agenda]'                                 => __( 'Agenda per maand', 'baptistengemeente-de-schutse' ),
			'[bgds_eerstvolgende_dienst]'                   => __( 'Eerstvolgende dienst', 'baptistengemeente-de-schutse' ),
			'[bgds_diensten]'                               => __( 'De komende 10 diensten', 'baptistengemeente-de-schutse' ),
			'[bgds_diensten periode="afgelopen" aantal="5"]' => __( 'De laatste 5 diensten', 'baptistengemeente-de-schutse' ),
			'[bgds_details]'                                => __( 'Alle gegevens van de eerstvolgende dienst, met afbeelding, spreker en locatie. Gaat na afloop vanzelf over op de volgende dienst.', 'baptistengemeente-de-schutse' ),
			'[bgds_details id="123"]'                       => __( 'Hetzelfde voor één vaste dienst of activiteit. De juiste code staat bij het bewerken daarvan in het vak Publiceren.', 'baptistengemeente-de-schutse' ),
			'[bgds_details breedte="breed"]'                => __( 'Breder dan de tekst eromheen, als het thema dat ondersteunt. Kan ook samen met een nummer.', 'baptistengemeente-de-schutse' ),
			'[bgds_abonneren]'                              => __( 'Kleine knop om te abonneren op de hele agenda', 'baptistengemeente-de-schutse' ),
			'[bgds_abonneren feed="diensten"]'              => __( 'Dezelfde knop voor alleen diensten; met feed="agenda" voor alleen activiteiten. Zet je de codes direct onder elkaar, dan staan de knoppen naast elkaar.', 'baptistengemeente-de-schutse' ),
			'[bgds_abonneren uitlijning="midden"]'          => __( 'Knop in het midden; ook links of rechts. Bij knoppen naast elkaar is het genoeg om dit in één code te zetten.', 'baptistengemeente-de-schutse' ),
		);
		echo '<h2>' . esc_html__( 'Op een pagina zetten', 'baptistengemeente-de-schutse' ) . '</h2><p>' . esc_html__( 'Gebruik in de editor bij voorkeur de blokken met dezelfde naam. Of plak een van deze codes op een pagina, in een bericht of in een widget.', 'baptistengemeente-de-schutse' ) . '</p><table class="widefat striped" style="max-width:60rem"><tbody>';
		foreach ( $codes as $code => $tekst ) {
			echo '<tr><td><code>' . esc_html( $code ) . '</code></td><td>' . esc_html( $tekst ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
}
