<?php
namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

/**
 * Zet readme.txt om naar de tabbladen en de rechterkolom van het venster met details.
 *
 * Alle tekst wordt eerst geëscapet; alleen de opmaak die hier wordt toegevoegd is HTML.
 */
final class Leesmij {

	/** De tabbladen, in volgorde: naam bij WordPress => kop in readme.txt. */
	private const TABBLADEN = array(
		'description'  => 'Description',
		'installation' => 'Installation',
		'changelog'    => 'Changelog',
		'screenshots'  => 'Screenshots',
	);

	/** De tekst van de versie die nu is geïnstalleerd. */
	public static function eigen(): string {
		return (string) file_get_contents( plugin_dir_path( BESTAND ) . 'readme.txt' );
	}

	/**
	 * Vereiste versies voor de rechterkolom. Wat ontbreekt of geen versienummer is, blijft weg.
	 *
	 * @return array<string,string>
	 */
	public static function vereisten( string $tekst ): array {
		$uit = array();
		foreach ( array( 'requires' => 'Requires at least', 'tested' => 'Tested up to', 'requires_php' => 'Requires PHP' ) as $naam => $kop ) {
			if ( preg_match( "/^$kop:\h*(\d+(?:\.\d+){1,2})\h*\r?$/m", $tekst, $deel ) ) {
				$uit[ $naam ] = $deel[1];
			}
		}
		// Getest met 7.2 geldt ook voor 7.2.1; anders waarschuwt WordPress ten onrechte.
		$wp = get_bloginfo( 'version' );
		if ( isset( $uit['tested'] ) && str_starts_with( $wp, $uit['tested'] . '.' ) ) {
			$uit['tested'] = $wp;
		}
		return $uit;
	}

	/**
	 * De tabbladen als veilige HTML.
	 *
	 * @return array<string,string>
	 */
	public static function tabbladen( string $tekst ): array {
		$delen  = preg_split( '/^== (.+?) ==\h*\r?$/m', $tekst, -1, PREG_SPLIT_DELIM_CAPTURE ) ?: array();
		$inhoud = array();
		for ( $i = 1; $i + 1 < count( $delen ); $i += 2 ) {
			$inhoud[ $delen[ $i ] ] = $delen[ $i + 1 ];
		}
		$uit = array();
		foreach ( self::TABBLADEN as $naam => $kop ) {
			$html = 'screenshots' === $naam ? self::schermafbeeldingen( $inhoud[ $kop ] ?? '' ) : self::html( $inhoud[ $kop ] ?? '' );
			if ( '' !== $html ) {
				$uit[ $naam ] = $html;
			}
		}
		return $uit;
	}

	/** Koppen, lijsten, alinea's, links en codes. */
	public static function html( string $tekst ): string {
		$html   = '';
		$open   = '';
		$wissel = static function ( string $soort ) use ( &$html, &$open ): void {
			if ( $soort !== $open ) {
				$html .= ( $open ? "</$open>" : '' ) . ( $soort ? "<$soort>" : '' );
				$open  = $soort;
			}
		};
		foreach ( preg_split( '/\R/', $tekst ) ?: array() as $regel ) {
			$regel = trim( $regel );
			if ( '' === $regel ) {
				$wissel( '' );
			} elseif ( preg_match( '/^= (.+) =$/', $regel, $deel ) ) {
				$wissel( '' );
				$html .= '<h3>' . self::tekst( $deel[1] ) . '</h3>';
			} elseif ( preg_match( '/^(\*|\d+\.) (.+)$/', $regel, $deel ) ) {
				$wissel( '*' === $deel[1] ? 'ul' : 'ol' );
				$html .= '<li>' . self::tekst( $deel[2] ) . '</li>';
			} else {
				$html .= 'p' === $open ? '<br>' : '';
				$wissel( 'p' );
				$html .= self::tekst( $regel );
			}
		}
		$wissel( '' );
		return $html;
	}

	private static function tekst( string $regel ): string {
		$regel = make_clickable( esc_html( $regel ) );
		return (string) preg_replace( '/\[(?:kerkagenda|bgds)_[^\]<]*\]/', '<code>$0</code>', $regel );
	}

	/** Regel 1 hoort bij schermafbeelding-1.webp, enzovoort. Ze zitten in de plug-in, dus er wordt niets van een andere website geladen. */
	private static function schermafbeeldingen( string $tekst ): string {
		$html = '';
		preg_match_all( '/^(\d{1,2})\. (.+?)\h*\r?$/m', $tekst, $regels, PREG_SET_ORDER );
		foreach ( $regels as $regel ) {
			$pad = 'algemeen/beeld/schermafbeelding-' . (int) $regel[1] . '.webp';
			if ( is_file( plugin_dir_path( BESTAND ) . $pad ) ) {
				$adres = esc_url( plugins_url( $pad, BESTAND ) );
				$html .= '<li><a href="' . $adres . '"><img src="' . $adres . '" alt="' . esc_attr( $regel[2] ) . '"></a><p>' . esc_html( $regel[2] ) . '</p></li>';
			}
		}
		return $html ? "<ol>$html</ol>" : '';
	}
}
