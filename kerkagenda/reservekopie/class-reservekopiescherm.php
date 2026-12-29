<?php
namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

/**
 * De pagina Kerkagenda > Reservekopie, alleen voor beheerders. Het echte werk zit in Reservekopie.
 */
final class Reservekopiescherm {

	public const PAGINA = 'kagenda_reservekopie';

	public const RECHT = 'manage_options';

	private string $fout = '';

	public function start(): void {
		add_action( 'admin_menu', array( $this, 'menu' ) );
	}

	public function menu(): void {
		$scherm = add_submenu_page(
			Beheermenu::OUDER,
			__( 'Reservekopie', 'kerkagenda' ),
			__( 'Reservekopie', 'kerkagenda' ),
			self::RECHT,
			self::PAGINA,
			array( $this, 'pagina' )
		);
		if ( $scherm ) {
			add_action( 'load-' . $scherm, array( $this, 'verwerk' ) );
		}
	}

	private static function pagina_url( string $stap = '' ): string {
		return admin_url( Beheermenu::OUDER . '&page=' . self::PAGINA . ( '' === $stap ? '' : '&stap=' . $stap ) );
	}

	/** Het woord dat iemand moet typen om alles te verwijderen. */
	public static function woord(): string {
		return __( 'VERWIJDEREN', 'kerkagenda' );
	}

