<?php
namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

/**
 * Tekst waarin alleen vet en cursief mag. In de database staat gewone tekst met hooguit <strong> en <em>.
 */
final class Opmaak {

	/** Alleen vet en cursief blijven over, zonder attributen; alle andere HTML verdwijnt. */
	public static function schoon( string $tekst ): string {
		// Even vervangen door tekens die WordPress laat staan, zodat de gewone opschoning al het andere weghaalt.
		$tekst = (string) preg_replace_callback(
			'#<(/?)(strong|b|em|i)(?:\s[^<>]*)?>#i',
			static fn( array $t ): string => "\x01" . $t[1] . ( in_array( strtolower( $t[2] ), array( 'strong', 'b' ), true ) ? 'strong' : 'em' ) . "\x02",
			$tekst
		);
		$tekst = str_replace( array( "\x01", "\x02" ), array( '<', '>' ), sanitize_textarea_field( $tekst ) );
		return '' === trim( self::kaal( $tekst ) ) ? '' : $tekst;
	}

	/** Zonder opmaak, bijvoorbeeld voor een agenda-app. */
	public static function kaal( string $tekst ): string {
		return str_replace( array( '<strong>', '</strong>', '<em>', '</em>' ), '', $tekst );
	}

	/** Veilige HTML: alles ge-escaped, behalve vet en cursief. Wat niet is afgesloten, wordt dat hier. */
	public static function html( string $tekst ): string {
		$delen = preg_split( '#(&lt;/?(?:strong|em)&gt;|\R\h*\R)#u', esc_html( $tekst ), -1, PREG_SPLIT_DELIM_CAPTURE );
		$html  = '';
		$open  = array();
		$begin = static fn( array $namen ): string => implode( '', array_map( static fn( string $n ): string => "<$n>", $namen ) );
		$einde = static fn( array $namen ): string => implode( '', array_map( static fn( string $n ): string => "</$n>", array_reverse( $namen ) ) );
		foreach ( is_array( $delen ) ? $delen : array() as $nr => $deel ) {
			if ( 0 === $nr % 2 ) {
				$html .= $deel;
				continue;
			}
			if ( ! str_starts_with( $deel, '&lt;' ) ) {
				$html .= $einde( $open ) . $deel . $begin( $open ); // Opmaak mag niet over een alinea heen lopen.
				continue;
			}
			$naam = str_contains( $deel, 'strong' ) ? 'strong' : 'em';
			$plek = array_search( $naam, $open, true );
			if ( ! str_starts_with( $deel, '&lt;/' ) ) {
				if ( false === $plek ) {
					$open[] = $naam;
					$html  .= "<$naam>";
				}
			} elseif ( false !== $plek ) {
				$binnen = array_slice( $open, $plek + 1 );
				$html  .= $einde( $binnen ) . "</$naam>" . $begin( $binnen );
				$open   = array_merge( array_slice( $open, 0, $plek ), $binnen );
			}
		}
		return $html . $einde( $open );
	}

	/** Knoppen voor vet en cursief boven een tekstvak in het beheer. */
	public static function knoppen( string $id ): void {
		wp_enqueue_style( 'editor-buttons' );
		wp_enqueue_script( 'quicktags' );
		wp_add_inline_script( 'quicktags', 'quicktags(' . wp_json_encode( array( 'id' => $id, 'buttons' => 'strong,em' ) ) . ');' );
	}
}
