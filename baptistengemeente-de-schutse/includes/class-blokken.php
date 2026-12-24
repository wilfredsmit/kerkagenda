<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Blokken voor diensten, en het gedeelde sjabloon voor detailpagina's.
 */
final class Blokken {

	public function start(): void {
		add_action( 'init', array( $this, 'registreer' ), 11 );
	}

	public function registreer(): void {
		wp_register_style( 'bgds-stijl', plugins_url( 'assets/stijl.css', BESTAND ), array(), VERSIE );
		wp_register_script(
			'bgds-video',
			plugins_url( 'assets/video.js', BESTAND ),
			array(),
			VERSIE,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);
		wp_register_script(
			'bgds-blokken',
			plugins_url( 'assets/blokken.js', BESTAND ),
			array( 'wp-blocks', 'wp-block-editor', 'wp-components', 'wp-element', 'wp-i18n', 'wp-server-side-render' ),
			VERSIE,
			true
		);

		$map = plugin_dir_path( BESTAND ) . 'blocks/';
		register_block_type( $map . 'eerstvolgende-dienst', array( 'render_callback' => array( $this, 'eerstvolgende_dienst' ) ) );
		register_block_type( $map . 'dienstenlijst', array( 'render_callback' => array( $this, 'dienstenlijst' ) ) );
		register_block_type( $map . 'dienst-details', array( 'render_callback' => array( $this, 'dienst_details' ) ) );

		self::sjabloon( Diensten::TYPE, __( 'Dienst', 'baptistengemeente-de-schutse' ), __( 'Toont één dienst met alle gegevens.', 'baptistengemeente-de-schutse' ), '<!-- wp:bgds/dienst-details {"align":"wide"} /-->' );
	}

	/**
	 * Registreert het sjabloon voor de detailpagina van een contenttype.
	 *
	 * Alleen voor blokthema's: een klassiek thema heeft geen blokken voor kop en voet, zie Detailpagina::sjabloon().
	 */
	public static function sjabloon( string $type, string $titel, string $omschrijving, string $inhoud ): void {
		if ( ! wp_is_block_theme() ) {
			return;
		}
		register_block_template(
			'baptistengemeente-de-schutse//single-' . $type,
			array(
				'title'       => $titel,
				'description' => $omschrijving,
				'content'     => '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->'
					. '<!-- wp:group {"tagName":"main","layout":{"type":"constrained"},"style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}}} -->'
					. '<main class="wp-block-group" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">'
					. $inhoud . '</main><!-- /wp:group -->'
					. '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->',
			)
		);
	}

	public function eerstvolgende_dienst(): string {
		$diensten = Diensten::zoek( true, 1 );
		$inhoud   = '<h2 class="bgds-dienst__kop">' . esc_html__( 'Eerstvolgende dienst', 'baptistengemeente-de-schutse' ) . '</h2>';
		if ( ! $diensten ) {
			$inhoud .= '<p>' . esc_html__( 'Er is nog geen volgende dienst bekend.', 'baptistengemeente-de-schutse' ) . '</p>';
		} else {
			$dienst  = $diensten[0];
			$inhoud .= sprintf( '<h3 class="bgds-dienst__titel"><a href="%1$s">%2$s</a></h3>', esc_url( $dienst['url'] ), esc_html( wp_strip_all_tags( $dienst['titel'] ) ) );
			$inhoud .= $this->dienst( $dienst );
		}
		return '<section ' . get_block_wrapper_attributes( array( 'class' => 'bgds-dienst' ) ) . '>' . $inhoud . '</section>';
	}

	/** @param array<string,mixed> $attributen */
	public function dienstenlijst( array $attributen ): string {
		$komend   = 'afgelopen' !== ( $attributen['periode'] ?? 'komend' );
		$aantal   = min( 50, max( 1, (int) ( $attributen['aantal'] ?? 10 ) ) );
		$diensten = Diensten::zoek( $komend, $aantal );
		if ( ! $diensten ) {
			$leeg = $komend ? __( 'Er zijn nog geen komende diensten bekend.', 'baptistengemeente-de-schutse' ) : __( 'Er zijn nog geen afgelopen diensten.', 'baptistengemeente-de-schutse' );
			return '<p ' . get_block_wrapper_attributes() . '>' . esc_html( $leeg ) . '</p>';
		}
		$items = '';
		foreach ( $diensten as $dienst ) {
			$regel  = $this->thema_en_spreker( $dienst );
			$items .= sprintf(
				'<li class="bgds-lijst__item"><span class="bgds-lijst__moment">%1$s</span><a href="%2$s">%3$s</a>%4$s</li>',
				$this->moment( $dienst ),
				esc_url( $dienst['url'] ),
				esc_html( wp_strip_all_tags( $dienst['titel'] ) ),
				'' !== $regel ? '<span class="bgds-lijst__extra">' . esc_html( $regel ) . '</span>' : ''
			);
		}
		return '<ul ' . get_block_wrapper_attributes( array( 'class' => 'bgds-lijst' ) ) . '>' . $items . '</ul>';
	}

