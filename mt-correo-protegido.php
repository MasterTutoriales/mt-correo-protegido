<?php
/**
 * Plugin Name:       MT Correo Protegido
 * Plugin URI:        https://github.com/MasterTutoriales/mt-plugins
 * Description:       Muestra el correo de contacto solo después de una verificación de Cloudflare Turnstile comprobada en el servidor. Shortcode: [mt_correo]
 * Version:           2.4.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Angel I. Matos Rivas
 * Author URI:        https://mastertutoriales.com/
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Update URI:        false
 *
 * Cómo funciona:
 *  1. El shortcode [mt_correo] pinta un widget de Turnstile. El correo NO está en la página.
 *  2. Cuando el visitante supera la verificación, el navegador envía el token a este plugin.
 *  3. El plugin comprueba el token con Cloudflare usando la clave secreta (en el servidor).
 *  4. Solo si Cloudflare confirma el token, el plugin devuelve el correo.
 *
 * SPDX-FileCopyrightText: 2026 Angel I. Matos Rivas <https://mastertutoriales.com>
 * SPDX-License-Identifier: GPL-3.0-or-later
 *
 * MT Correo Protegido - Correo de contacto protegido con Cloudflare Turnstile para MasterTutoriales
 * Copyright (C) 2026 Angel I. Matos Rivas <https://mastertutoriales.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MT_CORREO_VERSION', '2.4.0' );
define( 'MT_CORREO_ACTION', 'mt_correo' );      // Acción de Turnstile: el token solo vale para este uso.
define( 'MT_CORREO_RATE_MAX', 10 );             // Intentos máximos por dirección IP...
define( 'MT_CORREO_RATE_WINDOW', 600 );         // ...en este número de segundos.
define( 'MT_CORREO_SITEVERIFY', 'https://challenges.cloudflare.com/turnstile/v0/siteverify' ); // phpcs:ignore PluginCheck.CodeAnalysis.Offloading.OffloadedContent -- Server-side Turnstile token check: it can only be done on Cloudflare's API (see readme, External services).
define( 'MT_CORREO_KEY_PATTERN', '/^[A-Za-z0-9_\-]{10,120}$/' );
define( 'MT_CORREO_CIFRADO', 'mtcp1:' );       // Prefijo de los valores cifrados en la base de datos.
define( 'MT_CORREO_CRIPTO', 'mt_correo_cripto' ); // Versión del formato guardado (2 = correo y Secret Key cifrados).

/* -------------------------------------------------------------------------
 * Cifrado en reposo del correo y de la Secret Key
 *
 * Se usa libsodium (incluida en PHP y, si falta, en WordPress con sodium_compat).
 * La clave se deriva de las claves de seguridad de wp-config.php (wp_salt) con
 * HKDF y un contexto propio de este plugin: ningún otro plugin obtiene la misma.
 * Protege si sale solo la base de datos (copia, exportación, lectura SQL); no
 * protege frente a quien tenga a la vez los archivos y la base de datos.
 * ---------------------------------------------------------------------- */

/** Clave de 32 bytes para este plugin. */
function mt_correo_clave_cifrado() {
	return hash_hkdf( 'sha256', wp_salt( 'auth' ) . '|' . wp_salt( 'secure_auth' ), SODIUM_CRYPTO_SECRETBOX_KEYBYTES, 'mt-correo-protegido|ajustes|v1' );
}

/**
 * Cifra un texto. Cadena vacía si no se puede cifrar (nunca se guarda en claro por error).
 *
 * @param string $texto Texto en claro.
 * @return string Valor «mtcp1:…» o ''.
 */
