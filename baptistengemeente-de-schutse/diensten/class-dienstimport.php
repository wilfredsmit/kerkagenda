<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * De pagina Kerkagenda > Diensten importeren: rooster kiezen, controleren en dan pas diensten maken.
 *
 * Het bestand zelf wordt nergens bewaard; PHP gooit de upload na het verzoek weg.
 */
final class Dienstimport {

	public const PAGINA = 'bgds_import';

	private const RECHT       = 'publish_pages';
	private const MAX_BESTAND = 5 * MB_IN_BYTES;
	private const MAX_RIJEN   = 100;

	/** @var array<int,array<string,string>> Rijen op het controlescherm. */
	private array $rijen = array();

	/** @var string[] */
	private array $meldingen = array();

	/** @var string[] */
	private array $fouten = array();

	public function start(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
	}

	public function menu(): void {
		$scherm = add_submenu_page(
			Beheermenu::OUDER,
			__( 'Diensten importeren', 'baptistengemeente-de-schutse' ),
			__( 'Diensten importeren', 'baptistengemeente-de-schutse' ),
			self::RECHT,
			self::PAGINA,
			array( $this, 'pagina' )
		);
		if ( $scherm ) {
			add_action( 'load-' . $scherm, array( $this, 'verwerk' ) );
		}
	}

	public static function pagina_url(): string {
		return admin_url( Beheermenu::OUDER . '&page=' . self::PAGINA );
	}

