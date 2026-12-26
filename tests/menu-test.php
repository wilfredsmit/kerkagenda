<?php
/** Tests voor het beheermenu. Draait in WordPress Playground, zie tests/test.sh. */
define( 'WP_ADMIN', true );
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once __DIR__ . '/hulp.php';
wp_set_current_user( get_user_by( 'login', 'redacteur' )->ID );
$pagenow = 'index.php';
require ABSPATH . 'wp-admin/menu.php';
$slug = 'edit.php?post_type=bgds_dienst';
$onze = static fn( array $menu ): array => array_values( array_map( static fn( array $m ): string => $m[0], array_filter( $menu, static fn( array $m ): bool => str_contains( $m[2], 'bgds_' ) ) ) );
klopt( 'één hoofdmenu', array( 'Kerkagenda' ), $onze( $menu ) );
klopt( 'onderdelen op volgorde', array( 'Diensten', 'Nieuwe dienst', 'Diensten importeren', 'Activiteiten', 'Nieuwe activiteit', 'Vakanties', 'Sprekers', 'Medewerking', 'Locaties', 'Instellingen' ), array_column( $submenu[ $slug ], 0 ) );
klopt( 'geen los menu voor activiteiten', false, isset( $submenu['edit.php?post_type=bgds_activiteit'] ) );
klopt( 'scherm van de instellingen', DeSchutse\Instellingen::scherm(), get_plugin_page_hookname( 'bgds_instellingen', $slug ) );

klopt( 'export en import niet voor redacteuren', false, current_user_can( DeSchutse\Reservekopiescherm::RECHT ) );
$auteur = get_user_by( 'login', 'auteur' );
klopt( 'auteur mag geen enkel onderdeel openen', array(), array_values( array_filter( $submenu[ $slug ], static fn( array $m ): bool => user_can( $auteur, $m[1] ) ) ) );
klaar();