function mt_correo_cifrar( $texto ) {
	$texto = (string) $texto;
	if ( '' === $texto ) {
		return '';
	}
	try {
		$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		return MT_CORREO_CIFRADO . base64_encode( $nonce . sodium_crypto_secretbox( $texto, $nonce, mt_correo_clave_cifrado() ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Formato de almacenamiento, no ofuscación.
	} catch ( Exception $e ) {
		return '';
	}
}

/** ¿El valor guardado tiene el formato cifrado de este plugin? */
function mt_correo_es_cifrado( $valor ) {
	return is_string( $valor ) && 0 === strpos( $valor, MT_CORREO_CIFRADO );
}

/**
 * Descifra un valor guardado.
 *
 * @param string $valor Valor de la base de datos.
 * @return string|null Texto en claro; '' si está vacío; null si no se puede descifrar.
 */
function mt_correo_descifrar( $valor ) {
	$valor = (string) $valor;
	if ( '' === $valor ) {
		return '';
	}
	if ( ! mt_correo_es_cifrado( $valor ) ) {
		return $valor; // Formato anterior a la 2.4.0: se migra en el primer arranque.
	}
	$raw = base64_decode( substr( $valor, strlen( MT_CORREO_CIFRADO ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Formato de almacenamiento, no ofuscación.
	if ( false === $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES ) {
		return null;
	}
	try {
		$plano = sodium_crypto_secretbox_open( substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), mt_correo_clave_cifrado() );
	} catch ( Exception $e ) {
		return null;
	}
	return false === $plano ? null : $plano;
}

/** Valor descifrado de una opción ('' si está vacía o no se puede leer). */
function mt_correo_opcion_cifrada( $nombre ) {
	$plano = mt_correo_descifrar( (string) get_option( $nombre, '' ) );
	return null === $plano ? '' : $plano;
}

/** ¿Hay un valor guardado que ya no se puede descifrar (claves de wp-config.php cambiadas)? */
function mt_correo_hay_ilegibles() {
	foreach ( array( 'mt_correo_email', 'mt_correo_secret' ) as $nombre ) {
		if ( null === mt_correo_descifrar( (string) get_option( $nombre, '' ) ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Migración de la 2.3.x: cifra el correo y la Secret Key guardados en claro y
 * deja el correo fuera de la carga automática. Se ejecuta una sola vez.
 */
function mt_correo_migrar() {
	if ( 2 <= (int) get_option( MT_CORREO_CRIPTO, 0 ) ) {
		return;
	}
	foreach ( array( 'mt_correo_email', 'mt_correo_secret' ) as $nombre ) {
		$valor = get_option( $nombre, null );
		if ( null === $valor ) {
			continue;
		}
		$valor = (string) $valor;
		if ( '' !== $valor && ! mt_correo_es_cifrado( $valor ) ) {
			$cifrado = mt_correo_cifrar( $valor );
			if ( '' === $cifrado ) {
				return; // Sin cifrado disponible: se deja todo como está y se reintenta.
			}
			$valor = $cifrado;
		}
		// Borrar y volver a crear: así la opción queda con autoload = no.
		delete_option( $nombre );
		add_option( $nombre, $valor, '', false );
	}
	update_option( MT_CORREO_CRIPTO, 2 );
}
add_action( 'init', 'mt_correo_migrar', 1 );

/* -------------------------------------------------------------------------
 * Datos de configuración
 * ---------------------------------------------------------------------- */

/**
 * Correo configurado, validado. Cadena vacía si no hay un correo válido.
 */
function mt_correo_get_email() {
	$email = sanitize_email( mt_correo_opcion_cifrada( 'mt_correo_email' ) );
	return is_email( $email ) ? $email : '';
}

/**
 * Claves de Turnstile guardadas en este plugin. No depende de ningún otro plugin.
 * Si falta alguna o no tiene un formato válido, las dos se devuelven vacías.
 *
 * @return array{site:string,secret:string}
 */
function mt_correo_get_keys() {
	$site   = trim( (string) get_option( 'mt_correo_sitekey', '' ) );
	$secret = trim( mt_correo_opcion_cifrada( 'mt_correo_secret' ) );

	if ( ! preg_match( MT_CORREO_KEY_PATTERN, $site ) || ! preg_match( MT_CORREO_KEY_PATTERN, $secret ) ) {
		return array(
			'site'   => '',
			'secret' => '',
		);
	}

	return array(
		'site'   => $site,
		'secret' => $secret,
	);
}

/* -------------------------------------------------------------------------
 * Activación y desinstalación
 * ---------------------------------------------------------------------- */

function mt_correo_activate() {
	// El correo y la clave secreta no se cargan automáticamente en cada página.
	$nuevo = false === get_option( 'mt_correo_email', false ) && false === get_option( 'mt_correo_secret', false );
	add_option( 'mt_correo_email', '', '', false );
	add_option( 'mt_correo_sitekey', '' );
	add_option( 'mt_correo_secret', '', '', false );
	add_option( 'mt_correo_borrar_datos', 0, '', false );
	if ( $nuevo ) {
		add_option( MT_CORREO_CRIPTO, 2 );
	}
}
register_activation_hook( __FILE__, 'mt_correo_activate' );

// La desinstalación está en uninstall.php: solo borra datos si se ha marcado la casilla «Desinstalación».

/* -------------------------------------------------------------------------
 * Ajustes (solo administradores)
 * ---------------------------------------------------------------------- */

function mt_correo_sanitize_email_option( $value ) {
	// Un valor ya cifrado (migración, add_option) se guarda tal cual si se puede leer.
	if ( mt_correo_es_cifrado( $value ) ) {
		return null !== mt_correo_descifrar( $value ) ? (string) $value : (string) get_option( 'mt_correo_email', '' );
	}
	$value = sanitize_email( trim( (string) $value ) );
	if ( '' !== $value && ! is_email( $value ) ) {
		add_settings_error( 'mt_correo', 'mt_correo_email', 'El correo no es válido.' );
		return (string) get_option( 'mt_correo_email', '' );
	}
	if ( '' === $value ) {
		return '';
	}
	$cifrado = mt_correo_cifrar( $value );
	if ( '' === $cifrado ) {
		add_settings_error( 'mt_correo', 'mt_correo_email', 'No se ha podido cifrar el correo: no se ha guardado.' );
		return (string) get_option( 'mt_correo_email', '' );
	}
	return $cifrado;
}

function mt_correo_sanitize_sitekey_option( $value ) {
	$value = trim( (string) $value );
	if ( '' !== $value && ! preg_match( MT_CORREO_KEY_PATTERN, $value ) ) {
		add_settings_error( 'mt_correo', 'mt_correo_sitekey', 'La Site Key no tiene un formato válido.' );
		return (string) get_option( 'mt_correo_sitekey', '' );
	}
	return $value;
}

function mt_correo_sanitize_secret_option( $value ) {
	$old = (string) get_option( 'mt_correo_secret', '' );
	if ( mt_correo_es_cifrado( $value ) ) {
		return null !== mt_correo_descifrar( $value ) ? (string) $value : $old;
	}
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return $old; // Campo vacío: se conserva la clave guardada.
	}
	if ( ! preg_match( MT_CORREO_KEY_PATTERN, $value ) ) {
		add_settings_error( 'mt_correo', 'mt_correo_secret', 'La Secret Key no tiene un formato válido.' );
		return $old;
	}
	$cifrado = mt_correo_cifrar( $value );
	if ( '' === $cifrado ) {
		add_settings_error( 'mt_correo', 'mt_correo_secret', 'No se ha podido cifrar la Secret Key: no se ha guardado.' );
		return $old;
	}
	return $cifrado;
}

function mt_correo_sanitize_checkbox( $value ) {
	return empty( $value ) ? 0 : 1;
}

function mt_correo_register_settings() {
	register_setting(
		'mt_correo',
		'mt_correo_email',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'mt_correo_sanitize_email_option',
			'default'           => '',
			'show_in_rest'      => false,
		)
	);
	register_setting(
		'mt_correo',
		'mt_correo_sitekey',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'mt_correo_sanitize_sitekey_option',
			'default'           => '',
			'show_in_rest'      => false,
		)
	);
	register_setting(
		'mt_correo',
		'mt_correo_borrar_datos',
		array(
			'type'              => 'integer',
			'sanitize_callback' => 'mt_correo_sanitize_checkbox',
			'default'           => 0,
			'show_in_rest'      => false,
		)
	);
	register_setting(
		'mt_correo',
		'mt_correo_secret',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'mt_correo_sanitize_secret_option',
			'default'           => '',
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', 'mt_correo_register_settings' );

function mt_correo_admin_menu() {
	add_options_page( 'MT Correo Protegido', 'MT Correo Protegido', 'manage_options', 'mt-correo', 'mt_correo_render_settings' );
}
add_action( 'admin_menu', 'mt_correo_admin_menu' );

function mt_correo_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$keys       = mt_correo_get_keys();
	$has_secret = '' !== trim( (string) get_option( 'mt_correo_secret', '' ) );
	$ilegibles  = mt_correo_hay_ilegibles();
	$estado     = '' !== $keys['site']
		? 'Claves válidas guardadas.'
		: 'Faltan claves válidas: el correo no se mostrará.';
	?>
	<div class="wrap">
		<?php mt_correo_marca( 'MT Correo Protegido ' . MT_CORREO_VERSION ); ?>
		<h1>MT Correo Protegido</h1>
		<?php if ( $ilegibles ) : ?>
			<div class="notice notice-error inline"><p><strong>No se puede leer el correo o la Secret Key guardados.</strong> Probablemente han cambiado las claves de seguridad de WordPress (wp-config.php). Vuelve a escribir el correo y la Secret Key y guarda: hasta entonces el correo no se mostrará.</p></div>
		<?php endif; ?>
		<p>Escribe <code>[mt_correo]</code> en la página donde quieras mostrar el correo. El correo solo se envía al navegador después de que Cloudflare confirme la verificación.</p>
		<p><strong>Claves de Turnstile:</strong> <?php echo esc_html( $estado ); ?> Se crean en el panel de Cloudflare › Turnstile, con el dominio del sitio.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'mt_correo' ); ?>
			<table class="form-table">
				<tr>
					<th scope="row"><label for="mt_correo_email">Correo que se mostrará</label></th>
					<td><input type="email" class="regular-text" id="mt_correo_email" name="mt_correo_email" value="<?php echo esc_attr( mt_correo_opcion_cifrada( 'mt_correo_email' ) ); ?>" autocomplete="off">
						<p class="description">Se guarda cifrado en la base de datos.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="mt_correo_sitekey">Site Key</label></th>
					<td>
						<input type="text" class="regular-text" id="mt_correo_sitekey" name="mt_correo_sitekey" value="<?php echo esc_attr( (string) get_option( 'mt_correo_sitekey', '' ) ); ?>" autocomplete="off">
						<p class="description">Clave pública: es normal que aparezca en el código de la página.</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="mt_correo_secret">Secret Key</label></th>
					<td>
						<input type="password" class="regular-text" id="mt_correo_secret" name="mt_correo_secret" value="" autocomplete="new-password">
						<p class="description"><?php echo esc_html( $has_secret ? 'Hay una clave guardada. Escribe una nueva solo si quieres cambiarla.' : 'No hay ninguna clave propia guardada.' ); ?> Se guarda cifrada y nunca se muestra en pantalla.</p>
					</td>
				</tr>
			</table>
			<h2 class="title">Desinstalación</h2>
			<table class="form-table">
				<tr>
					<th scope="row">Datos del plugin</th>
					<td>
						<label><input type="checkbox" name="mt_correo_borrar_datos" value="1" <?php checked( 1, (int) get_option( 'mt_correo_borrar_datos', 0 ) ); ?>> Al eliminar el plugin, borrar todos sus datos</label>
						<p class="description">Se borran el correo, las claves de Turnstile (también la secreta) y los contadores de intentos. Desactivar o actualizar el plugin no borra nada. Sin esta casilla, los datos se conservan para una futura reinstalación.</p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>

		<?php mt_correo_seccion_json(); ?>
	</div>
	<?php
}

/* -------------------------------------------------------------------------
 * Shortcode [mt_correo]
 * ---------------------------------------------------------------------- */

function mt_correo_shortcode() {
	$email = mt_correo_get_email();
	$keys  = mt_correo_get_keys();

	if ( '' === $email || '' === $keys['site'] ) {
		if ( current_user_can( 'manage_options' ) ) {
			return '<p><em>' . esc_html( 'MT Correo Protegido: falta configurar el correo o las claves de Turnstile (Ajustes > MT Correo Protegido).' ) . '</em></p>';
		}
		return '';
	}

	mt_correo_enqueue_assets( $keys['site'] );

	// El correo no aparece en este HTML en ningún caso.
	return '<div class="mt-correo" data-mt-correo="1">'
		. '<div class="mt-correo-widget"></div>'
		. '<p class="mt-correo-estado" role="status" aria-live="polite">' . esc_html( 'Completa la verificación para ver nuestro correo.' ) . '</p>'
		. '<noscript><p>' . esc_html( 'Activa JavaScript para completar la verificación y ver nuestro correo.' ) . '</p></noscript>'
		. '</div>';
}
add_shortcode( 'mt_correo', 'mt_correo_shortcode' );

function mt_correo_enqueue_assets( $sitekey ) {
	if ( wp_script_is( 'mt-correo-turnstile', 'enqueued' ) ) {
		return;
	}

	$config = array(
		'sitekey'  => $sitekey,
		'action'   => MT_CORREO_ACTION,
		'endpoint' => esc_url_raw( rest_url( 'mt-correo/v1/revelar' ) ),
		'txt'      => array(
			'comprobando' => 'Comprobando…',
			'correo'      => 'Correo:',
			'error'       => 'No se pudo completar la verificación. Recarga la página para intentarlo de nuevo.',
			'limite'      => 'Demasiados intentos. Espera unos minutos y recarga la página.',
			'nocarga'     => 'No se pudo cargar la verificación. Desactiva el bloqueador de contenido en esta página y recárgala.',
		),
	);

	// Sin número de versión en la URL: Cloudflare pide cargar api.js tal cual.
	wp_register_script(
		'mt-correo-turnstile',
		'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=mtCorreoOnload', // phpcs:ignore PluginCheck.CodeAnalysis.EnqueuedResourceOffloading.OffloadedContent -- Cloudflare requires api.js to be loaded from its own server, unmodified (see readme, External services).
		array(),
		null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	$json  = wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE );
	$js    = (string) file_get_contents( __DIR__ . '/mt-correo.js' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$boot  = 'window.mtCorreoCfg = ' . $json . ';' . "\n" . $js;

	wp_add_inline_script( 'mt-correo-turnstile', $boot, 'before' );
	wp_enqueue_script( 'mt-correo-turnstile' );
}

/* -------------------------------------------------------------------------
 * Punto de acceso REST: verifica el token y devuelve el correo
 * ---------------------------------------------------------------------- */

function mt_correo_validate_token( $value ) {
	if ( ! is_string( $value ) ) {
		return false;
	}
	$len = strlen( $value );
	// Los tokens de Turnstile tienen como máximo 2048 caracteres ASCII imprimibles.
	return $len >= 10 && $len <= 2048 && 1 === preg_match( '/^[\x21-\x7E]+$/', $value );
}

function mt_correo_register_route() {
	register_rest_route(
		'mt-correo/v1',
		'/revelar',
		array(
			'methods'             => 'POST',
			'callback'            => 'mt_correo_rest_revelar',
			'permission_callback' => '__return_true', // Público a propósito: la protección es el token de Turnstile.
			'show_in_index'       => false,
			'args'                => array(
				'token' => array(
					'required'          => true,
					'type'              => 'string',
					'validate_callback' => 'mt_correo_validate_token',
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'mt_correo_register_route' );

/**
 * Límite de intentos por dirección IP. No guarda la IP: guarda un hash con sal.
 */
function mt_correo_rate_ok() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( false === filter_var( $ip, FILTER_VALIDATE_IP ) ) {
		$ip = 'desconocida';
	}
	$key   = 'mt_correo_rl_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 32 );
	$count = (int) get_transient( $key );
	if ( $count >= MT_CORREO_RATE_MAX ) {
		return false;
	}
	set_transient( $key, $count + 1, MT_CORREO_RATE_WINDOW );
	return true;
}

function mt_correo_normalize_host( $host ) {
	$host = strtolower( trim( (string) $host ) );
	return 0 === strpos( $host, 'www.' ) ? substr( $host, 4 ) : $host;
}

function mt_correo_error( $code, $message, $status ) {
	return new WP_Error( $code, $message, array( 'status' => $status ) );
}

function mt_correo_rest_revelar( WP_REST_Request $request ) {
	nocache_headers();

	$email = mt_correo_get_email();
	$keys  = mt_correo_get_keys();
	if ( '' === $email || '' === $keys['secret'] ) {
		return mt_correo_error( 'mt_correo_no_config', 'Servicio no configurado.', 503 );
	}

	if ( ! mt_correo_rate_ok() ) {
		return mt_correo_error( 'mt_correo_limite', 'Demasiados intentos.', 429 );
	}

	$token = (string) $request->get_param( 'token' );
	if ( ! mt_correo_validate_token( $token ) ) {
		return mt_correo_error( 'mt_correo_token', 'Verificación no válida.', 400 );
	}

	$response = wp_remote_post(
		MT_CORREO_SITEVERIFY,
		array(
			'timeout'     => 10,
			'redirection' => 0,
			'body'        => array(
				'secret'   => $keys['secret'],
				'response' => $token,
			),
		)
	);

	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		return mt_correo_error( 'mt_correo_servicio', 'No se pudo comprobar la verificación.', 502 );
	}

	$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );

	// 1. Cloudflare debe confirmar el token de forma explícita.
	if ( ! is_array( $data ) || ! isset( $data['success'] ) || true !== $data['success'] ) {
		return mt_correo_error( 'mt_correo_denegado', 'Verificación no válida.', 403 );
	}

	// 2. El token debe haberse emitido para este uso, no para otro formulario.
	if ( ! isset( $data['action'] ) || MT_CORREO_ACTION !== $data['action'] ) {
		return mt_correo_error( 'mt_correo_denegado', 'Verificación no válida.', 403 );
	}

	// 3. El token debe haberse resuelto en este sitio.
	$site_host = mt_correo_normalize_host( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	if ( ! isset( $data['hostname'] ) || ! is_string( $data['hostname'] ) || mt_correo_normalize_host( $data['hostname'] ) !== $site_host ) {
		return mt_correo_error( 'mt_correo_denegado', 'Verificación no válida.', 403 );
	}

	$result = rest_ensure_response( array( 'email' => $email ) );
	$result->header( 'Cache-Control', 'no-store, max-age=0' );
	$result->header( 'X-Robots-Tag', 'noindex, nofollow' );
	return $result;
}

/* -------------------------------------------------------------------------
 * Marca de MasterTutoriales: logo y enlaces en la pantalla del plugin
 * y en la lista de plugins.
 * ---------------------------------------------------------------------- */
if ( ! function_exists( 'mt_correo_marca' ) ) {
	/**
	 * Cabecera con el logo de MT (icono del sitio), el nombre del plugin y los enlaces.
	 *
	 * @param string $plugin Nombre y versión del plugin.
	 */
	function mt_correo_marca( $plugin ) {
		$logo = get_site_icon_url( 80 );
		?>
		<div class="mt-marca">
			<?php if ( $logo ) : ?>
				<img class="mt-marca__logo" src="<?php echo esc_url( $logo ); ?>" width="40" height="40" alt="">
			<?php endif; ?>
			<div class="mt-marca__texto">
				<strong>MasterTutoriales</strong>
				<span><?php echo esc_html( $plugin ); ?></span>
			</div>
			<nav class="mt-marca__enlaces" aria-label="Enlaces de MasterTutoriales">
				<a href="https://mastertutoriales.com/" target="_blank" rel="noopener">mastertutoriales.com</a>
				<a href="https://github.com/MasterTutoriales/mt-plugins" target="_blank" rel="noopener">GitHub</a>
			</nav>
		</div>
		<style>
			.mt-marca{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:16px 0 8px;padding:12px 16px;background:#fff;border:1px solid #dcdcde;border-left:4px solid #EC0008;border-radius:4px;max-width:1100px;box-sizing:border-box}
			.mt-marca__logo{border-radius:8px;flex:0 0 auto}
			.mt-marca__texto{display:flex;flex-direction:column;line-height:1.3}
			.mt-marca__texto strong{font-size:15px}
			.mt-marca__texto span{color:#50575e}
			.mt-marca__enlaces{margin-left:auto;display:flex;gap:16px}
			.mt-marca__enlaces a{text-decoration:none;font-weight:600}
		</style>
		<?php
	}
}

add_filter(
	'plugin_row_meta',
	function ( $enlaces, $archivo ) {
		if ( plugin_basename( __FILE__ ) === $archivo ) {
			$enlaces[] = '<a href="https://mastertutoriales.com/" target="_blank" rel="noopener">MasterTutoriales</a>';
			$enlaces[] = '<a href="https://github.com/MasterTutoriales/mt-plugins" target="_blank" rel="noopener">GitHub</a>';
		}
		return $enlaces;
	},
	10,
	2
);

/* -------------------------------------------------------------------------
 * Exportar e importar los ajustes en un archivo JSON.
 * ---------------------------------------------------------------------- */

add_action( 'admin_post_mt_correo_exportar', 'mt_correo_exportar' );
add_action( 'admin_post_mt_correo_importar', 'mt_correo_importar' );

/** Descarga los ajustes del plugin como archivo JSON. */
function mt_correo_exportar() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'No autorizado', 403 );
	}
	check_admin_referer( 'mt_correo_exportar' );
	$datos = array(
		'plugin'    => 'mt-correo-protegido',
		'version'   => MT_CORREO_VERSION,
		'exportado' => gmdate( 'c' ),
		'sitio'     => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
		'ajustes'   => mt_correo_ajustes_exportables(),
	);
	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="mt-correo-protegido-ajustes-' . gmdate( 'Y-m-d' ) . '.json"' );
	header( 'X-Content-Type-Options: nosniff' );
	echo wp_json_encode( $datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON descargado como archivo adjunto.
	exit;
}

/** Lee un archivo JSON exportado por este plugin y aplica sus ajustes (siempre saneados). */
function mt_correo_importar() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'No autorizado', 403 );
	}
	check_admin_referer( 'mt_correo_importar' );
	$error   = '';
	$archivo = isset( $_FILES['mt_correo_archivo'] ) && is_array( $_FILES['mt_correo_archivo'] ) ? $_FILES['mt_correo_archivo'] : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Solo se lee el archivo temporal; su contenido se valida abajo.
	$tmp     = isset( $archivo['tmp_name'] ) ? (string) $archivo['tmp_name'] : '';

	if ( '' === $tmp || ! isset( $archivo['error'] ) || UPLOAD_ERR_OK !== (int) $archivo['error'] || ! is_uploaded_file( $tmp ) ) {
		$error = 'No se ha recibido ningún archivo.';
	} elseif ( (int) $archivo['size'] > 1048576 ) {
		$error = 'El archivo es demasiado grande (máximo 1 MB).';
	} else {
		$json = json_decode( (string) file_get_contents( $tmp ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Archivo temporal de la subida.
		if ( ! is_array( $json ) || ! isset( $json['plugin'], $json['ajustes'] ) || ! is_array( $json['ajustes'] ) ) {
			$error = 'El archivo no es una exportación válida de MT Correo Protegido.';
		} elseif ( 'mt-correo-protegido' !== $json['plugin'] ) {
			$error = 'Este archivo es de otro plugin (' . sanitize_key( (string) $json['plugin'] ) . '), no de MT Correo Protegido.';
		} else {
			$error = (string) mt_correo_ajustes_importar( $json['ajustes'] );
		}
	}

	set_transient(
		'mt_correo_json_aviso_' . get_current_user_id(),
		'' === $error ? array( 'success', 'Ajustes importados. Revísalos antes de seguir.' ) : array( 'error', $error ),
		120
	);
	wp_safe_redirect( admin_url( 'options-general.php?page=mt-correo' ) . '#mt_correo-json' );
	exit;
}

/** Sección «Exportar e importar ajustes» de la pantalla de ajustes (fuera de otros formularios). */
function mt_correo_seccion_json() {
	$aviso = get_transient( 'mt_correo_json_aviso_' . get_current_user_id() );
	delete_transient( 'mt_correo_json_aviso_' . get_current_user_id() );
	?>
	<h2 class="title" id="mt_correo-json">Exportar e importar ajustes</h2>
	<?php if ( is_array( $aviso ) && 2 === count( $aviso ) ) : ?>
		<div class="notice notice-<?php echo 'success' === $aviso[0] ? 'success' : 'error'; ?> inline"><p><?php echo esc_html( $aviso[1] ); ?></p></div>
	<?php endif; ?>
	<p>Guarda una copia de los ajustes en un archivo <code>.json</code> o cárgala en otro sitio. <strong>Por seguridad, el archivo no incluye el correo ni la Secret Key:</strong> después de importar, escríbelos a mano.</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-right:16px">
		<?php wp_nonce_field( 'mt_correo_exportar' ); ?>
		<input type="hidden" name="action" value="mt_correo_exportar">
		<button type="submit" class="button">Descargar ajustes (.json)</button>
	</form>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" style="display:inline-block" onsubmit="return confirm('Los ajustes actuales se sustituirán por los del archivo. ¿Seguir?');">
		<?php wp_nonce_field( 'mt_correo_importar' ); ?>
		<input type="hidden" name="action" value="mt_correo_importar">
		<label for="mt_correo-archivo" class="screen-reader-text">Archivo de ajustes</label>
		<input id="mt_correo-archivo" type="file" name="mt_correo_archivo" accept=".json,application/json" required>
		<button type="submit" class="button">Importar</button>
	</form>
	<p class="description">Solo se aceptan archivos exportados por MT Correo Protegido (máximo 1 MB). Todo se vuelve a validar al importar, como si lo guardaras a mano.</p>
	<?php
}

/** Ajustes que se exportan: nunca el correo ni la Secret Key. */
function mt_correo_ajustes_exportables() {
	return array(
		'sitekey'      => (string) get_option( 'mt_correo_sitekey', '' ),
		'borrar_datos' => (int) get_option( 'mt_correo_borrar_datos', 0 ),
	);
}

/**
 * Aplica los ajustes importados con los mismos filtros de register_setting().
 * El correo y la Secret Key se ignoran aunque el archivo los traiga.
 *
 * @param array $datos Ajustes del archivo.
 * @return string Error o ''.
 */
function mt_correo_ajustes_importar( $datos ) {
	if ( ! has_filter( 'sanitize_option_mt_correo_sitekey' ) ) {
		return 'No se han podido validar los ajustes: no se ha importado nada.';
	}
	if ( isset( $datos['sitekey'] ) && is_scalar( $datos['sitekey'] ) && '' !== trim( (string) $datos['sitekey'] ) ) {
		update_option( 'mt_correo_sitekey', (string) $datos['sitekey'] );
	}
	if ( isset( $datos['borrar_datos'] ) ) {
		update_option( 'mt_correo_borrar_datos', empty( $datos['borrar_datos'] ) ? 0 : 1 );
	}
	return '';
}
