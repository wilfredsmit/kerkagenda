<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Leest diensten uit het kwartaalrooster in Word (.docx).
 *
 * Elke tabel heeft een rij "Datum" met per kolom een dienst. Alleen de rijen hieronder worden gelezen;
 * de namen van vrijwilligers in de andere rijen blijven bewust buiten beschouwing.
 */
final class Rooster {

	private const W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

	/** Grootste tekstinhoud die we uitpakken; een kwartaalrooster is ongeveer 0,3 MB. */
	private const MAX_XML = 20 * MB_IN_BYTES;

	private const DAGEN = array( 'zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag' );

	/**
	 * @return array{diensten:array<int,array<string,string>>,meldingen:string[]}
	 * @throws \RuntimeException Met een melding voor de redacteur.
	 */
	public static function lees( string $pad ): array {
		$xpath     = self::open( $pad );
		$diensten  = array();
		$meldingen = array();
		foreach ( $xpath->query( '//w:tbl' ) as $tabel ) {
			self::lees_tabel( self::rijen( $xpath, $tabel ), $diensten, $meldingen );
		}
		if ( ! $diensten ) {
			throw new \RuntimeException( esc_html__( 'In dit bestand staan geen diensten. Er moet een tabel in staan met een rij "Datum" en daarin datums als 03-01-2027.', 'baptistengemeente-de-schutse' ) );
		}
		usort( $diensten, static fn( array $a, array $b ): int => $a['datum'] <=> $b['datum'] );
		return array(
			'diensten'  => $diensten,
			'meldingen' => $meldingen,
		);
	}

	private static function open( string $pad ): \DOMXPath {
		if ( ! class_exists( \ZipArchive::class ) || ! class_exists( \DOMDocument::class ) ) {
			throw new \RuntimeException( esc_html__( 'De webhosting kan geen Word-bestanden lezen. Vraag de hostingpartij om de PHP-onderdelen "zip" en "dom" aan te zetten.', 'baptistengemeente-de-schutse' ) );
		}
		$fout = esc_html__( 'Dit is geen leesbaar Word-bestand. Sla het rooster in Word op als .docx, zonder wachtwoord.', 'baptistengemeente-de-schutse' );
		$zip  = new \ZipArchive();
		if ( true !== $zip->open( $pad, \ZipArchive::RDONLY ) ) {
			throw new \RuntimeException( $fout ); // phpcs:ignore WordPress.Security.EscapeOutput -- hierboven ge-escaped.
		}
		$info = $zip->statName( 'word/document.xml' );
		$xml  = $info && $info['size'] <= self::MAX_XML ? $zip->getFromName( 'word/document.xml', self::MAX_XML ) : false;
		$zip->close();

		// Word gebruikt nooit een DOCTYPE; weigeren voorkomt misbruik met entiteiten.
		$document = new \DOMDocument();
		$vorige   = libxml_use_internal_errors( true );
		$goed     = is_string( $xml ) && '' !== $xml && ! str_contains( $xml, '<!DOCTYPE' ) && $document->loadXML( $xml, LIBXML_NONET ) && ! $document->doctype;
		libxml_clear_errors();
		libxml_use_internal_errors( $vorige );
		if ( ! $goed ) {
			throw new \RuntimeException( $fout ); // phpcs:ignore WordPress.Security.EscapeOutput -- hierboven ge-escaped.
		}
		$xpath = new \DOMXPath( $document );
		$xpath->registerNamespace( 'w', self::W );
		return $xpath;
	}

	/**
	 * Rijen van een tabel; elke cel met de kolommen die hij beslaat, want cellen kunnen samengevoegd zijn.
	 *
	 * @return array<int,array<int,array{van:int,tot:int,regels:string[]}>>
	 */
	private static function rijen( \DOMXPath $xpath, \DOMNode $tabel ): array {
		$rijen = array();
		foreach ( $xpath->query( './w:tr | ./w:sdt/w:sdtContent/w:tr', $tabel ) as $tr ) {
			$kolom = (int) $xpath->evaluate( 'number(./w:trPr/w:gridBefore/@w:val)', $tr );
			$cellen = array();
			foreach ( $xpath->query( './w:tc | ./w:sdt/w:sdtContent/w:tc', $tr ) as $tc ) {
				$breed    = max( 1, (int) $xpath->evaluate( 'number(./w:tcPr/w:gridSpan/@w:val)', $tc ) );
				$cellen[] = array(
					'van'    => $kolom,
					'tot'    => $kolom + $breed,
					'regels' => self::regels( $xpath, $tc ),
				);
				$kolom   += $breed;
			}
			$rijen[] = $cellen;
		}
		return $rijen;
	}

