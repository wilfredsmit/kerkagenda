<?php
namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

/**
 * Leegt de paginacache zodra een dienst, activiteit, vakantie of maand voorbij is, na het wijzigen daarvan of van een instelling, en na een update van de plug-in.
 *
 * Een bewaarde pagina weet niet hoe laat het is en zou de afgelopen dienst blijven tonen.
 * Er staat steeds één geplande taak klaar: voor het eerstvolgende moment waarop de website verandert.
 */
final class Cache {

	public const TAAK = 'kagenda_cache_legen';

	/** Even wachten, zodat een pagina die net vóór het einde is opgebouwd ook wordt gewist. */
	private const MARGE = MINUTE_IN_SECONDS;

	/** Een cacheplug-in luistert naar een van deze acties; is die er niet, dan gebeurt er niets. */
	private const ACTIES = array(
		'litespeed_purge_all',             // LiteSpeed Cache.
		'wpfc_clear_all_cache',            // WP Fastest Cache.
		'cache_enabler_clear_site_cache',  // Cache Enabler.
		'breeze_clear_all_cache',          // Breeze.
		'wphb_clear_page_cache',           // Hummingbird.
		'rt_nginx_helper_purge_all',       // Nginx Helper.
		'kagenda_paginacache_legen',          // Voor elke andere cache: haak hier zelf op in.
	);

	/** Of heeft hiervoor een eigen functie. */
	private const FUNCTIES = array(
		'wp_cache_clear_cache',      // WP Super Cache.
		'w3tc_flush_posts',          // W3 Total Cache.
		'rocket_clean_domain',       // WP Rocket.
		'sg_cachepress_purge_cache', // SiteGround Speed Optimizer.
	);

	private static bool $gewijzigd = false;

	private static bool $legen = false;

	public static function start(): void {
		add_action( self::TAAK, array( self::class, 'uitvoeren' ) );
		add_action( 'init', array( self::class, 'controleer_planning' ), 99 );
		// Elke wijziging, ook publiceren op tijd en de prullenbak. De velden worden pas daarna bewaard, dus plannen gebeurt aan het eind.
		add_action( 'clean_post_cache', array( self::class, 'gewijzigd' ), 10, 2 );
		add_action( 'transition_post_status', array( self::class, 'status' ), 10, 3 );
		// Kleuren, adres en dergelijke staan op veel pagina's tegelijk. Op één tabblad kunnen er meer wijzigen, dus legen gebeurt ook aan het eind.
		$opties = array( Kleuren::OPTIE );
		foreach ( Instellingen::tabs() as $tab ) {
			array_push( $opties, ...array_keys( $tab->opties() ) );
		}
		foreach ( $opties as $optie ) {
			foreach ( array( 'add', 'update', 'delete' ) as $actie ) {
				add_action( $actie . '_option_' . $optie, array( self::class, 'instelling' ), 10, 0 );
			}
		}
		add_action( 'shutdown', array( self::class, 'na_wijziging' ), 5 );
		// Na opslaan volgt meestal een doorverwijzing. Dan kan het nog met een header, zoals LiteSpeed dat doet.
		add_filter( 'wp_redirect', array( self::class, 'bij_doorverwijzing' ), 5 );
		add_action( 'wp_footer', array( self::class, 'script' ), 99 );
	}

	public static function stop(): void {
		wp_clear_scheduled_hook( self::TAAK );
	}

	public static function controleer_planning(): void {
		if ( ! wp_next_scheduled( self::TAAK ) ) {
			self::plan();
		}
	}

	public static function gewijzigd( int $post_id, mixed $post = null ): void {
		$post = $post instanceof \WP_Post ? $post : get_post( $post_id );
		if ( $post && self::van_ons( $post ) ) {
			self::markeer();
			self::$legen = self::$legen || 'publish' === $post->post_status;
		}
	}

	/**
	 * Publiceren, wijzigen en weghalen; gewijzigd() krijgt bij publiceren nog de oude status, maar ziet wel het direct wissen.
	 * Een cacheplug-in wist zelf alleen de startpagina en de eigen pagina van een dienst, niet die met de agenda.
	 */
	public static function status( string $nieuw, string $oud, \WP_Post $post ): void {
		self::$legen = self::$legen || ( in_array( 'publish', array( $nieuw, $oud ), true ) && self::van_ons( $post ) );
	}

