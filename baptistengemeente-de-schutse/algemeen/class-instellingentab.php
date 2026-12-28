<?php
namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

/**
 * Eén tabblad bij Kerkagenda > Instellingen. Elk onderdeel heeft er een in zijn eigen map,
 * met de instellingen, kleuren en codes die bij dat onderdeel horen.
 */
abstract class Instellingentab {

	/** Naam in het webadres; ook de naam van de map. */
	abstract public function sleutel(): string;

	abstract public function naam(): string;

	/** @return array<string,callable> Optie => functie die de invoer controleert. */
	public function opties(): array {
		return array();
	}

	/** Toont de rijen van het formulier, zie rij(). */
	public function velden(): void {}

	/** Eigen deel van het formulier, tussen de rijen en de kleuren. */
	public function extra(): void {}

	/** @return array<string,array<string,array{0:string,1:string,2?:string}>> Kleuren per groep, zie Kleuren. */
	public function kleuren(): array {
		return array();
	}

	/** Uitleg boven de kleuren: waar ze wel en niet voor gelden. */
	public function kleuruitleg(): string {
		return '';
	}

	/** Voorbeeld naast de kleuren, al ge-escaped. */
	public function kleurvoorbeeld(): string {
		return '';
	}

	/** @return array<string,array{0:string,1:array<string,mixed>}> Code => blok, met de instellingen die in de code mogen staan en hun standaard. */
	public function codes(): array {
		return array();
	}

	/** @return array<string,string> Voorbeeld van een code => uitleg voor redacteuren. */
	public function uitleg(): array {
		return array();
	}

	/** Een rij in het formulier. @param string $veld HTML, al ge-escaped. */
	protected static function rij( string $id, string $label, string $veld, string $uitleg ): void {
		printf(
			'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td>%3$s<p class="description" id="%1$s-uitleg">%4$s</p></td></tr>',
			esc_attr( $id ),
			esc_html( $label ),
			$veld, // phpcs:ignore WordPress.Security.EscapeOutput -- ge-escaped door de aanroeper.
			esc_html( $uitleg )
		);
	}

	/** Invoerveld voor een duur in minuten. */
	protected static function rij_duur( string $id, string $optie, int $waarde, string $uitleg ): void {
		self::rij(
			$id,
			__( 'Duur zonder eindtijd', 'baptistengemeente-de-schutse' ),
			sprintf( '<input type="number" class="small-text" min="5" max="600" required id="%1$s" name="%2$s" value="%3$d" aria-describedby="%1$s-uitleg"> %4$s', esc_attr( $id ), esc_attr( $optie ), $waarde, esc_html__( 'minuten', 'baptistengemeente-de-schutse' ) ),
			$uitleg
		);
	}

	/** Hele minuten van 5 tot en met 600; bij een fout blijft de oude duur staan. */
	protected static function controleer_minuten( mixed $invoer, string $optie, int $oud ): int {
		$minuten = is_scalar( $invoer ) && ctype_digit( trim( (string) $invoer ) ) ? (int) trim( (string) $invoer ) : 0;
		if ( $minuten < 5 || $minuten > 600 ) {
			add_settings_error( $optie, $optie, __( 'Vul bij de duur een heel getal in van 5 tot en met 600 minuten. De oude duur is bewaard.', 'baptistengemeente-de-schutse' ) );
			return $oud;
		}
		return $minuten;
	}
}