	/** Vóór er iets getoond wordt, zodat we na het opslaan kunnen doorsturen. */
	public function verwerk(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'bestanden' ) );
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			return;
		}
		if ( ! current_user_can( self::RECHT ) ) {
			wp_die( esc_html__( 'Je mag geen diensten importeren.', 'baptistengemeente-de-schutse' ), 403 );
		}
		// Is het bestand groter dan de server toestaat, dan komt er een leeg formulier binnen, ook zonder nonce.
		if ( ! $_POST && ! $_FILES ) { // phpcs:ignore WordPress.Security.NonceVerification -- er is niets om te verwerken.
			$this->fouten[] = __( 'Het bestand is te groot.', 'baptistengemeente-de-schutse' );
			return;
		}
		check_admin_referer( self::PAGINA );
		if ( ! isset( $_POST['bgds_import'] ) ) {
			$this->lees_bestand( $_FILES['bgds_rooster'] ?? array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- gecontroleerd in lees_bestand().
			return;
		}
		$publiceer = isset( $_POST['bgds_publiceer'] );
		$aantallen = $this->importeer( wp_unslash( $_POST['bgds_import'] ), $publiceer ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- per veld gecontroleerd in importeer().
		if ( null !== $aantallen ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'gemaakt'      => $aantallen['gemaakt'],
						'bestond'      => $aantallen['bestond'],
						'gepubliceerd' => $publiceer ? 1 : 0,
					),
					self::pagina_url()
				)
			);
			exit;
		}
	}

	public function bestanden(): void {
		wp_enqueue_style( 'bgds-import', plugins_url( 'diensten/import.css', BESTAND ), array(), VERSIE );
		if ( $this->rijen ) {
			wp_enqueue_media();
			wp_enqueue_script( 'bgds-import', plugins_url( 'diensten/import.js', BESTAND ), array( 'media-editor', 'wp-i18n' ), VERSIE, true );
		}
	}

	private function lees_bestand( mixed $bestand ): void {
		$pad  = is_array( $bestand ) && is_string( $bestand['tmp_name'] ?? null ) ? $bestand['tmp_name'] : '';
		$fout = is_array( $bestand ) ? ( $bestand['error'] ?? UPLOAD_ERR_NO_FILE ) : UPLOAD_ERR_NO_FILE;
		if ( in_array( $fout, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) || ( UPLOAD_ERR_OK === $fout && (int) $bestand['size'] > self::MAX_BESTAND ) ) {
			$this->fouten[] = __( 'Het bestand is te groot.', 'baptistengemeente-de-schutse' );
		} elseif ( UPLOAD_ERR_OK !== $fout || ! is_uploaded_file( $pad ) ) {
			$this->fouten[] = __( 'Kies eerst een Word-bestand.', 'baptistengemeente-de-schutse' );
		} else {
			$this->lees( $pad );
		}
	}

	/** Zet de diensten uit het rooster klaar op het controlescherm. */
	public function lees( string $pad ): void {
		try {
			$rooster = Rooster::lees( $pad );
		} catch ( \RuntimeException $e ) {
			$this->fouten[] = html_entity_decode( $e->getMessage(), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			return;
		}
		$this->meldingen = $rooster['meldingen'];
		$vandaag         = Tijd::nu()->format( 'Y-m-d' );
		foreach ( array_slice( $rooster['diensten'], 0, self::MAX_RIJEN ) as $dienst ) {
			$zondag        = '0' === Tijd::lees( $dienst['datum'] . ' 12:00' )->format( 'w' );
			$this->rijen[] = array(
				// Voorbije en al ingevoerde diensten staan standaard uit.
				'mee'            => $dienst['datum'] >= $vandaag && ! Diensten::op_datum( $dienst['datum'] ) ? '1' : '',
				'datum'          => $dienst['datum'],
				// Het rooster noemt geen tijden. Door de week is de standaardtijd meestal fout; die vult de redacteur in.
				'begintijd'      => $zondag ? Dienstentab::begintijd() : '',
				'titel'          => '' !== $dienst['soort'] ? $dienst['soort'] : __( 'Dienst', 'baptistengemeente-de-schutse' ),
				'spreker'        => $dienst['spreker'],
				'medewerking'    => $dienst['medewerking'],
				'bijzonderheden' => '',
				'livestream'     => $dienst['uitzending'],
				'afbeelding'     => '',
			);
		}
	}

	/**
	 * Maakt de aangevinkte diensten, of geen enkele als er iets niet klopt.
	 *
	 * @return array{gemaakt:int,bestond:int}|null Null als er fouten zijn; het controlescherm komt dan terug.
	 */
	public function importeer( mixed $invoer, bool $publiceer ): ?array {
		$diensten    = new Diensten();
		$klaar       = array();
		$this->rijen = array();
		foreach ( array_slice( is_array( $invoer ) ? array_values( $invoer ) : array(), 0, self::MAX_RIJEN ) as $ruw ) {
			$rij = array();
			foreach ( array( 'mee', 'datum', 'begintijd', 'titel', 'spreker', 'medewerking', 'bijzonderheden', 'livestream', 'afbeelding' ) as $veld ) {
				$rij[ $veld ] = is_array( $ruw ) && is_string( $ruw[ $veld ] ?? null ) ? trim( 'bijzonderheden' === $veld ? Opmaak::schoon( $ruw[ $veld ] ) : sanitize_text_field( $ruw[ $veld ] ) ) : '';
			}
			$rij['mee']        = '1' === $rij['mee'] ? '1' : '';
			$rij['livestream'] = '1' === $rij['livestream'] ? '1' : '';
			$beeld             = $rij['afbeelding'];
			$rij['afbeelding'] = ctype_digit( $beeld ) && wp_attachment_is_image( (int) $beeld ) ? $beeld : '';
			if ( ! Tijd::is_datum( $rij['datum'] ) ) {
				continue; // De datum staat vast op het controlescherm; dit is geen gewone invoer.
			}
			$this->rijen[] = $rij;
			if ( '1' !== $rij['mee'] ) {
				continue;
			}
			list( $waarden, $fouten ) = $diensten->controleer( $rij + array_fill_keys( array( 'eindtijd', 'thema', 'locatie', 'video' ), '' ) );
			if ( $beeld !== $rij['afbeelding'] ) {
				$fouten[] = __( 'De gekozen afbeelding bestaat niet meer. Kies een andere.', 'baptistengemeente-de-schutse' );
			}
			foreach ( $fouten as $fout ) {
				$this->fouten[] = Tijd::toon( Tijd::lees( $rij['datum'] . ' 12:00' ), 'l j F' ) . ': ' . $fout;
			}
			$klaar[] = $waarden;
		}
		if ( ! $klaar ) {
			$this->fouten[] = __( 'Vink minstens één dienst aan.', 'baptistengemeente-de-schutse' );
		}
		if ( $this->fouten ) {
			return null;
		}
		$aantallen = array(
			'gemaakt' => 0,
			'bestond' => 0,
		);
		foreach ( $klaar as $waarden ) {
			// Ook bij dubbel klikken of opnieuw versturen komt dezelfde dienst er maar één keer in.
			$zelfde = array_filter( Diensten::op_datum( $waarden['datum'] ), static fn( array $d ): bool => $d['start']->format( 'H:i' ) === $waarden['begintijd'] );
			if ( $zelfde ) {
				++$aantallen['bestond'];
			} elseif ( $diensten->maak( $waarden['titel'], $waarden, $publiceer, (int) $waarden['afbeelding'] ) ) {
				++$aantallen['gemaakt'];
			}
		}
		return $aantallen;
	}

	public function pagina(): void {
		if ( ! current_user_can( self::RECHT ) ) {
			return;
		}
		echo '<div class="wrap"><h1>' . esc_html__( 'Diensten importeren', 'baptistengemeente-de-schutse' ) . '</h1>';
		$this->resultaat();
		self::melding( 'error', __( 'Er is nog niets geïmporteerd:', 'baptistengemeente-de-schutse' ), $this->fouten );
		self::melding( 'warning', __( 'Let op bij dit rooster:', 'baptistengemeente-de-schutse' ), $this->meldingen );
		if ( $this->rijen ) {
			$this->controlescherm();
		} else {
			$this->uploadscherm();
		}
		echo '</div>';
	}

	/** @param string[] $regels */
	private static function melding( string $soort, string $kop, array $regels ): void {
		if ( ! $regels ) {
			return;
		}
		echo '<div class="notice notice-' . esc_attr( $soort ) . '"><p><strong>' . esc_html( $kop ) . '</strong></p><ul class="ul-disc">';
		foreach ( $regels as $regel ) {
			echo '<li>' . esc_html( $regel ) . '</li>';
		}
		echo '</ul></div>';
	}

	private function resultaat(): void {
		// phpcs:disable WordPress.Security.NonceVerification -- alleen aantallen in een melding.
		if ( ! isset( $_GET['gemaakt'] ) || $this->rijen || $this->fouten ) {
			return;
		}
		$gemaakt = absint( $_GET['gemaakt'] );
		$bestond = absint( $_GET['bestond'] ?? 0 );
		$tekst   = empty( $_GET['gepubliceerd'] )
			/* translators: %d: aantal diensten. */
			? sprintf( _n( '%d dienst opgeslagen als concept; nog niet zichtbaar op de website.', '%d diensten opgeslagen als concept; nog niet zichtbaar op de website.', $gemaakt, 'baptistengemeente-de-schutse' ), $gemaakt )
			/* translators: %d: aantal diensten. */
			: sprintf( _n( '%d dienst gepubliceerd.', '%d diensten gepubliceerd.', $gemaakt, 'baptistengemeente-de-schutse' ), $gemaakt );
		// phpcs:enable
		if ( $bestond ) {
			/* translators: %d: aantal diensten. */
			$tekst .= ' ' . sprintf( _n( '%d dienst stond er al en is overgeslagen.', '%d diensten stonden er al en zijn overgeslagen.', $bestond, 'baptistengemeente-de-schutse' ), $bestond );
		}
		printf(
			'<div class="notice notice-success"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html( $tekst ),
			esc_url( admin_url( Beheermenu::OUDER ) ),
			esc_html__( 'Naar de diensten', 'baptistengemeente-de-schutse' )
		);
	}

	private function uploadscherm(): void {
		echo '<p>' . esc_html__( 'Kies het kwartaalrooster in Word. Daarna controleer je de diensten; er wordt nog niets opgeslagen.', 'baptistengemeente-de-schutse' ) . '</p>';
		echo '<form method="post" enctype="multipart/form-data" action="' . esc_url( self::pagina_url() ) . '">';
		wp_nonce_field( self::PAGINA );
		echo '<p><label for="bgds-rooster"><strong>' . esc_html__( 'Rooster (.docx)', 'baptistengemeente-de-schutse' ) . '</strong></label></p>'
			. '<p><input type="file" id="bgds-rooster" name="bgds_rooster" accept=".docx" required></p>';
		submit_button( __( 'Rooster lezen', 'baptistengemeente-de-schutse' ) );
		echo '</form>';
		echo '<p class="description">' . esc_html__( 'Overgenomen worden: datum, soort dienst, voorganger en medewerking. De namen van vrijwilligers en het bestand zelf worden niet bewaard.', 'baptistengemeente-de-schutse' ) . '</p>';
	}

	private function controlescherm(): void {
		echo '<p>' . esc_html__( 'Controleer de diensten en pas aan wat niet klopt. In het rooster staan geen tijden: vul die in bij diensten door de week. Alleen aangevinkte diensten worden toegevoegd.', 'baptistengemeente-de-schutse' ) . '</p>';
		echo '<form method="post" action="' . esc_url( self::pagina_url() ) . '">';
		wp_nonce_field( self::PAGINA );
		foreach ( array( 'sprekers' => Sprekers::namen(), 'medewerking' => Medewerking::namen() ) as $lijst => $namen ) {
			echo '<datalist id="bgds-import-' . esc_attr( $lijst ) . '">';
			foreach ( $namen as $naam ) {
				echo '<option value="' . esc_attr( $naam ) . '"></option>';
			}
			echo '</datalist>';
		}
		echo '<p><button type="button" class="button" id="bgds-import-allemaal">' . esc_html__( 'Eén afbeelding voor alle aangevinkte diensten', 'baptistengemeente-de-schutse' ) . '</button></p>';
		echo '<div class="bgds-import"><table class="widefat striped"><thead><tr>'
			. '<td class="check-column"><input type="checkbox" aria-label="' . esc_attr__( 'Alles aanvinken', 'baptistengemeente-de-schutse' ) . '"></td>';
		foreach ( array(
			__( 'Datum', 'baptistengemeente-de-schutse' ),
			__( 'Begintijd', 'baptistengemeente-de-schutse' ),
			__( 'Naam', 'baptistengemeente-de-schutse' ),
			__( 'Spreker', 'baptistengemeente-de-schutse' ),
			__( 'Medewerking', 'baptistengemeente-de-schutse' ),
			__( 'Bijzonderheden', 'baptistengemeente-de-schutse' ),
			__( 'Afbeelding', 'baptistengemeente-de-schutse' ),
			__( 'Online te bekijken', 'baptistengemeente-de-schutse' ),
		) as $kop ) {
			echo '<th scope="col">' . esc_html( $kop ) . '</th>';
		}
		echo '</tr></thead><tbody>';
		foreach ( $this->rijen as $nr => $rij ) {
			$this->rij( $nr, $rij );
		}
		echo '</tbody></table></div><p class="submit">';
		submit_button( __( 'Opslaan als concept', 'baptistengemeente-de-schutse' ), 'primary', 'bgds_concept', false );
		echo ' ';
		submit_button( __( 'Meteen publiceren', 'baptistengemeente-de-schutse' ), 'secondary', 'bgds_publiceer', false );
		echo ' <a class="button-link" href="' . esc_url( self::pagina_url() ) . '">' . esc_html__( 'Annuleren', 'baptistengemeente-de-schutse' ) . '</a></p></form>';
	}

	/** @param array<string,string> $rij */
	private function rij( int $nr, array $rij ): void {
		$datum = Tijd::toon( Tijd::lees( $rij['datum'] . ' 12:00' ), 'D j M Y' );
		$naam  = "bgds_import[$nr]";
		$veld  = static function ( string $sleutel, string $soort, string $label, string $extra = '' ) use ( $naam, $rij, $datum ): string {
			return sprintf(
				'<td><input type="%1$s" name="%2$s[%3$s]" value="%4$s" aria-label="%5$s"%6$s></td>',
				$soort,
				esc_attr( $naam ),
				$sleutel,
				esc_attr( $rij[ $sleutel ] ),
				esc_attr( $label . ', ' . $datum ),
				$extra
			);
		};
		// phpcs:disable WordPress.Security.EscapeOutput -- $veld() en vinkje escapen zelf.
		$vinkje = static fn( string $sleutel, string $label ): string => sprintf( '<input type="checkbox" name="%1$s[%2$s]" value="1" aria-label="%3$s"%4$s>', esc_attr( $naam ), $sleutel, esc_attr( $label . ', ' . $datum ), checked( $rij[ $sleutel ], '1', false ) );
		echo '<tr><th scope="row" class="check-column">' . $vinkje( 'mee', __( 'Toevoegen', 'baptistengemeente-de-schutse' ) ) . '</th>';
		echo '<td class="bgds-import__datum">' . esc_html( $datum ) . '<input type="hidden" name="' . esc_attr( $naam ) . '[datum]" value="' . esc_attr( $rij['datum'] ) . '">';
		if ( $rij['datum'] < Tijd::nu()->format( 'Y-m-d' ) ) {
			echo '<span class="bgds-import__let-op">' . esc_html__( 'Al geweest', 'baptistengemeente-de-schutse' ) . '</span>';
		}
		foreach ( Diensten::op_datum( $rij['datum'] ) as $dienst ) {
			printf(
				'<span class="bgds-import__let-op">%1$s <a href="%2$s" target="_blank">%3$s</a></span>',
				esc_html__( 'Staat er al:', 'baptistengemeente-de-schutse' ),
				esc_url( (string) get_edit_post_link( $dienst['id'], 'raw' ) ),
				esc_html( implode( ', ', array_filter( array( $dienst['start']->format( 'H:i' ), wp_strip_all_tags( $dienst['titel'] ), $dienst['spreker'] ) ) ) )
			);
		}
		echo '</td>';
		echo $veld( 'begintijd', 'time', __( 'Begintijd', 'baptistengemeente-de-schutse' ) );
		echo $veld( 'titel', 'text', __( 'Naam', 'baptistengemeente-de-schutse' ) );
		echo $veld( 'spreker', 'text', __( 'Spreker', 'baptistengemeente-de-schutse' ), ' list="bgds-import-sprekers" autocomplete="off"' );
		echo $veld( 'medewerking', 'text', __( 'Medewerking', 'baptistengemeente-de-schutse' ), ' list="bgds-import-medewerking" autocomplete="off"' );
		echo $veld( 'bijzonderheden', 'text', __( 'Bijzonderheden', 'baptistengemeente-de-schutse' ) );
		$beeld = (string) wp_get_attachment_image_url( (int) $rij['afbeelding'], 'thumbnail' );
		printf(
			'<td class="bgds-import__beeld"><input type="hidden" name="%1$s[afbeelding]" value="%2$s"><img alt=""%3$s>'
				. '<button type="button" class="button bgds-import__kies" aria-label="%4$s">%5$s</button> <button type="button" class="button-link bgds-import__weg" aria-label="%6$s"%7$s>%8$s</button></td>',
			esc_attr( $naam ),
			esc_attr( $rij['afbeelding'] ),
			'' !== $beeld ? ' src="' . esc_url( $beeld ) . '"' : ' hidden',
			esc_attr( __( 'Afbeelding kiezen', 'baptistengemeente-de-schutse' ) . ', ' . $datum ),
			esc_html__( 'Kiezen', 'baptistengemeente-de-schutse' ),
			esc_attr( __( 'Afbeelding weghalen', 'baptistengemeente-de-schutse' ) . ', ' . $datum ),
			'' !== $beeld ? '' : ' hidden',
			esc_html__( 'Weghalen', 'baptistengemeente-de-schutse' )
		);
		echo '<td>' . $vinkje( 'livestream', __( 'Online te bekijken', 'baptistengemeente-de-schutse' ) ) . '</td></tr>';
		// phpcs:enable
	}
}
