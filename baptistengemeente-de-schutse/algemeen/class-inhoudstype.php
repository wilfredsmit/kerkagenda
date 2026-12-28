<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Gedeelde afhandeling van een inhoudstype: formulier, nonce, rechten, controle en meldingen.
 */
abstract class Inhoudstype {

	public const TYPE = '';

	/** Begin van het item in lokale tijd; hierop wordt gesorteerd. */
	protected const META_START = '_bgds_start';

	/** Komt de datum in het webadres? */
	protected const DATUM_IN_ADRES = false;

	/** Velden die bij dupliceren leeg blijven, omdat ze bij die ene datum horen. Null: dit type is niet te dupliceren. */
	protected const NIET_DUPLICEREN = null;

	private const DUPLICEREN = 'bgds_dupliceren';

	private const NONCE = 'bgds_nonce';

	/** Gekozen tabblad boven de beheerlijst: 'komend' of 'verlopen'. */
	private const LIJST = 'bgds_lijst';

	/** @var array<string,mixed> Afgekeurde invoer die opnieuw in het formulier komt. */
	private array $afgekeurd = array();

	/** Registreert het contenttype. */
	abstract public function registreer(): void;

	/**
	 * Velden van het formulier: naam => [ label, soort, uitleg?, verplicht?, opties?, tekst?, link?, keuzes?, opmaak?, groep? ]. Bij 'groep' begint een nieuw groepje met dat kopje.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	abstract protected function velden(): array;

	/**
	 * Controleert ruwe invoer.
	 *
	 * @param array<string,mixed> $invoer
	 * @return array{0:array<string,mixed>,1:string[]} Goedgekeurde waarden en foutmeldingen.
	 */
	abstract public function controleer( array $invoer ): array;

	/** @param array<string,mixed> $waarden Goedgekeurde waarden. */
	abstract protected function bewaar( int $post_id, array $waarden ): void;

	abstract protected function waarde( int $post_id, string $veld ): string|array;

	abstract protected function standaardtitel(): string;

	abstract protected function titelhint(): string;

	/**
	 * Webadres uit naam en datum: "ochtenddienst-27-12-2026". Leeg laat WordPress het bepalen.
	 *
	 * @param array<string,mixed>|null $invoer
	 */
	private function slug( string $titel, int $post_id, ?array $invoer ): string {
		$datum = static::DATUM_IN_ADRES ? ( $invoer['datum'] ?? $this->waarde( $post_id, 'datum' ) ) : '';
		if ( ! Tijd::is_datum( $datum ) ) {
			return '';
		}
		return sanitize_title( $titel . ' ' . implode( '-', array_reverse( explode( '-', $datum ) ) ) );
	}

	/** Is het webadres vanzelf ontstaan, of overgenomen bij het kopiëren? Een zelfgekozen adres blijft altijd staan. */
	private function is_automatisch_adres( \WP_Post $post ): bool {
		$adres = $post->post_name;
		$kaal  = preg_replace( '/-\d{1,2}$/D', '', $adres ); // WordPress zet een nummer achter een adres dat al bestaat.
		$eigen = array( '', $this->slug( $post->post_title, $post->ID, null ), sanitize_title( $post->post_title ) );
		$datum = $this->slug( '', $post->ID, null ); // Een adres dat op de eigen datum eindigt, hoort mee te lopen, ook met een andere naam.
		if ( in_array( $adres, $eigen, true ) || in_array( $kaal, $eigen, true )
			|| ( '' !== $datum && ( str_ends_with( $adres, '-' . $datum ) || str_ends_with( $kaal, '-' . $datum ) ) )
		) {
			return true;
		}
		return $this->is_adres_van_origineel( $post );
	}

	private function is_adres_van_origineel( \WP_Post $post ): bool {
		// Een kopie is altijd later gemaakt dan het origineel; dat houdt zelf zijn gekozen adres.
		$zelfde = get_posts(
			array(
				'post_type'      => static::TYPE,
				'post_status'    => array_values( get_post_stati( array( 'show_in_admin_all_list' => true ) ) ),
				'post_name__in'  => array( $post->post_name, preg_replace( '/-\d{1,2}$/D', '', $post->post_name ) ),
				'post__not_in'   => array( $post->ID ),
				'posts_per_page' => 1,
				'orderby'        => 'ID',
				'order'          => 'ASC',
				'fields'         => 'ids',
			)
		);
		return $zelfde && $zelfde[0] < $post->ID;
	}