	/** Vóór er iets getoond wordt, zodat we kunnen downloaden en doorsturen. */
	public function verwerk(): void {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			return;
		}
		if ( ! current_user_can( self::RECHT ) ) {
			wp_die( esc_html__( 'Alleen een beheerder mag dit.', 'kerkagenda' ), 403 );
		}
		// Is het bestand groter dan de server toestaat, dan komt er een leeg formulier binnen, ook zonder nonce.
		if ( ! $_POST && ! $_FILES ) { // phpcs:ignore WordPress.Security.NonceVerification -- er is niets om te verwerken.
			$this->fout = self::te_groot();
			return;
		}
		$actie = is_string( $_POST['kagenda_actie'] ?? null ) ? sanitize_key( $_POST['kagenda_actie'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- de nonce hangt van de actie af en volgt hieronder.
		if ( ! in_array( $actie, array( 'exporteren', 'importeren', 'verwijderen' ), true ) ) {
			return;
		}
		check_admin_referer( self::PAGINA . '_' . $actie );
		try {
			if ( 'exporteren' === $actie ) {
				self::download( isset( $_POST['kagenda_afbeeldingen'] ) );
			} elseif ( 'importeren' === $actie ) {
				$resultaat = Reservekopie::importeer( self::upload( $_FILES['kagenda_bestand'] ?? null ), isset( $_POST['kagenda_instellingen'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- gecontroleerd in upload().
				self::klaar( array( 'import' => $resultaat ) );
			} else {
				$getypt = is_string( $_POST['kagenda_woord'] ?? null ) ? trim( sanitize_text_field( wp_unslash( $_POST['kagenda_woord'] ) ) ) : '';
				if ( self::woord() !== $getypt ) {
					/* translators: %s: het woord dat getypt moet worden. */
					throw new \RuntimeException( sprintf( __( 'Er is niets verwijderd. Typ het woord %s precies zo, in hoofdletters.', 'kerkagenda' ), self::woord() ) );
				}
				Reservekopie::wis();
				self::klaar( array( 'gewist' => true ) );
			}
		} catch ( \RuntimeException $e ) {
			$this->fout = $e->getMessage();
		}
	}

	/** Bewaart de melding en stuurt door, zodat vernieuwen niets herhaalt. @param array<string,mixed> $melding */
	private static function klaar( array $melding ): never {
		set_transient( 'kagenda_kopie_' . get_current_user_id(), $melding, 5 * MINUTE_IN_SECONDS );
		wp_safe_redirect( self::pagina_url() );
		exit;
	}

	private static function te_groot(): string {
		/* translators: %s: grootte, bijvoorbeeld 64 MB. */
		return sprintf( __( 'Het bestand is te groot: deze website staat hooguit %s toe. Vraag de hostingpartij om die grens te verhogen, of exporteer zonder afbeeldingen.', 'kerkagenda' ), (string) size_format( wp_max_upload_size() ) );
	}

	private static function upload( mixed $bestand ): string {
		$fout = is_array( $bestand ) ? ( $bestand['error'] ?? UPLOAD_ERR_NO_FILE ) : UPLOAD_ERR_NO_FILE;
		$pad  = is_array( $bestand ) && is_string( $bestand['tmp_name'] ?? null ) ? $bestand['tmp_name'] : '';
		if ( in_array( $fout, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) {
			throw new \RuntimeException( self::te_groot() );
		}
		if ( UPLOAD_ERR_OK !== $fout || ! is_uploaded_file( $pad ) ) {
			throw new \RuntimeException( __( 'Kies eerst een reservekopie (.zip).', 'kerkagenda' ) );
		}
		return $pad;
	}

	private static function download( bool $met_afbeeldingen ): never {
		$pad = wp_tempnam( 'kerkagenda' );
		if ( ! $pad ) {
			throw new \RuntimeException( __( 'De reservekopie kon niet worden gemaakt. Is de schijf van de website vol?', 'kerkagenda' ) );
		}
		// Ook als het misgaat of de bezoeker afbreekt, blijft er geen kopie op de server achter.
		register_shutdown_function(
			static function () use ( $pad ): void {
				if ( is_file( $pad ) ) {
					unlink( $pad ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- eigen tijdelijk bestand.
				}
			}
		);
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 0 );
		}
		Reservekopie::exporteer( $pad, $met_afbeeldingen );
		clearstatcache();
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		nocache_headers();
		header( 'Content-Type: application/zip' );
		header( 'Content-Disposition: attachment; filename="kerkagenda-' . VERSIE . '-reservekopie-' . Tijd::nu()->format( 'Y-m-d' ) . '.zip"' );
		header( 'Content-Length: ' . filesize( $pad ) );
		header( 'X-Content-Type-Options: nosniff' );
		readfile( $pad ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- in stukken naar de browser, niet via het geheugen.
		exit;
	}

	public function pagina(): void {
		if ( ! current_user_can( self::RECHT ) ) {
			return;
		}
		echo '<div class="wrap"><h1>' . esc_html__( 'Reservekopie', 'kerkagenda' ) . '</h1>';
		if ( '' !== $this->fout ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $this->fout ) . '</p></div>';
		}
		$this->resultaat();
		if ( 'verwijderen' === ( $_GET['stap'] ?? '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- toont alleen de waarschuwing.
			$this->waarschuwing();
		} else {
			$this->overzicht();
		}
		echo '</div>';
	}

	private function resultaat(): void {
		$sleutel = 'kagenda_kopie_' . get_current_user_id();
		$melding = get_transient( $sleutel );
		if ( ! is_array( $melding ) ) {
			return;
		}
		delete_transient( $sleutel );
		if ( isset( $melding['gewist'] ) ) {
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Alles van Kerkagenda is verwijderd. De afbeeldingen staan nog in de mediabibliotheek.', 'kerkagenda' ) . '</p></div>';
			return;
		}
		$import = $melding['import'];
		/* translators: %d: aantal. */
		$regels = array( sprintf( _n( '%d item toegevoegd.', '%d items toegevoegd.', $import['toegevoegd'], 'kerkagenda' ), $import['toegevoegd'] ) );
		if ( $import['bestond'] ) {
			/* translators: %d: aantal. */
			$regels[] = sprintf( _n( '%d item stond er al en is niet veranderd.', '%d items stonden er al en zijn niet veranderd.', $import['bestond'], 'kerkagenda' ), $import['bestond'] );
		}
		/* translators: %s: versienummer. */
		$regels[] = sprintf( __( 'De reservekopie is gemaakt met Kerkagenda %s.', 'kerkagenda' ), $import['versie'] );
		$let_op   = array();
		if ( $import['mislukt'] ) {
			/* translators: %s: namen. */
			$let_op[] = sprintf( __( 'Overgeslagen, want de gegevens kloppen niet: %s.', 'kerkagenda' ), implode( ', ', $import['mislukt'] ) );
		}
		if ( $import['locaties'] ) {
			/* translators: %s: namen. */
			$let_op[] = sprintf( __( 'Deze locaties hebben hier een ander adres; dat is blijven staan: %s.', 'kerkagenda' ), implode( ', ', $import['locaties'] ) );
		}
		if ( $import['afbeeldingen'] ) {
			/* translators: %d: aantal. */
			$let_op[] = sprintf( _n( '%d afbeelding ontbreekt in het bestand of kon niet worden overgenomen.', '%d afbeeldingen ontbreken in het bestand of konden niet worden overgenomen.', $import['afbeeldingen'], 'kerkagenda' ), $import['afbeeldingen'] );
		}
		echo '<div class="notice notice-success"><p>' . esc_html( implode( ' ', $regels ) ) . '</p></div>';
		foreach ( $let_op as $regel ) {
			echo '<div class="notice notice-warning"><p>' . esc_html( $regel ) . '</p></div>';
		}
	}

	private static function begin( string $actie ): void {
		echo '<form method="post" action="' . esc_url( self::pagina_url( 'verwijderen' === $actie ? 'verwijderen' : '' ) ) . '"' . ( 'importeren' === $actie ? ' enctype="multipart/form-data"' : '' ) . '>';
		wp_nonce_field( self::PAGINA . '_' . $actie );
		echo '<input type="hidden" name="kagenda_actie" value="' . esc_attr( $actie ) . '">';
	}

	private function overzicht(): void {
		echo '<div class="card"><h2>' . esc_html__( 'Exporteren', 'kerkagenda' ) . '</h2><p>'
			. esc_html__( 'Download een reservekopie met alle diensten, activiteiten, vakanties, sprekers, medewerking, locaties en instellingen. Ook concepten gaan mee; de prullenbak en de pagina\'s van de website niet.', 'kerkagenda' ) . '</p><p>'
			/* translators: %s: versienummer. */
			. esc_html( sprintf( __( 'In het bestand komt het versienummer van Kerkagenda te staan: %s.', 'kerkagenda' ), VERSIE ) ) . '</p>';
		self::begin( 'exporteren' );
		echo '<p><label><input type="checkbox" name="kagenda_afbeeldingen" value="1" checked> ' . esc_html__( 'Afbeeldingen meenemen', 'kerkagenda' ) . '</label></p>';
		submit_button( __( 'Reservekopie downloaden', 'kerkagenda' ), 'primary', 'submit', true, array( 'id' => 'kagenda-exporteren' ) );
		echo '</form></div>';

		echo '<div class="card"><h2>' . esc_html__( 'Importeren', 'kerkagenda' ) . '</h2><p>'
			. esc_html__( 'Zet een reservekopie terug, van deze of een andere website. Diensten, activiteiten en vakanties die er al staan, blijven zoals ze zijn; alleen wat ontbreekt komt erbij.', 'kerkagenda' ) . '</p><p>'
			/* translators: %s: versienummer. */
			. esc_html( sprintf( __( 'Kerkagenda controleert eerst het versienummer. Een reservekopie uit versie %s of ouder kan worden teruggezet; een uit een nieuwere versie wordt geweigerd.', 'kerkagenda' ), VERSIE ) ) . '</p>';
		self::begin( 'importeren' );
		echo '<p><label for="kagenda-bestand"><strong>' . esc_html__( 'Reservekopie (.zip)', 'kerkagenda' ) . '</strong></label></p>'
			. '<p><input type="file" id="kagenda-bestand" name="kagenda_bestand" accept=".zip,application/zip" required aria-describedby="kagenda-bestand-uitleg"></p><p class="description" id="kagenda-bestand-uitleg">'
			/* translators: %s: grootte, bijvoorbeeld 64 MB. */
			. esc_html( sprintf( __( 'Hooguit %s. Stopt het importeren halverwege, doe het dan gewoon nog een keer.', 'kerkagenda' ), (string) size_format( wp_max_upload_size() ) ) ) . '</p>'
			. '<p><label><input type="checkbox" name="kagenda_instellingen" value="1" checked> ' . esc_html__( 'Ook de instellingen overnemen, zoals adres, kleuren en standaardtijden. Die vervangen de huidige instellingen.', 'kerkagenda' ) . '</label></p>';
		submit_button( __( 'Importeren', 'kerkagenda' ), 'secondary', 'submit', true, array( 'id' => 'kagenda-importeren' ) );
		echo '</form></div>';

		echo '<div class="card"><h2>' . esc_html__( 'Alles verwijderen', 'kerkagenda' ) . '</h2><p>'
			. esc_html__( 'Begin helemaal opnieuw, ook met de instellingen. Je krijgt eerst een waarschuwing te zien.', 'kerkagenda' ) . '</p>'
			. '<p><a class="button button-link-delete" href="' . esc_url( self::pagina_url( 'verwijderen' ) ) . '">' . esc_html__( 'Alles verwijderen…', 'kerkagenda' ) . '</a></p></div>';
	}

	private function waarschuwing(): void {
		$aantal = Reservekopie::aantallen();
		$regels = array(
			/* translators: %d: aantal. */
			sprintf( _n( '%d dienst', '%d diensten', $aantal[ Diensten::TYPE ], 'kerkagenda' ), $aantal[ Diensten::TYPE ] ),
			/* translators: %d: aantal. */
			sprintf( _n( '%d activiteit', '%d activiteiten', $aantal[ Activiteiten::TYPE ], 'kerkagenda' ), $aantal[ Activiteiten::TYPE ] ),
			/* translators: %d: aantal. */
			sprintf( _n( '%d vakantie', '%d vakanties', $aantal[ Vakanties::TYPE ], 'kerkagenda' ), $aantal[ Vakanties::TYPE ] ),
			/* translators: %d: aantal. */
			sprintf( _n( '%d spreker', '%d sprekers', $aantal[ 'lijst_' . Sprekers::TAXONOMIE ], 'kerkagenda' ), $aantal[ 'lijst_' . Sprekers::TAXONOMIE ] ),
			/* translators: %d: aantal. */
			sprintf( _n( '%d naam bij medewerking', '%d namen bij medewerking', $aantal[ 'lijst_' . Medewerking::TAXONOMIE ], 'kerkagenda' ), $aantal[ 'lijst_' . Medewerking::TAXONOMIE ] ),
			/* translators: %d: aantal. */
			sprintf( _n( '%d locatie', '%d locaties', $aantal[ 'lijst_' . Locaties::TAXONOMIE ], 'kerkagenda' ), $aantal[ 'lijst_' . Locaties::TAXONOMIE ] ),
			__( 'alle instellingen: adres, kleuren, link naar de online diensten en standaardtijden', 'kerkagenda' ),
		);
		echo '<div class="card" style="border-inline-start:4px solid #d63638"><h2 style="color:#b32d2e">' . esc_html__( 'Let op: dit is niet terug te draaien', 'kerkagenda' ) . '</h2><p>'
			. esc_html__( 'Je staat op het punt dit voorgoed te verwijderen, ook concepten en wat in de prullenbak zit:', 'kerkagenda' ) . '</p><ul class="ul-disc">';
		foreach ( $regels as $regel ) {
			echo '<li>' . esc_html( $regel ) . '</li>';
		}
		echo '</ul><p>' . esc_html__( 'De agenda op de website is daarna leeg, en ook in de agenda-app van abonnees verdwijnt alles. Afbeeldingen blijven in de mediabibliotheek en de pagina\'s van de website blijven staan.', 'kerkagenda' ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Maak eerst een reservekopie:', 'kerkagenda' ) . '</strong></p>';
		self::begin( 'exporteren' );
		echo '<input type="hidden" name="kagenda_afbeeldingen" value="1">';
		submit_button( __( 'Reservekopie downloaden', 'kerkagenda' ), 'secondary', 'submit', true, array( 'id' => 'kagenda-exporteren' ) );
		echo '</form><hr>';
		self::begin( 'verwijderen' );
		echo '<p><label for="kagenda-woord">'
			/* translators: %s: het woord dat getypt moet worden. */
			. sprintf( esc_html__( 'Weet je het zeker? Typ dan %s:', 'kerkagenda' ), '<strong>' . esc_html( self::woord() ) . '</strong>' )
			. '</label></p><p><input type="text" class="regular-text" id="kagenda-woord" name="kagenda_woord" required autocomplete="off" autocapitalize="characters" spellcheck="false"></p><p class="submit">'
			. '<button type="submit" class="button" style="background:#b32d2e;border-color:#b32d2e;color:#fff">' . esc_html__( 'Alles definitief verwijderen', 'kerkagenda' ) . '</button> '
			. '<a class="button" href="' . esc_url( self::pagina_url() ) . '">' . esc_html__( 'Annuleren', 'kerkagenda' ) . '</a></p></form></div>';
	}
}
