<?php
/** Tests voor het beheermenu. Draait in WordPress Playground, zie tests/test.sh. */
define( 'WP_ADMIN', true );
require_once '/wordpress/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once __DIR__ . '/hulp.php';
wp_set_current_user( get_user_by( 'login', 'redacteur' )->ID );
$pagenow = 'index.php';
require ABSPATH . 'wp-admin/menu.php';
$slug = 'edit.php?post_type=kagenda_dienst';
$onze = static fn( array $menu ): array => array_values( array_map( static fn( array $m ): string => $m[0], array_filter( $menu, static fn( array $m ): bool => str_contains( $m[2], 'kagenda_' ) ) ) );
klopt( 'één hoofdmenu', array( 'Kerkagenda' ), $onze( $menu ) );
klopt( 'onderdelen op volgorde', array( 'Diensten', 'Nieuwe dienst', 'Rooster importeren', 'Activiteiten', 'Vakanties', 'Sprekers', 'Medewerking', 'Locaties', 'Instellingen' ), array_column( $submenu[ $slug ], 0 ) );
klopt( 'geen los menu voor activiteiten', false, isset( $submenu['edit.php?post_type=kagenda_activiteit'] ) );
klopt( 'scherm van de instellingen', Kerkagenda\Instellingen::scherm(), get_plugin_page_hookname( 'kagenda_instellingen', $slug ) );

klopt( 'nieuwe activiteit en vakantie: de lijst is actief', array( 'edit.php?post_type=kagenda_activiteit', 'edit.php?post_type=kagenda_vakantie', 'post-new.php?post_type=kagenda_dienst', null ), array_map( static fn( ?string $b ): ?string => apply_filters( 'submenu_file', $b, '' ), array( 'post-new.php?post_type=kagenda_activiteit', 'post-new.php?post_type=kagenda_vakantie', 'post-new.php?post_type=kagenda_dienst', null ) ) );
klopt( 'reservekopie niet voor redacteuren', false, current_user_can( Kerkagenda\Reservekopiescherm::RECHT ) );
$auteur = get_user_by( 'login', 'auteur' );
klopt( 'auteur mag geen enkel onderdeel openen', array(), array_values( array_filter( $submenu[ $slug ], static fn( array $m ): bool => user_can( $auteur, $m[1] ) ) ) );
klaar();
