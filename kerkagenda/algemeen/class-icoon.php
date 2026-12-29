<?php
namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

/**
 * Icoontjes voor bij een tekst. Ze zijn versiering: schermlezers slaan ze over, dus de tekst ernaast moet genoeg zeggen.
 */
final class Icoon {

	/** Lijnen op een vlak van 24 bij 24. */
	private const LIJNEN = array(
		'tijd'        => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Zm0 4v5l3 2',
		'spreker'     => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7.5 8.5a7.5 7.5 0 0 1 15 0',
		'medewerking' => 'M9 18V6l11-2v12M9 18a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Zm11-2a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0Z',
		'locatie'     => 'M12 21.5s7-6.4 7-11.5a7 7 0 1 0-14 0c0 5.1 7 11.5 7 11.5Zm0-9a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z',
		'live'        => 'M12 13a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm-3.5 2.5a5 5 0 0 1 0-7m7 0a5 5 0 0 1 0 7M5.6 18.4a9 9 0 0 1 0-12.8m12.8 0a9 9 0 0 1 0 12.8',
	);

	public static function html( string $naam ): string {
		return '<svg class="kagenda-icoon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="' . self::LIJNEN[ $naam ] . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> ';
	}
}
