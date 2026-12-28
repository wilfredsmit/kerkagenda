<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Blokken voor activiteiten: de lijst en de gegevens op de detailpagina.
 */
final class Activiteitblokken {

	public function start(): void {
		add_action( 'init', array( $this, 'registreer' ), 11 );
	}

	public function registreer(): void {
		Blokken::voeg_toe(
			'activiteiten',
			array(
				'activiteitenlijst'  => array( $this, 'lijst' ),
				'activiteit-details' => array( $this, 'details' ),
			)
		);
		Blokken::sjabloon( Activiteiten::TYPE, __( 'Activiteit', 'baptistengemeente-de-schutse' ), __( 'Toont één activiteit met de eerstvolgende datum.', 'baptistengemeente-de-schutse' ), '<!-- wp:bgds/activiteit-details {"align":"wide"} /-->' );
	}

	/** De eerstvolgende keren van alle activiteiten samen. @param array<string,mixed> $attributen */
	public function lijst( array $attributen ): string {
		$nu       = Tijd::nu();
		$aantal   = min( 50, max( 1, (int) ( $attributen['aantal'] ?? 10 ) ) );
		$momenten = array_slice( Agenda::momenten( $nu, $nu->modify( '+1 year' ) ), 0, $aantal );
		if ( ! $momenten ) {
			return '<p ' . get_block_wrapper_attributes() . '>' . esc_html__( 'Er zijn nog geen komende activiteiten bekend.', 'baptistengemeente-de-schutse' ) . '</p>';
		}
		Lichtbak::laad();
		$items = '';
		foreach ( $momenten as $moment ) {
			$activiteit = $moment['activiteit'];
			$items     .= sprintf(
				'<li class="bgds-lijst__item%1$s"><span class="bgds-lijst__moment">%2$s</span><a href="%3$s">%4$s</a>%5$s%6$s</li>',
				'vervalt' === $moment['status'] ? ' is-vervallen' : '',
				Tijd::moment( $moment['start'], $moment['heeft_eindtijd'] ? $moment['einde'] : null ),
				esc_url( $activiteit['url'] ),
				esc_html( $activiteit['titel'] ),
				Agendablokken::status( $moment ),
				'' !== $activiteit['locatie'] ? '<span class="bgds-lijst__extra">' . Icoon::html( 'locatie' ) . esc_html( $activiteit['locatie'] ) . '</span>' : ''
			);
		}
		return '<ul ' . get_block_wrapper_attributes( array( 'class' => 'bgds-lijst' ) ) . '>' . $items . '</ul>';
	}

	/** @param array<string,mixed> $attributen */
	public function details( array $attributen, string $inhoud, \WP_Block $blok ): string {
		$post_id = (int) ( $blok->context['postId'] ?? get_the_ID() );
		if ( Activiteiten::TYPE !== get_post_type( $post_id ) ) {
			return '';
		}
		$activiteit = post_password_required( $post_id ) ? null : Activiteiten::gegevens( $post_id );
		if ( ! $activiteit ) {
			return Detailpagina::html( $post_id );
		}
		$extra = array();
		if ( $activiteit['wekelijks'] && '' !== $activiteit['einddatum'] ) {
			/* translators: %s: datum. */
			$extra[] = sprintf( __( 'Tot en met %s.', 'baptistengemeente-de-schutse' ), Tijd::toon( Tijd::lees( $activiteit['einddatum'] . ' 12:00' ), 'l j F Y' ) );
		}
		if ( $activiteit['wekelijks'] && $activiteit['vakantiestop'] ) {
			$extra[] = __( 'Gaat niet door in vakanties.', 'baptistengemeente-de-schutse' );
		}
		$zij = $extra ? Detailpagina::gegeven( __( 'Bijzonderheden', 'baptistengemeente-de-schutse' ), implode( '<br>', array_map( 'esc_html', $extra ) ) ) : '';
		$foto = Lijstafbeelding::html( $post_id, Locaties::TAXONOMIE );
		// Zonder adres is een locatie meestal een zaal in de kerk; daar heeft een kaart geen zin.
		$zij .= '' !== $activiteit['locatie'] && '' === $activiteit['adres']
			? Detailpagina::gegeven( __( 'Locatie', 'baptistengemeente-de-schutse' ), esc_html( $activiteit['locatie'] ) . $foto, 'locatie' )
			: Detailpagina::adres( '' !== $activiteit['locatie'] ? $activiteit['locatie'] . "\n" . $activiteit['adres'] : Algemeentab::locatie(), $foto );

		// Ook bij een eenmalige activiteit, want die kan vervallen of verplaatst zijn.
		if ( $activiteit['wekelijks'] || $activiteit['uitzonderingen'] ) {
			$nu       = Tijd::nu();
			$momenten = Agenda::momenten( $nu, $nu->modify( '+1 year' ), $post_id );
			// Liever de eerste keer die doorgaat dan een vervallen datum.
			$doorgaand = array_values( array_filter( $momenten, static fn( array $m ): bool => 'vervalt' !== $m['status'] ) );
			$volgende  = $doorgaand[0] ?? $momenten[0] ?? null;
			$zij      .= Detailpagina::gegeven( __( 'Eerstvolgende keer', 'baptistengemeente-de-schutse' ), $volgende ? $this->datum( $volgende ) : esc_html__( 'Er is geen volgende keer bekend.', 'baptistengemeente-de-schutse' ) );
		}
		return Detailpagina::html( $post_id, Activiteiten::ritme( $activiteit ), wpautop( esc_html( $activiteit['omschrijving'] ) ), $zij );
	}

	/** Eén datum op de detailpagina. @param array<string,mixed> $moment */
	private function datum( array $moment ): string {
		$status = Agendablokken::status( $moment );
		return '<span class="bgds-pagina__moment' . ( 'vervalt' === $moment['status'] ? ' is-vervallen' : '' ) . '">'
			. Detailpagina::moment( $moment['start'], $moment['heeft_eindtijd'] ? $moment['einde'] : null ) . '</span>'
			. ( '' !== $status ? '<br>' . $status : '' );
	}
}
