<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Blokken voor diensten: eerstvolgende dienst, lijst en de gegevens op de detailpagina.
 */
final class Dienstblokken {

	public function start(): void {
		add_action( 'init', array( $this, 'registreer' ), 11 );
	}

	public function registreer(): void {
		Blokken::voeg_toe(
			'diensten',
			array(
				'eerstvolgende-dienst' => array( $this, 'eerstvolgende_dienst' ),
				'dienstenlijst'        => array( $this, 'dienstenlijst' ),
				'dienst-details'       => array( $this, 'dienst_details' ),
			)
		);
		Blokken::sjabloon( Diensten::TYPE, __( 'Dienst', 'baptistengemeente-de-schutse' ), __( 'Toont één dienst met alle gegevens.', 'baptistengemeente-de-schutse' ), '<!-- wp:bgds/dienst-details {"align":"wide"} /-->' );
	}

	/** @param array<string,mixed> $attributen */
	public function eerstvolgende_dienst( array $attributen = array() ): string {
		$diensten = Diensten::zoek( true, 1 );
		if ( $diensten && 'kaart' === ( $attributen['weergave'] ?? '' ) ) {
			return '<div ' . get_block_wrapper_attributes( array( 'class' => 'bgds-eerstvolgende' ) ) . '>' . ( new Agendablokken() )->dienstkaarten( $diensten ) . '</div>';
		}
		$inhoud   = '<h2 class="bgds-dienst__kop">' . esc_html__( 'Eerstvolgende dienst', 'baptistengemeente-de-schutse' ) . '</h2>';
		if ( ! $diensten ) {
			$inhoud .= '<p>' . esc_html__( 'Er is nog geen volgende dienst bekend.', 'baptistengemeente-de-schutse' ) . '</p>';
		} else {
			Lichtbak::laad();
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
		// De editor kan "&" in een code als "&amp;" bewaren.
		$spreker  = is_string( $attributen['spreker'] ?? '' ) ? trim( html_entity_decode( $attributen['spreker'] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) : '';
		$diensten = Diensten::zoek( $komend, $aantal, null, $spreker );
		$kaart    = 'kaart' === ( $attributen['weergave'] ?? '' );
		$leeg     = '';
		if ( ! $diensten ) {
			$leeg = $komend ? __( 'Er zijn nog geen komende diensten bekend.', 'baptistengemeente-de-schutse' ) : __( 'Er zijn nog geen afgelopen diensten.', 'baptistengemeente-de-schutse' );
			if ( '' !== $spreker ) {
				/* translators: %s: naam van de spreker. */
				$leeg = sprintf( $komend ? __( 'Er zijn nog geen komende diensten van %s bekend.', 'baptistengemeente-de-schutse' ) : __( 'Er zijn nog geen afgelopen diensten van %s.', 'baptistengemeente-de-schutse' ), $spreker );
			}
			if ( ! $kaart ) {
				return '<p ' . get_block_wrapper_attributes() . '>' . esc_html( $leeg ) . '</p>';
			}
		}
		if ( $kaart ) {
			// Dezelfde opmaak als het overzicht van diensten en activiteiten.
			return '<div ' . get_block_wrapper_attributes( array( 'class' => 'bgds-overzicht' ) ) . '>' . ( new Agendablokken() )->dienstkaarten( $diensten, $leeg ) . '</div>';
		}
		Lichtbak::laad();
		$items = '';
		foreach ( $diensten as $dienst ) {
			$regel  = $this->thema_en_spreker( $dienst );
			$items .= sprintf(
				'<li class="bgds-lijst__item"><span class="bgds-lijst__moment">%1$s</span><a href="%2$s">%3$s</a>%4$s</li>',
				$this->moment( $dienst ),
				esc_url( $dienst['url'] ),
				esc_html( wp_strip_all_tags( $dienst['titel'] ) ),
				'' !== $regel ? '<span class="bgds-lijst__extra">' . $regel . '</span>' : ''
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
		$tekst .= wpautop( Opmaak::html( $dienst['bijzonderheden'] ) );
		if ( '' !== $dienst['video'] ) {
			/* translators: %s: naam van de dienst. */
			$tekst .= Video::html( $dienst['video'], sprintf( __( 'Video van %s', 'baptistengemeente-de-schutse' ), wp_strip_all_tags( $dienst['titel'] ) ) );
		}

		/* translators: 1: datum, 2: tijd. */
		$moment = sprintf( __( '%1$s, %2$s uur', 'baptistengemeente-de-schutse' ), Tijd::toon( $dienst['start'], 'l j F Y' ), Tijd::tijden( $dienst['start'], $dienst['einde'] ) );
		$zij    = '';
		if ( '' !== $dienst['spreker'] ) {
			$zij .= Detailpagina::gegeven( __( 'Spreker', 'baptistengemeente-de-schutse' ), esc_html( $dienst['spreker'] ) . Lijstafbeelding::html( $post_id, Sprekers::TAXONOMIE ), 'spreker' );
		}
		if ( '' !== $dienst['medewerking'] ) {
			$zij .= Detailpagina::gegeven( __( 'Medewerking', 'baptistengemeente-de-schutse' ), esc_html( $dienst['medewerking'] ) . Lijstafbeelding::html( $post_id, Medewerking::TAXONOMIE ), 'medewerking' );
		}
		$zij .= Detailpagina::adres( '' !== $dienst['locatie'] ? $dienst['locatie'] : Algemeentab::locatie(), Lijstafbeelding::html( $post_id, Locaties::TAXONOMIE ) );
		$knop = $dienst['livestream'] && '' !== Dienstentab::livestream()
			? Detailpagina::knop( Dienstentab::livestream(), __( 'Bekijk de dienst online', 'baptistengemeente-de-schutse' ), 'live' )
			: '';
		return Detailpagina::html( $post_id, $moment, $tekst, $zij, $knop );
	}

	/** @param array<string,mixed> $dienst */
	private function dienst( array $dienst ): string {
		$html = '<p class="bgds-dienst__moment">' . $this->moment( $dienst ) . '</p>';

		$regel = $this->thema_en_spreker( $dienst );
		if ( '' !== $regel ) {
			$html .= '<p class="bgds-dienst__gegevensregel">' . $regel . '</p>';
		}
		if ( '' !== $dienst['medewerking'] ) {
			$html .= '<p class="bgds-dienst__medewerking">' . Icoon::html( 'medewerking' ) . esc_html( Diensten::met( $dienst ) ) . '</p>';
		}
		if ( '' !== $dienst['locatie'] ) {
			$html .= '<p class="bgds-dienst__locatie">' . Icoon::html( 'locatie' ) . esc_html( Diensten::elders( $dienst ) ) . '</p>';
		}
		if ( '' !== $dienst['bijzonderheden'] ) {
			$html .= '<p class="bgds-dienst__bijzonderheden">' . nl2br( Opmaak::html( $dienst['bijzonderheden'] ) ) . '</p>';
		}
		if ( $dienst['livestream'] ) {
			$html .= sprintf(
				'<p class="bgds-dienst__livestream"><a href="%1$s" rel="noopener">%2$s</a></p>',
				esc_url( Dienstentab::livestream() ),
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
	 * "Thema: Hoop - Spreker: ds. Jansen", ge-escaped; wat niet is ingevuld, blijft weg.
	 *
	 * @param array<string,mixed> $dienst
	 */
	private function thema_en_spreker( array $dienst ): string {
		$delen = array();
		if ( '' !== $dienst['thema'] ) {
			/* translators: %s: thema van de dienst. */
			$delen[] = esc_html( sprintf( __( 'Thema: %s', 'baptistengemeente-de-schutse' ), $dienst['thema'] ) );
		}
		if ( '' !== $dienst['spreker'] ) {
			/* translators: %s: naam van de spreker. */
			$delen[] = Icoon::html( 'spreker' ) . esc_html( sprintf( __( 'Spreker: %s', 'baptistengemeente-de-schutse' ), $dienst['spreker'] ) );
		}
		return implode( ' - ', $delen );
	}

	/** @param array<string,mixed> $dienst */
	private function moment( array $dienst ): string {
		return Tijd::moment( $dienst['start'], $dienst['heeft_eindtijd'] ? $dienst['einde'] : null );
	}
}
