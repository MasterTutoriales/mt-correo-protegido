// SPDX-FileCopyrightText: 2026 Angel I. Matos Rivas <https://mastertutoriales.com>
// SPDX-License-Identifier: GPL-3.0-or-later

(function () {
	'use strict';

	var cfg = window.mtCorreoCfg;
	if (!cfg || !cfg.sitekey || !cfg.endpoint || !cfg.txt) {
		return;
	}

	// El correo recibido se valida otra vez antes de mostrarlo.
	var EMAIL_RE = /^[A-Za-z0-9._%+\-]{1,64}@[A-Za-z0-9.\-]{1,253}\.[A-Za-z]{2,24}$/;
	var MAX_INTENTOS = 3;
	var cargado = false;

	function cajas() {
		return Array.prototype.slice.call(document.querySelectorAll('[data-mt-correo]'));
	}

	function mostrarCorreo(estado, email) {
		// Solo textContent y propiedades del DOM: nunca innerHTML.
		var enlace = document.createElement('a');
		enlace.href = 'mailto:' + email;
		enlace.textContent = email;
		estado.textContent = cfg.txt.correo + ' ';
		estado.appendChild(enlace);
	}

	function pedirCorreo(ctx, token) {
		ctx.estado.textContent = cfg.txt.comprobando;

		fetch(cfg.endpoint, {
			method: 'POST',
			credentials: 'omit',
			cache: 'no-store',
			headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
			body: JSON.stringify({ token: token })
		}).then(function (resp) {
			return resp.json().then(function (data) {
				return { ok: resp.ok, status: resp.status, data: data };
			});
		}).then(function (res) {
			if (res.ok && res.data && typeof res.data.email === 'string' && EMAIL_RE.test(res.data.email)) {
				ctx.hecho = true;
				mostrarCorreo(ctx.estado, res.data.email);
				try { window.turnstile.remove(ctx.id); } catch (e) { /* sin efecto */ }
				ctx.widget.hidden = true;
				return;
			}
			fallo(ctx, res.status === 429);
		}).catch(function () {
			fallo(ctx, false);
		});
	}

	function fallo(ctx, limite) {
		if (limite) {
			ctx.estado.textContent = cfg.txt.limite;
			return; // Sin reintentos automáticos.
		}
		ctx.estado.textContent = cfg.txt.error;
		if (ctx.intentos < MAX_INTENTOS) {
			try { window.turnstile.reset(ctx.id); } catch (e) { /* sin efecto */ }
		}
	}

	function preparar(caja) {
		if (caja.getAttribute('data-mt-listo')) {
			return;
		}
		var estado = caja.querySelector('.mt-correo-estado');
		var widget = caja.querySelector('.mt-correo-widget');
		if (!estado || !widget || !window.turnstile) {
			return;
		}
		caja.setAttribute('data-mt-listo', '1');

		var ctx = { estado: estado, widget: widget, id: null, intentos: 0, hecho: false };

		ctx.id = window.turnstile.render(widget, {
			sitekey: cfg.sitekey,
			action: cfg.action,
			language: 'es',
			callback: function (token) {
				if (ctx.hecho) {
					return;
				}
				ctx.intentos += 1;
				if (ctx.intentos > MAX_INTENTOS) {
					ctx.estado.textContent = cfg.txt.error;
					return;
				}
				pedirCorreo(ctx, token);
			},
			'error-callback': function () {
				if (!ctx.hecho) {
					ctx.estado.textContent = cfg.txt.nocarga;
				}
				return true;
			},
			'expired-callback': function () {
				if (!ctx.hecho && ctx.intentos < MAX_INTENTOS) {
					try { window.turnstile.reset(ctx.id); } catch (e) { /* sin efecto */ }
				}
			}
		});
	}

	// Cloudflare llama a esta función cuando api.js termina de cargar.
	window.mtCorreoOnload = function () {
		cargado = true;
		cajas().forEach(preparar);
	};

	// Si otro plugin ya había cargado Turnstile y la llamada anterior no llega, se inicia igualmente.
	window.addEventListener('load', function () {
		window.setTimeout(function () {
			if (!cargado && window.turnstile) {
				window.mtCorreoOnload();
			}
		}, 1500);
	});

	// Si api.js no llega (bloqueador, red), se avisa al visitante.
	window.setTimeout(function () {
		if (cargado) {
			return;
		}
		cajas().forEach(function (caja) {
			var estado = caja.querySelector('.mt-correo-estado');
			if (estado) {
				estado.textContent = cfg.txt.nocarga;
			}
		});
	}, 12000);
})();
