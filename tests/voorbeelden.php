<?php
/** Voorbeelden voor een nieuwe testsite; doet niets als ze er al zijn geweest. */
require_once '/wordpress/wp-load.php';
if ( get_option( 'kagenda_voorbeelden' ) ) {
	return;
}
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once __DIR__ . '/hulp.php';
$dag = static fn( string $wanneer ): string => Kerkagenda\Tijd::nu()->modify( $wanneer )->format( 'Y-m-d' );

foreach ( array( '2026-12-24' => array( 'Gezamenlijke Kerstnachtdienst', '21:00' ), '2026-12-25' => array( 'Muziekdienst / Eerste Kerstdag', '10:00' ), '2026-12-27' => array( 'Dienst', '10:00' ), '2027-01-03' => array( 'Dienst', '10:00' ), '2027-01-10' => array( 'Dienst', '10:00' ) ) as $datum => list( $titel, $tijd ) ) {
	bewaar( 'kagenda_dienst', array( 'datum' => $datum, 'begintijd' => $tijd, 'spreker' => 'ds. Voorbeeld', 'thema' => 'Voorbeeldthema', 'livestream' => '1' ), $titel );
}
$week = $dag( 'next wednesday' );
$plus = static fn( int $n ): string => ( new DateTimeImmutable( $week ) )->modify( "+$n days" )->format( 'Y-m-d' );
bewaar( 'kagenda_activiteit', array( 'herhaling' => 'week', 'datum' => $week, 'begintijd' => '19:30', 'eindtijd' => '20:30', 'locatie' => 'Grote zaal', 'vakantiestop' => '1', 'uitzonderingen' => array( array( 'datum' => $plus( 7 ), 'wat' => 'vervalt' ), array( 'datum' => $plus( 14 ), 'wat' => 'verplaatst', 'nieuwe_datum' => $plus( 16 ) ) ) ), 'Bidstond' );
foreach ( array(
	'Agenda'   => '<!-- wp:kagenda/abonneren /--><!-- wp:kagenda/agenda /-->',
	'Diensten' => '<!-- wp:kagenda/eerstvolgende-dienst /--><!-- wp:kagenda/dienstenlijst /-->',
) as $titel => $inhoud ) {
	wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $titel, 'post_content' => $inhoud ) );
}
update_option( 'kagenda_voorbeelden', 1 );
