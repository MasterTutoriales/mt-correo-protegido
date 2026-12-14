<?php
// SPDX-FileCopyrightText: 2026 Angel I. Matos Rivas <https://mastertutoriales.com>
// SPDX-License-Identifier: GPL-3.0-or-later

/**
 * Desinstalación de MT Correo Protegido.
 *
 * Solo borra los datos si en Ajustes › MT Correo Protegido › Desinstalación
 * está marcada la casilla «Al eliminar el plugin, borrar todos sus datos».
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( empty( get_option( 'mt_correo_borrar_datos', 0 ) ) ) {
	return;
}

delete_option( 'mt_correo_email' );
delete_option( 'mt_correo_sitekey' );
delete_option( 'mt_correo_secret' );
delete_option( 'mt_correo_borrar_datos' );
delete_option( 'mt_correo_cripto' );

// Contadores del límite de intentos (transients «mt_correo_rl_*»).
global $wpdb;
$mt_correo_nombres = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
		$wpdb->esc_like( '_transient_mt_correo_rl_' ) . '%'
	)
);
foreach ( (array) $mt_correo_nombres as $mt_correo_nombre ) {
	delete_transient( substr( (string) $mt_correo_nombre, strlen( '_transient_' ) ) );
}
