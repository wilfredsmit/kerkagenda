<?php
/**
 * Pagina van een dienst of activiteit in een klassiek thema.
 * Een blokthema gebruikt het sjabloon uit Blokken::sjabloon().
 */

namespace DeSchutse;

defined( 'ABSPATH' ) || exit;

// Vóór de kop, zodat de stijl nog in de <head> komt.
the_post();
$bgds_inhoud = do_blocks( Diensten::TYPE === get_post_type() ? '<!-- wp:bgds/dienst-details /-->' : '<!-- wp:bgds/activiteit-details /-->' );

get_header();
echo '<main id="main-content" class="bgds-klassiek">' . $bgds_inhoud . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput -- de blokken escapen zelf.
get_footer();