	/** Laat het webadres in het formulier meelopen met de datum. */
	public function permalinkscript(): void {
		$scherm = get_current_screen();
		$post   = get_post();
		if ( ! static::DATUM_IN_ADRES || ! $scherm || 'post' !== $scherm->base || static::TYPE !== $scherm->post_type || ! $post || ! $this->is_automatisch_adres( $post ) ) {
			return;
		}
		wp_enqueue_script( 'bgds-permalink', plugins_url( 'algemeen/permalink.js', BESTAND ), array( 'jquery', 'post' ), VERSIE, true );
		wp_localize_script(
			'bgds-permalink',
			'bgdsPermalink',
			array(
				'standaardtitel' => $this->standaardtitel(),
				'gepubliceerd'   => in_array( $post->post_status, array( 'publish', 'future', 'private' ), true ) ? '1' : '',
			)
		);
	}

	/** @return array<string,string> Kolommen in de beheerlijst; 'bgds_start' is sorteerbaar. */
	abstract protected function kolomlabels(): array;

	abstract protected function kolomwaarde( string $kolom, int $post_id ): string;

	/** Heeft dit item al geldige gegevens, zodat het gepubliceerd mag blijven? */
	protected function is_compleet( int $post_id ): bool {
		return null !== Tijd::lees( (string) get_post_meta( $post_id, self::META_START, true ) );
	}

	public function start(): void {
		add_action( 'init', array( $this, 'registreer' ) );
		add_action( 'add_meta_boxes_' . static::TYPE, array( $this, 'formulier_toevoegen' ) );
		add_action( 'save_post_' . static::TYPE, array( $this, 'opslaan' ) );
		add_filter( 'wp_insert_post_data', array( $this, 'voor_opslaan' ), 10, 2 );
		add_filter( 'post_updated_messages', array( $this, 'opslagmeldingen' ) );
		add_action( 'admin_notices', array( $this, 'meldingen' ) );
		add_filter( 'manage_' . static::TYPE . '_posts_columns', array( $this, 'kolommen' ) );
		add_action( 'manage_' . static::TYPE . '_posts_custom_column', array( $this, 'kolom' ), 10, 2 );
		add_filter( 'manage_edit-' . static::TYPE . '_sortable_columns', array( $this, 'sorteerbaar' ) );
		add_action( 'pre_get_posts', array( $this, 'sorteer_beheerlijst' ) );
		add_filter( 'views_edit-' . static::TYPE, array( $this, 'tabbladen' ) );
		add_action( 'manage_posts_extra_tablenav', array( $this, 'onthoud_tabblad' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'permalinkscript' ) );
		add_filter( 'enter_title_here', array( $this, 'filter_titelhint' ), 10, 2 );
		if ( null !== static::NIET_DUPLICEREN ) {
			add_filter( 'post_row_actions', array( $this, 'dupliceerlink' ), 10, 2 );
			add_action( 'post_submitbox_misc_actions', array( $this, 'dupliceerknop' ), 20 );
			add_action( 'admin_action_' . self::DUPLICEREN . '_' . static::TYPE, array( $this, 'dupliceeractie' ) );
		}
		// Beide gaan over de publicatiedatum en niet over de datum van het item. Een latere publicatiedatum haalt het van de website.
		add_filter( 'quick_edit_enabled_for_post_type', array( $this, 'niet_voor_ons' ), 10, 2 );
		add_filter( 'disable_months_dropdown', array( $this, 'wel_voor_ons' ), 10, 2 );
	}

	public function niet_voor_ons( bool $aan, string $type ): bool {
		return $aan && static::TYPE !== $type;
	}

	public function wel_voor_ons( bool $uit, string $type ): bool {
		return $uit || static::TYPE === $type;
	}

	/** Adres dat een kopie maakt; leeg als dat niet mag of kan. */
	private function dupliceeradres( \WP_Post $post ): string {
		if ( static::TYPE !== $post->post_type
			|| in_array( $post->post_status, array( 'auto-draft', 'trash' ), true )
			|| ! current_user_can( 'edit_post', $post->ID )
			|| ! current_user_can( get_post_type_object( static::TYPE )->cap->create_posts )
		) {
			return '';
		}
		$actie = self::DUPLICEREN . '_' . static::TYPE;
		return wp_nonce_url( admin_url( 'admin.php?action=' . $actie . '&post=' . $post->ID ), $actie . '_' . $post->ID );
	}