	private static function van_ons( \WP_Post $post ): bool {
		return in_array( $post->post_type, array( Diensten::TYPE, Activiteiten::TYPE, Vakanties::TYPE ), true );
	}

	public static function markeer(): void {
		self::$gewijzigd = true;
	}

	public static function instelling(): void {
		self::$legen = true;
		self::markeer();
	}

	public static function na_wijziging(): void {
		if ( self::$legen ) {
			self::$legen = false;
			self::leeg();
		}
		if ( self::$gewijzigd ) {
			self::$gewijzigd = false;
			self::plan();
		}
	}

	public static function bij_doorverwijzing( mixed $adres ): mixed {
		self::na_wijziging();
		return $adres;
	}

	public static function uitvoeren(): void {
		self::leeg();
		self::plan();
	}

	public static function plan( ?\DateTimeImmutable $nu = null ): void {
		$nu      = $nu ?? Tijd::nu();
		$gepland = wp_next_scheduled( self::TAAK );
		if ( $gepland && $gepland <= $nu->getTimestamp() ) {
			return; // Deze taak moet nog draaien en plant daarna zelf de volgende.
		}
		$op = self::volgende( $nu->modify( '-' . self::MARGE . ' seconds' ) )->getTimestamp() + self::MARGE;
		if ( $gepland !== $op ) {
			self::stop();
			wp_schedule_single_event( $op, self::TAAK );
		}
	}

	/** Het eerste moment na $na waarop de website iets anders moet tonen; uiterlijk het begin van de volgende maand. */
	public static function volgende( \DateTimeImmutable $na ): \DateTimeImmutable {
		$na       = $na->setTimezone( Tijd::zone() );
		$maand    = $na->modify( 'first day of next month' )->setTime( 0, 0 );
		$momenten = array( $maand );
		foreach ( array_merge( Diensten::tussen( $na, $maand ), Agenda::momenten( $na, $maand ) ) as $moment ) {
			$momenten[] = $moment['einde'];
		}
		foreach ( Vakanties::periodes() as list( , $laatste ) ) {
			$momenten[] = Tijd::lees( $laatste . ' 00:00' )->modify( '+1 day' );
		}
		return min( array_filter( $momenten, static fn( \DateTimeImmutable $m ): bool => $m > $na ) );
	}

	/** Leegt de paginacache van elke bekende cacheplug-in die aanstaat. Zonder cacheplug-in gebeurt er niets. */
	public static function leeg(): void {
		self::probeer(
			static function (): void {
				if ( function_exists( 'WP_Optimize' ) && is_callable( array( WP_Optimize(), 'get_page_cache' ) ) ) {
					WP_Optimize()->get_page_cache()->purge();
				}
			}
		);
		foreach ( self::FUNCTIES as $functie ) {
			if ( function_exists( $functie ) ) {
				self::probeer( $functie );
			}
		}
		// Proxy Cache Purge, voor Varnish en nginx; zo wist die plug-in zelf ook alles.
		if ( is_callable( array( 'VarnishPurger', 'purge_url' ) ) ) {
			self::probeer( static fn() => \VarnishPurger::purge_url( home_url( '/?vhp-regex' ) ) );
		}
		foreach ( self::ACTIES as $actie ) {
			self::probeer( static fn() => do_action( $actie ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals -- acties van andere plug-ins.
		}
	}

	/** Een fout in een andere plug-in mag het opslaan van een dienst niet laten mislukken. */
	private static function probeer( callable $legen ): void {
		try {
			$legen();
		} catch ( \Throwable $fout ) {
			wp_trigger_error( __METHOD__, $fout->getMessage() );
		}
	}

	/**
	 * Een bewaarde pagina start WordPress niet, en dus ook geen geplande taken.
	 * Is de pagina verouderd, dan zet de browser van de bezoeker daarom de taken van WordPress aan.
	 */
	public static function script(): void {
		$op = wp_next_scheduled( self::TAAK );
		if ( $op ) {
			wp_print_inline_script_tag( sprintf( 'if(Date.now()>%d){fetch(%s,{cache:"no-store"}).catch(function(){});}', $op * 1000, wp_json_encode( site_url( 'wp-cron.php' ), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES ) ) );
		}
	}
}
