<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Leegt de paginacache zodra een dienst, activiteit, vakantie of maand voorbij is, na het wijzigen van een instelling en na een update van de plug-in.
 *
 * Een bewaarde pagina weet niet hoe laat het is en zou de afgelopen dienst blijven tonen.
 * Er staat steeds één geplande taak klaar: voor het eerstvolgende moment waarop de website verandert.
 */
final class Cache {

	public const TAAK = 'bgds_cache_legen';

	/** Even wachten, zodat een pagina die net vóór het einde is opgebouwd ook wordt gewist. */
	private const MARGE = MINUTE_IN_SECONDS;

	private static bool $gewijzigd = false;

	private static bool $instelling = false;

	public static function start(): void {
		add_action( self::TAAK, array( self::class, 'uitvoeren' ) );
		add_action( 'init', array( self::class, 'controleer_planning' ), 99 );
		// Elke wijziging, ook publiceren op tijd en de prullenbak. De velden worden pas daarna bewaard, dus plannen gebeurt aan het eind.
		add_action( 'clean_post_cache', array( self::class, 'gewijzigd' ), 10, 2 );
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
		$type = $post instanceof \WP_Post ? $post->post_type : get_post_type( $post_id );
		if ( in_array( $type, array( Diensten::TYPE, Activiteiten::TYPE, Vakanties::TYPE ), true ) ) {
			self::markeer();
		}
	}

	public static function markeer(): void {
		self::$gewijzigd = true;
	}

	public static function instelling(): void {
		self::$instelling = true;
		self::markeer();
	}

	public static function na_wijziging(): void {
		if ( self::$instelling ) {
			self::$instelling = false;
			self::leeg();
		}
		if ( self::$gewijzigd ) {
			self::$gewijzigd = false;
			self::plan();
		}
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

	public static function leeg(): void {
		if ( function_exists( 'WP_Optimize' ) && is_callable( array( WP_Optimize(), 'get_page_cache' ) ) ) {
			WP_Optimize()->get_page_cache()->purge();
		}
		/** Voor een andere cacheplug-in: leeg hier de paginacache. */
		do_action( 'bgds_paginacache_legen' );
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
