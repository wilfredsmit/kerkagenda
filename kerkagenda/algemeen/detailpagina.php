<?php
/**
 * Pagina van een dienst of activiteit in een klassiek thema.
 * Een blokthema gebruikt het sjabloon uit Blokken::sjabloon().
 */

namespace Kerkagenda;

defined( 'ABSPATH' ) || exit;

// Vóór de kop, zodat de stijl nog in de <head> komt.
the_post();
$kagenda_inhoud = do_blocks( Diensten::TYPE === get_post_type() ? '<!-- wp:kagenda/dienst-details /-->' : '<!-- wp:kagenda/activiteit-details /-->' );

get_header();
echo '<main id="main-content" class="kagenda-klassiek">' . $kagenda_inhoud . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput -- de blokken escapen zelf.
get_footer();