	/** @param array<string,mixed> $attributen */
	public function dienst_details( array $attributen, string $inhoud, \WP_Block $blok ): string {
		$post_id = (int) ( $blok->context['postId'] ?? get_the_ID() );
		if ( Diensten::TYPE !== get_post_type( $post_id ) ) {
			return '';
		}
		$dienst = post_password_required( $post_id ) ? null : Diensten::gegevens( $post_id );
		if ( ! $dienst ) {
			return Detailpagina::html( $post_id );
		}

		$tekst = '';
		if ( '' !== $dienst['thema'] ) {
			/* translators: %s: thema van de dienst. */
			$tekst .= '<p><strong>' . esc_html( sprintf( __( 'Thema: %s', 'baptistengemeente-de-schutse' ), $dienst['thema'] ) ) . '</strong></p>';
		}
		$tekst .= wpautop( esc_html( $dienst['bijzonderheden'] ) );
		if ( $dienst['livestream'] ) {
			$tekst .= '<p>' . Detailpagina::knop( Instellingen::livestream(), __( 'Bekijk de dienst online', 'baptistengemeente-de-schutse' ) ) . '</p>';
		}
		if ( '' !== $dienst['video'] ) {
			/* translators: %s: naam van de dienst. */
			$tekst .= Video::html( $dienst['video'], sprintf( __( 'Video van %s', 'baptistengemeente-de-schutse' ), wp_strip_all_tags( $dienst['titel'] ) ) );
		}

		/* translators: 1: datum, 2: tijd. */
		$moment = sprintf( __( '%1$s, %2$s uur', 'baptistengemeente-de-schutse' ), Tijd::toon( $dienst['start'], 'l j F Y' ), Tijd::tijden( $dienst['start'], $dienst['einde'] ) );
		$zij    = '';
		if ( '' !== $dienst['spreker'] ) {
			$zij .= Detailpagina::gegeven( __( 'Spreker', 'baptistengemeente-de-schutse' ), esc_html( $dienst['spreker'] ) );
		}
		$zij .= Detailpagina::adres( '' !== $dienst['locatie'] ? $dienst['locatie'] : Instellingen::locatie() );
		return Detailpagina::html( $post_id, $moment, $tekst, $zij );
	}

	/** @param array<string,mixed> $dienst */
	private function dienst( array $dienst ): string {
		$html = '<p class="bgds-dienst__moment">' . $this->moment( $dienst ) . '</p>';

		$regel = $this->thema_en_spreker( $dienst );
		if ( '' !== $regel ) {
			$html .= '<p class="bgds-dienst__gegevensregel">' . esc_html( $regel ) . '</p>';
		}
		if ( '' !== $dienst['locatie'] ) {
			$html .= '<p class="bgds-dienst__locatie">' . esc_html( Diensten::elders( $dienst ) ) . '</p>';
		}
		if ( '' !== $dienst['bijzonderheden'] ) {
			$html .= '<p class="bgds-dienst__bijzonderheden">' . nl2br( esc_html( $dienst['bijzonderheden'] ) ) . '</p>';
		}
		if ( $dienst['livestream'] ) {
			$html .= sprintf(
				'<p class="bgds-dienst__livestream"><a href="%1$s" rel="noopener">%2$s</a></p>',
				esc_url( Instellingen::livestream() ),
				esc_html__( 'Bekijk de dienst online', 'baptistengemeente-de-schutse' )
			);
		}
		if ( '' !== $dienst['video'] ) {
			/* translators: %s: naam van de dienst. */
			$html .= Video::html( $dienst['video'], sprintf( __( 'Video van %s', 'baptistengemeente-de-schutse' ), wp_strip_all_tags( $dienst['titel'] ) ) );
		}
		return $html;
	}

	/**
	 * "Thema: Hoop - Spreker: ds. Jansen"; wat niet is ingevuld, blijft weg.
	 *
	 * @param array<string,mixed> $dienst
	 */
	private function thema_en_spreker( array $dienst ): string {
		$delen = array();
		if ( '' !== $dienst['thema'] ) {
			/* translators: %s: thema van de dienst. */
			$delen[] = sprintf( __( 'Thema: %s', 'baptistengemeente-de-schutse' ), $dienst['thema'] );
		}
		if ( '' !== $dienst['spreker'] ) {
			/* translators: %s: naam van de spreker. */
			$delen[] = sprintf( __( 'Spreker: %s', 'baptistengemeente-de-schutse' ), $dienst['spreker'] );
		}
		return implode( ' - ', $delen );
	}

	/** @param array<string,mixed> $dienst */
	private function moment( array $dienst ): string {
		return Tijd::moment( $dienst['start'], $dienst['heeft_eindtijd'] ? $dienst['einde'] : null );
	}
}