	/**
	 * @param array<string,string> $links
	 * @return array<string,string>
	 */
	public function dupliceerlink( array $links, \WP_Post $post ): array {
		$adres = $this->dupliceeradres( $post );
		if ( '' === $adres ) {
			return $links;
		}
		/* translators: %s: naam van de dienst of activiteit. */
		$label = sprintf( __( '%s dupliceren', 'baptistengemeente-de-schutse' ), $post->post_title );
		$link  = array( 'bgds_dupliceren' => '<a href="' . esc_url( $adres ) . '" aria-label="' . esc_attr( $label ) . '">' . esc_html__( 'Dupliceren', 'baptistengemeente-de-schutse' ) . '</a>' );
		// Direct na Bewerken.
		return array_slice( $links, 0, 1, true ) + $link + $links;
	}

	public function dupliceerknop( \WP_Post $post ): void {
		$adres = $this->dupliceeradres( $post );
		if ( '' !== $adres ) {
			echo '<div class="misc-pub-section"><a class="button" href="' . esc_url( $adres ) . '">' . esc_html__( 'Dupliceren', 'baptistengemeente-de-schutse' ) . '</a></div>';
		}
	}

	public function dupliceeractie(): void {
		$id   = absint( $this->uit_adres( 'post' ) );
		check_admin_referer( self::DUPLICEREN . '_' . static::TYPE . '_' . $id );
		$post = $id ? get_post( $id ) : null;
		if ( ! $post || '' === $this->dupliceeradres( $post ) ) {
			wp_die( esc_html__( 'Dit kun je niet dupliceren.', 'baptistengemeente-de-schutse' ), '', array( 'response' => 403 ) );
		}
		$kopie = $this->dupliceer( $post );
		if ( ! $kopie ) {
			wp_die( esc_html__( 'Het dupliceren is niet gelukt. Probeer het opnieuw.', 'baptistengemeente-de-schutse' ) );
		}
		wp_safe_redirect( add_query_arg( self::DUPLICEREN, '1', get_edit_post_link( $kopie, 'raw' ) ) );
		exit;
	}

	/** Maakt een concept met dezelfde gegevens, maar zonder datum: zo komt een kopie nooit ongemerkt op de verkeerde dag te staan. */
	public function dupliceer( \WP_Post $post ): int {
		$kopie = (int) wp_insert_post(
			array(
				'post_type'   => static::TYPE,
				'post_status' => 'draft',
				'post_title'  => wp_slash( $post->post_title ),
			)
		);
		if ( ! $kopie ) {
			return 0;
		}
		foreach ( array_keys( get_post_meta( $post->ID ) ) as $sleutel ) {
			if ( ( str_starts_with( $sleutel, '_bgds_' ) || '_thumbnail_id' === $sleutel ) && ! in_array( $sleutel, array( self::META_START, ...static::NIET_DUPLICEREN ), true ) ) {
				update_post_meta( $kopie, $sleutel, wp_slash( get_post_meta( $post->ID, $sleutel, true ) ) );
			}
		}
		foreach ( get_object_taxonomies( static::TYPE ) as $lijst ) {
			$termen = get_the_terms( $post->ID, $lijst );
			if ( is_array( $termen ) ) {
				wp_set_object_terms( $kopie, wp_list_pluck( $termen, 'term_id' ), $lijst );
			}
		}
		return $kopie;
	}

	/**
	 * Haalt alles van deze items in een paar keer uit de database, in plaats van per item apart.
	 *
	 * @param int[] $ids
	 * @return int[]
	 */
	public static function laad( array $ids ): array {
		_prime_post_caches( $ids, true, true );
		// Ook van sprekers en medewerking: anders haalt WordPress die per item op zodra het adres van een locatie nodig is.
		$termen = array();
		foreach ( $ids as $id ) {
			foreach ( get_object_taxonomies( static::TYPE ) as $lijst ) {
				$van_item = get_the_terms( $id, $lijst );
				array_push( $termen, ...( is_array( $van_item ) ? wp_list_pluck( $van_item, 'term_id' ) : array() ) );
			}
		}
		update_termmeta_cache( array_unique( $termen ) );
		return $ids;
	}

	/** @param array<string,string> $kolommen */
	public function kolommen( array $kolommen ): array {
		$nieuw = array();
		foreach ( $kolommen as $sleutel => $label ) {
			if ( 'date' === $sleutel ) {
				continue; // De publicatiedatum verwart naast de datum van het item zelf.
			}
			$nieuw[ $sleutel ] = $label;
			if ( 'title' === $sleutel ) {
				$nieuw += $this->kolomlabels();
			}
		}
		return $nieuw;
	}

	public function kolom( string $kolom, int $post_id ): void {
		if ( isset( $this->kolomlabels()[ $kolom ] ) ) {
			$waarde = $this->kolomwaarde( $kolom, $post_id );
			echo '' === $waarde ? '&mdash;' : esc_html( $waarde );
		}
	}

