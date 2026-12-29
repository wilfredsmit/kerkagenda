<?php
/** Gedeelde testfuncties. */
$fout = 0;
function klopt( string $naam, $verwacht, $echt ): void {
	global $fout;
	$ok = $verwacht === $echt;
	$fout += $ok ? 0 : 1;
	echo ( $ok ? 'ok    ' : 'FOUT  ' ) . $naam . ( $ok ? '' : ' verwacht ' . var_export( $verwacht, true ) . ' kreeg ' . var_export( $echt, true ) ) . "\n";
}
/** De tekst eromheen telt; de icoontjes zelf controleert icoon-test.php. */
function zonder_icoon( string $html ): string {
	return (string) preg_replace( '#<svg class="kagenda-icoon".*?</svg> #s', '', $html );
}
function klaar(): void {
	global $fout;
	echo $fout ? "\n$fout test(s) mislukt\n" : "\nAlles geslaagd\n";
	if ( $fout ) {
		throw new Exception( 'Tests mislukt' );
	}
}
/** Zet een locatie met adres in de lijst en geeft de naam terug. */
function locatie( string $naam, string $adres ): string {
	$term = term_exists( $naam, 'kagenda_locatie' ) ?: wp_insert_term( $naam, 'kagenda_locatie' );
	update_term_meta( (int) $term['term_id'], 'kagenda_adres', $adres );
	return $naam;
}
/** Slaat een item op zoals het formulier dat doet. */
function bewaar( string $type, array $velden, string $titel, string $gebruiker = 'redacteur', int $id = 0 ): int {
	wp_set_current_user( get_user_by( 'login', $gebruiker )->ID );
	$id    = $id ?: wp_insert_post( array( 'post_type' => $type, 'post_status' => 'auto-draft', 'post_title' => 'x' ) );
	$_POST = wp_slash( array( 'kagenda' => $velden, 'kagenda_nonce' => wp_create_nonce( $type . '_opslaan_' . $id ) ) );
	wp_update_post( array( 'ID' => $id, 'post_status' => 'publish', 'post_title' => $titel ) );
	$_POST = array();
	return $id;
}