	/** @return string[] De regels tekst in een cel, zonder lege regels. */
	private static function regels( \DOMXPath $xpath, \DOMNode $tc ): array {
		$tekst = '';
		foreach ( $xpath->query( './/w:p | .//w:r/w:t | .//w:r/w:br | .//w:r/w:tab | .//w:r/w:noBreakHyphen', $tc ) as $deel ) {
			$tekst .= match ( $deel->localName ) {
				't'             => $deel->textContent,
				'tab'           => ' ',
				'noBreakHyphen' => '-',
				default         => "\n",
			};
		}
		$regels = array_map( static fn( string $regel ): string => trim( (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', $regel ) ), explode( "\n", $tekst ) );
		return array_values( array_filter( $regels, static fn( string $regel ): bool => '' !== $regel ) );
	}

	/**
	 * @param array<int,array<int,array{van:int,tot:int,regels:string[]}>> $rijen
	 * @param array<int,array<string,string>>                             $diensten
	 * @param string[]                                                    $meldingen
	 */
	private static function lees_tabel( array $rijen, array &$diensten, array &$meldingen ): void {
		$datums = null;
		$per    = array();
		foreach ( $rijen as $rij ) {
			$label = mb_strtolower( implode( ' ', $rij[0]['regels'] ?? array() ) );
			if ( null === $datums ) {
				if ( 'datum' === rtrim( $label, ' :' ) ) {
					$datums = array_slice( $rij, 1 );
				}
				continue;
			}
			// "Video" staat in de tweede kolom, achter "MMT"; daarom alle cellen vóór de eerste datum.
			foreach ( $rij as $cel ) {
				if ( $datums && $cel['van'] < $datums[0]['van'] ) {
					$naam = rtrim( mb_strtolower( implode( ' ', $cel['regels'] ) ), ' :' );
					if ( in_array( $naam, array( 'voorganger', 'medewerking', 'video' ), true ) ) {
						$per[ $naam ] ??= $rij;
					}
				}
			}
		}
		if ( ! $datums ) {
			return;
		}
		if ( ! isset( $per['voorganger'] ) ) {
			$meldingen[] = __( 'In een van de tabellen ontbreekt de rij "Voorganger". Vul de sprekers zelf in.', 'baptistengemeente-de-schutse' );
		}
		foreach ( $datums as $kolom ) {
			if ( ! $kolom['regels'] ) {
				continue;
			}
			$tekst = implode( "\n", $kolom['regels'] );
			if ( ! preg_match( '/\b(?:(' . implode( '|', self::DAGEN ) . ')\s+)?(\d{1,2})\s?[-\/.]\s?(\d{1,2})\s?[-\/.]\s?(\d{4})\b/iu', $tekst, $d )
				|| ! checkdate( (int) $d[3], (int) $d[2], (int) $d[4] ) ) {
				/* translators: %s: tekst uit het rooster. */
				$meldingen[] = sprintf( __( 'Overgeslagen, want er staat geen geldige datum: "%s".', 'baptistengemeente-de-schutse' ), mb_substr( implode( ' ', $kolom['regels'] ), 0, 100 ) );
				continue;
			}
			$datum = sprintf( '%04d-%02d-%02d', $d[4], $d[3], $d[2] );
			$start = Tijd::lees( $datum . ' 12:00' );
			if ( '' !== $d[1] && self::DAGEN[ (int) $start->format( 'w' ) ] !== mb_strtolower( $d[1] ) ) {
				/* translators: 1: datum met dag uit het rooster, 2: juiste dag van de week. */
				$meldingen[] = sprintf( __( 'Controleer de datum "%1$s": dat is een %2$s.', 'baptistengemeente-de-schutse' ), $d[0], Tijd::toon( $start, 'l' ) );
			}
			$waarde     = static fn( string $naam ): string => self::waarde( $per[ $naam ] ?? array(), $kolom['van'] );
			$soort      = array_filter( array_map( static fn( string $regel ): string => trim( $regel, " ,;:-–" ), explode( "\n", str_replace( $d[0], "\n", $tekst ) ) ) );
			$diensten[] = array(
				'datum'       => $datum,
				'soort'       => implode( ', ', $soort ),
				'spreker'     => self::spreker( $waarde( 'voorganger' ) ),
				'medewerking' => self::leeg( $waarde( 'medewerking' ) ),
				// Een x bij Video betekent dat niemand de uitzending doet.
				'uitzending'  => 'x' === mb_strtolower( $waarde( 'video' ) ) ? '' : '1',
			);
		}
	}

	/** @param array<int,array{van:int,tot:int,regels:string[]}> $rij */
	private static function waarde( array $rij, int $kolom ): string {
		foreach ( $rij as $cel ) {
			if ( $cel['van'] <= $kolom && $kolom < $cel['tot'] ) {
				return implode( ' ', $cel['regels'] );
			}
		}
		return '';
	}

	/** In het rooster staat een x, streepje of vraagteken als er niemand is. */
	private static function leeg( string $waarde ): string {
		return preg_match( '/^[x?.\-–]+$/iu', $waarde ) ? '' : $waarde;
	}

	/** Zelfde schrijfwijze als bij Sprekers: "ds.Timo" wordt "ds. Timo", en een bekende naam houdt zijn hoofdletters. */
	private static function spreker( string $naam ): string {
		$naam = (string) preg_replace( '/^((?:ds|br|zr|dr|drs|prof)\.)(?=\S)/iu', '$1 ', self::leeg( $naam ) );
		foreach ( Sprekers::namen() as $bekend ) {
			$bekend = html_entity_decode( $bekend, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			if ( mb_strtolower( $bekend ) === mb_strtolower( $naam ) ) {
				return $bekend;
			}
		}
		return $naam;
	}
}