	/** @param array<string,mixed> $kolommen */
	public function sorteerbaar( array $kolommen ): array {
		// Het laatste onderdeel zet het pijltje goed zolang er niet zelf is gesorteerd.
		$kolommen['bgds_start'] = array( 'bgds_start', false, '', '', 'komend' === $this->tabblad() ? 'asc' : 'desc' );
		return $kolommen;
	}

	public function sorteer_beheerlijst( \WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() || static::TYPE !== $query->get( 'post_type' ) ) {
			return;
		}
		$tabblad = $this->tabblad();
		if ( 'verlopen' === $tabblad ) {
			$query->set( 'post__in', $this->verlopen() ?: array( 0 ) ); // Een lege lijst zou alles tonen.
		} elseif ( 'komend' === $tabblad ) {
			$query->set( 'post__not_in', $this->verlopen() );
		}
		if ( ! in_array( $query->get( 'orderby' ), array( '', 'bgds_start' ), true ) ) {
			return;
		}
		// Bij Komend staat het eerstvolgende bovenaan, anders het nieuwste.
		$volgorde = strtolower( (string) $query->get( 'order' ) );
		$richting = 'asc' === $volgorde || ( '' === $volgorde && 'komend' === $tabblad ) ? 'ASC' : 'DESC';
		// Ook concepten zonder datum blijven in de lijst staan.
		$query->set(
			'meta_query',
			array(
				'relation' => 'OR',
				'zonder'   => array(
					'key'     => self::META_START,
					'compare' => 'NOT EXISTS',
				),
				'start'    => array(
					'key'     => self::META_START,
					'compare' => 'EXISTS',
				),
			)
		);
		$query->set( 'orderby', array( 'start' => $richting ) );
	}

	/**
	 * Items die voorbij zijn, ook concepten; null als dit type geen aparte tabbladen heeft.
	 *
	 * @return int[]|null
	 */
	protected function verlopen(): ?array {
		return null;
	}

	/**
	 * Alle items die WordPress in de gewone beheerlijst toont, dus zonder prullenbak.
	 *
	 * @param array<string,mixed> $extra
	 * @return int[]
	 */
	protected function beheerde_ids( array $extra = array() ): array {
		return get_posts(
			array(
				'post_type'      => static::TYPE,
				'post_status'    => array_values( get_post_stati( array( 'show_in_admin_all_list' => true ) ) ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
			) + $extra
		);
	}

	/** 'komend' of 'verlopen'; leeg als de lijst alles toont: bij zoeken, een status, of alles van één spreker of locatie. */
	private function tabblad(): string {
		if ( null === $this->verlopen() || '' !== trim( $this->uit_adres( 's' ) ) || ! in_array( $this->uit_adres( 'post_status' ), array( '', 'all' ), true ) ) {
			return '';
		}
		$keuze = $this->uit_adres( self::LIJST );
		if ( in_array( $keuze, array( 'komend', 'verlopen' ), true ) ) {
			return $keuze;
		}
		foreach ( array_merge( array( 'author', 'taxonomy' ), get_object_taxonomies( static::TYPE ) ) as $filter ) {
			if ( '' !== $this->uit_adres( $filter ) ) {
				return '';
			}
		}
		return 'komend';
	}

	private function uit_adres( string $naam ): string {
		return is_string( $_GET[ $naam ] ?? null ) ? sanitize_text_field( wp_unslash( $_GET[ $naam ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- alleen lezen.
	}

	/**
	 * Toont de tabbladen Komend en Verlopen boven de lijst. Van de links van WordPress blijven concepten, prullenbak en dergelijke over.
	 *
	 * @param array<string,string> $links
	 * @return array<string,string>
	 */
	public function tabbladen( array $links ): array {
		$verlopen = $this->verlopen();
		if ( null === $verlopen ) {
			return $links;
		}
		$actief = $this->tabblad();
		$tabs   = array(
			'komend'   => array( __( 'Komend', 'baptistengemeente-de-schutse' ), count( $this->beheerde_ids() ) - count( $verlopen ) ),
			'verlopen' => array( __( 'Verlopen', 'baptistengemeente-de-schutse' ), count( $verlopen ) ),
		);
		echo '<nav class="nav-tab-wrapper wp-clearfix" aria-label="' . esc_attr__( 'Komend of verlopen', 'baptistengemeente-de-schutse' ) . '">';
		foreach ( $tabs as $naam => list( $label, $aantal ) ) {
			printf(
				'<a class="nav-tab%1$s" href="%2$s"%3$s>%4$s (%5$s)</a>',
				$actief === $naam ? ' nav-tab-active' : '',
				esc_url( admin_url( 'edit.php?post_type=' . static::TYPE . '&' . self::LIJST . '=' . $naam ) ),
				$actief === $naam ? ' aria-current="page"' : '',
				esc_html( $label ),
				esc_html( number_format_i18n( $aantal ) )
			);
		}
		echo '</nav>';
		return array_diff_key( $links, array_flip( array( 'all', 'mine', 'publish' ) ) );
	}

	/** Houdt het tabblad vast bij filteren en bladeren. */
	public function onthoud_tabblad( string $plek ): void {
		$scherm = get_current_screen();
		if ( 'top' === $plek && $scherm && 'edit-' . static::TYPE === $scherm->id && '' !== $this->tabblad() ) {
			printf( '<input type="hidden" name="%1$s" value="%2$s">', esc_attr( self::LIJST ), esc_attr( $this->tabblad() ) );
		}
	}

	public function filter_titelhint( string $hint, \WP_Post $post ): string {
		return static::TYPE === $post->post_type ? $this->titelhint() : $hint;
	}

	public function formulier_toevoegen(): void {
		add_meta_box(
			static::TYPE . '_gegevens',
			__( 'Gegevens', 'baptistengemeente-de-schutse' ),
			array( $this, 'formulier' ),
			static::TYPE,
			'normal',
			'high'
		);
	}

	public function formulier( \WP_Post $post ): void {
		wp_nonce_field( $this->nonce_actie( $post->ID ), self::NONCE, false );
		echo '<table class="form-table" role="presentation"><tbody>';
		foreach ( $this->velden() as $naam => $veld ) {
			if ( ! empty( $veld['groep'] ) ) {
				echo '</tbody></table><h3 class="bgds-groep" style="margin:1.5em 0 0;padding-bottom:.5em;border-bottom:1px solid #c3c4c7">' . esc_html( $veld['groep'] ) . '</h3><table class="form-table" role="presentation"><tbody>';
			}
			$id        = 'bgds-' . str_replace( '_', '-', $naam );
			$waarde    = $this->afgekeurd[ $naam ] ?? $this->waarde( $post->ID, $naam );
			$verplicht = ! empty( $veld['verplicht'] );
			$extra     = ( $verplicht ? ' required' : '' ) . ( empty( $veld['uitleg'] ) ? '' : ' aria-describedby="' . esc_attr( $id ) . '-uitleg"' );

			printf(
				in_array( $veld['soort'], array( 'vinkje', 'rijen' ), true ) ? '<tr><th scope="row">%2$s%3$s</th><td>' : '<tr><th scope="row"><label for="%1$s">%2$s%3$s</label></th><td>',
				esc_attr( $id ),
				esc_html( $veld['label'] ),
				$verplicht ? ' ' . esc_html__( '(verplicht)', 'baptistengemeente-de-schutse' ) : ''
			);
			if ( 'tekstvak' === $veld['soort'] ) {
				printf(
					'<textarea class="large-text" rows="4" id="%1$s" name="bgds[%2$s]"%3$s>%4$s</textarea>',
					esc_attr( $id ),
					esc_attr( $naam ),
					$extra, // phpcs:ignore WordPress.Security.EscapeOutput -- hierboven opgebouwd en ge-escaped.
					esc_textarea( $waarde )
				);
				if ( ! empty( $veld['opmaak'] ) ) {
					Opmaak::knoppen( $id );
				}
			} elseif ( 'vinkje' === $veld['soort'] ) {
				printf(
					'<label><input type="checkbox" name="bgds[%1$s]" value="1"%2$s%3$s> %4$s</label>',
					esc_attr( $naam ),
					checked( $waarde, '1', false ),
					$extra, // phpcs:ignore WordPress.Security.EscapeOutput -- hierboven opgebouwd en ge-escaped.
					esc_html( $veld['tekst'] )
				);
			} elseif ( 'keuze' === $veld['soort'] ) {
				printf( '<select id="%1$s" name="bgds[%2$s]"%3$s>', esc_attr( $id ), esc_attr( $naam ), $extra ); // phpcs:ignore WordPress.Security.EscapeOutput -- hierboven opgebouwd en ge-escaped.
				foreach ( $veld['keuzes'] as $sleutel => $label ) {
					printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $sleutel ), selected( $waarde, (string) $sleutel, false ), esc_html( $label ) );
				}
				echo '</select>';
			} elseif ( 'rijen' === $veld['soort'] ) {
				$this->rijen( $naam, is_array( $waarde ) ? $waarde : array() );
			} else {
				$opties = $veld['opties'] ?? array();
				printf(
					'<input class="%1$s" type="%2$s" id="%3$s" name="bgds[%4$s]" value="%5$s"%6$s%7$s>',
					in_array( $veld['soort'], array( 'date', 'time' ), true ) ? '' : 'regular-text',
					esc_attr( $veld['soort'] ),
					esc_attr( $id ),
					esc_attr( $naam ),
					esc_attr( $waarde ),
					$opties ? ' list="' . esc_attr( $id ) . '-opties" autocomplete="off"' : '',
					$extra // phpcs:ignore WordPress.Security.EscapeOutput -- hierboven opgebouwd en ge-escaped.
				);
				if ( $opties ) {
					echo '<datalist id="' . esc_attr( $id ) . '-opties">';
					foreach ( $opties as $optie ) {
						echo '<option value="' . esc_attr( $optie ) . '"></option>';
					}
					echo '</datalist>';
				}
			}
			if ( ! empty( $veld['uitleg'] ) ) {
				printf( '<p class="description" id="%1$s-uitleg">%2$s</p>', esc_attr( $id ), esc_html( $veld['uitleg'] ) );
			}
			if ( ! empty( $veld['link'] ) ) {
				printf(
					'<p class="description" style="overflow-wrap:anywhere"><a href="%1$s" target="_blank" rel="noopener">%2$s</a><br><a href="%3$s">%4$s</a></p>',
					esc_url( $veld['link'] ),
					esc_html( $veld['link'] ),
					esc_url( Instellingen::pagina_url( 'diensten' ) ),
					esc_html__( 'Deze link aanpassen', 'baptistengemeente-de-schutse' )
				);
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Herhaalbare rijen (soort 'rijen'); alleen nodig bij typen die dat gebruiken.
	 *
	 * @param array<int,array<string,string>> $rijen
	 */
	protected function rijen( string $naam, array $rijen ): void {}

	/**
	 * Voorkomt publiceren zonder geldige gegevens en vult een lege titel aan.
	 *
	 * @param array<string,mixed> $data
	 * @param array<string,mixed> $postarr
	 * @return array<string,mixed>
	 */
	public function voor_opslaan( array $data, array $postarr ): array {
		if ( static::TYPE !== $data['post_type'] || in_array( $data['post_status'], array( 'auto-draft', 'trash' ), true ) ) {
			return $data;
		}
		if ( '' === trim( (string) $data['post_title'] ) ) {
			$data['post_title'] = wp_slash( $this->standaardtitel() );
		}
		$post_id = (int) ( $postarr['ID'] ?? 0 );
		$invoer  = $this->invoer( $post_id );
		// Snel bewerken en bulkacties hebben dit formulier niet, maar mogen ook niets onvolledigs publiceren.
		$snel = isset( $_REQUEST['bulk_edit'] ) || 'inline-save' === ( $_REQUEST['action'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification -- WordPress controleerde de nonce al.
		if ( in_array( $data['post_status'], array( 'publish', 'future', 'private' ), true )
			&& ( null === $invoer ? $snel : $this->controleer( $invoer )[1] )
			&& ! $this->is_compleet( $post_id )
		) {
			$data['post_status'] = 'draft';
		}
		// Zonder webadres, of als de datum verandert. Een zelfgekozen adres blijft staan; WordPress stuurt een oud adres zelf door.
		$adres = (string) ( $postarr['post_name'] ?? '' );
		$oud   = $post_id ? get_post( $post_id ) : null;
		// Een kopie als concept krijgt niet het adres van het origineel; anders verandert WordPress dat bij het origineel.
		if ( static::DATUM_IN_ADRES && ! $post_id && '' !== $adres && get_posts( array( 'post_type' => static::TYPE, 'post_status' => array_values( get_post_stati( array( 'show_in_admin_all_list' => true ) ) ), 'name' => $adres, 'posts_per_page' => 1, 'fields' => 'ids' ) )
			&& in_array( $data['post_status'], array( 'draft', 'pending' ), true )
		) {
			$data['post_name'] = '';
			return $data;
		}
		if ( '' === $adres || ( static::DATUM_IN_ADRES && $oud && $invoer && $adres === $oud->post_name
			&& $invoer['datum'] !== $this->waarde( $post_id, 'datum' ) && ! $this->controleer( $invoer )[1] && $this->is_automatisch_adres( $oud ) )
		) {
			$slug = $this->slug( wp_unslash( $data['post_title'] ), $post_id, $invoer );
			if ( '' !== $slug ) {
				$data['post_name'] = wp_unique_post_slug( $slug, $post_id, $data['post_status'], static::TYPE, 0 );
			}
		}
		return $data;
	}

	public function opslaan( int $post_id ): void {
		$invoer = $this->invoer( $post_id );
		if ( null === $invoer ) {
			return;
		}
		list( $waarden, $fouten ) = $this->controleer( $invoer );
		if ( $fouten ) {
			set_transient( $this->meldingsleutel( $post_id ), array( 'fouten' => $fouten, 'invoer' => $invoer ), 5 * MINUTE_IN_SECONDS );
			return;
		}
		$this->bewaar( $post_id, $waarden );
	}

	/**
	 * Neutrale meldingen in plaats van "Bericht gepubliceerd".
	 *
	 * @param array<string,array<int,string|false>> $meldingen
	 * @return array<string,array<int,string|false>>
	 */
	public function opslagmeldingen( array $meldingen ): array {
		$bijgewerkt = __( 'Bijgewerkt.', 'baptistengemeente-de-schutse' );
		$concept    = __( 'Opgeslagen als concept; nog niet zichtbaar op de website.', 'baptistengemeente-de-schutse' );

		$meldingen[ static::TYPE ] = array(
			0  => '',
			1  => $bijgewerkt,
			4  => $bijgewerkt,
			6  => __( 'Gepubliceerd.', 'baptistengemeente-de-schutse' ),
			7  => __( 'Opgeslagen.', 'baptistengemeente-de-schutse' ),
			8  => __( 'Ingediend ter beoordeling.', 'baptistengemeente-de-schutse' ),
			9  => __( 'Ingepland voor publicatie.', 'baptistengemeente-de-schutse' ),
			10 => $concept,
		);
		return $meldingen;
	}

	public function meldingen(): void {
		$scherm = get_current_screen();
		$post   = get_post();
		if ( ! $scherm || 'post' !== $scherm->base || static::TYPE !== $scherm->post_type || ! $post ) {
			return;
		}
		if ( '1' === $this->uit_adres( self::DUPLICEREN ) && 'draft' === $post->post_status && ! $this->is_compleet( $post->ID ) ) {
			echo '<div class="notice notice-info"><p>' . esc_html__( 'Dit is de kopie, nog als concept. Kies een datum, pas aan wat anders is en klik op Publiceren. Het origineel is niet veranderd.', 'baptistengemeente-de-schutse' ) . '</p></div>';
		}
		$melding = get_transient( $this->meldingsleutel( $post->ID ) );
		if ( ! is_array( $melding ) ) {
			return;
		}
		$this->afgekeurd = $melding['invoer'];
		delete_transient( $this->meldingsleutel( $post->ID ) );
		echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'De gegevens zijn nog niet opgeslagen. Pas dit aan en sla opnieuw op:', 'baptistengemeente-de-schutse' ) . '</strong></p><ul class="ul-disc">';
		foreach ( $melding['fouten'] as $fout ) {
			echo '<li>' . esc_html( $fout ) . '</li>';
		}
		echo '</ul></div>';
	}

	/**
	 * Geeft de ingestuurde velden, of null als er geen geldig formulier is.
	 *
	 * @return array<string,mixed>|null
	 */
	private function invoer( int $post_id ): ?array {
		if ( $post_id <= 0
			|| ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )
			|| ! isset( $_POST[ self::NONCE ], $_POST['bgds'] )
			|| ! is_string( $_POST[ self::NONCE ] )
			|| ! is_array( $_POST['bgds'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), $this->nonce_actie( $post_id ) )
			|| ! current_user_can( 'edit_post', $post_id )
		) {
			return null;
		}
		return $this->schoon( wp_unslash( $_POST['bgds'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- opgeschoond in schoon(), per veld gecontroleerd in controleer().
	}

	/**
	 * Alleen bekende velden, zonder opmaak; met 'opmaak' mogen vet en cursief blijven.
	 *
	 * @param array<string,mixed> $ruw
	 * @return array<string,mixed>
	 */
	private function schoon( array $ruw ): array {
		$invoer = array();
		foreach ( $this->velden() as $naam => $veld ) {
			if ( 'rijen' === $veld['soort'] ) {
				$invoer[ $naam ] = array();
				foreach ( array_slice( is_array( $ruw[ $naam ] ?? null ) ? $ruw[ $naam ] : array(), 0, 200 ) as $rij ) {
					if ( is_array( $rij ) ) {
						$invoer[ $naam ][] = array_map( static fn( $cel ): string => is_string( $cel ) ? trim( sanitize_text_field( $cel ) ) : '', $rij );
					}
				}
				continue;
			}
			$waarde = is_string( $ruw[ $naam ] ?? null ) ? $ruw[ $naam ] : '';
			if ( 'vinkje' === $veld['soort'] ) {
				$invoer[ $naam ] = '1' === $waarde ? '1' : '';
				continue;
			}
			if ( ! empty( $veld['opmaak'] ) ) {
				$invoer[ $naam ] = Opmaak::schoon( $waarde );
				continue;
			}
			$invoer[ $naam ] = 'tekstvak' === $veld['soort'] ? sanitize_textarea_field( $waarde ) : trim( 'url' === $veld['soort'] ? $waarde : sanitize_text_field( $waarde ) );
		}
		return $invoer;
	}

	/**
	 * Alle items voor de reservekopie, ook concepten maar niet de prullenbak.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function exporteer(): array {
		$items = array();
		foreach ( $this->beheerde_ids( array( 'orderby' => 'ID', 'order' => 'ASC' ) ) as $id ) {
			$post   = get_post( $id );
			$velden = array();
			foreach ( array_keys( $this->velden() ) as $naam ) {
				$velden[ $naam ] = $this->waarde( $id, $naam );
			}
			$items[] = array(
				'type'       => static::TYPE,
				'id'         => $id,
				'titel'      => $post->post_title,
				'status'     => $post->post_status,
				'adres'      => $post->post_name,
				'gemaakt'    => $post->post_date,
				'wachtwoord' => $post->post_password,
				'velden'     => $velden,
				'afbeelding' => (int) get_post_thumbnail_id( $id ),
			);
		}
		return $items;
	}

	/**
	 * Zet een item uit de reservekopie terug, met dezelfde controle als het formulier.
	 *
	 * @param array<string,mixed> $item
	 * @param int                 $afbeelding Nummer in de mediabibliotheek, of 0.
	 */
	public function herstel( array $item, int $afbeelding ): bool {
		$tekst                    = static fn( string $naam ): string => is_string( $item[ $naam ] ?? null ) ? $item[ $naam ] : '';
		$concept                  = ! in_array( $tekst( 'status' ), array( 'publish', 'future', 'private' ), true );
		list( $waarden, $fouten ) = $this->controleer( $this->schoon( is_array( $item['velden'] ?? null ) ? $item['velden'] : array() ) );
		// Alleen een concept mag nog zonder gegevens zijn.
		if ( $fouten && ! $concept ) {
			return false;
		}
		$titel = sanitize_text_field( $tekst( 'titel' ) );
		$basis = array(
			'post_type'     => static::TYPE,
			'post_status'   => 'draft',
			'post_title'    => wp_slash( '' !== $titel ? $titel : $this->standaardtitel() ),
			'post_password' => wp_slash( sanitize_text_field( $tekst( 'wachtwoord' ) ) ),
			// Hetzelfde nummer als dat vrij is; zo blijven codes met een nummer en afspraken in agenda-apps kloppen.
			'import_id'     => is_int( $item['id'] ?? null ) ? max( 0, $item['id'] ) : 0,
		);
		$id = wp_insert_post( $basis );
		if ( ! $id ) {
			return false;
		}
		if ( ! $fouten ) {
			$this->bewaar( $id, $waarden );
		}
		if ( $afbeelding ) {
			set_post_thumbnail( $id, $afbeelding );
		}
		$gemaakt = $tekst( 'gemaakt' );
		$datum   = \DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $gemaakt );
		$laatste = array(
			'ID'          => $id,
			'post_status' => $concept ? ( 'pending' === $tekst( 'status' ) ? 'pending' : 'draft' ) : $tekst( 'status' ),
			'post_name'   => sanitize_title( $tekst( 'adres' ) ),
		);
		if ( $datum && $datum->format( 'Y-m-d H:i:s' ) === $gemaakt && $datum->format( 'Y' ) > 1970 ) {
			$laatste += array(
				'edit_date'     => true,
				'post_date'     => $gemaakt,
				'post_date_gmt' => get_gmt_from_date( $gemaakt ),
			);
		}
		// Pas nu alles er staat, komt het op de website.
		return 0 !== wp_update_post( $laatste );
	}

	private function nonce_actie( int $post_id ): string {
		return static::TYPE . '_opslaan_' . $post_id;
	}

	private function meldingsleutel( int $post_id ): string {
		return 'bgds_fout_' . get_current_user_id() . '_' . $post_id;
	}
}
