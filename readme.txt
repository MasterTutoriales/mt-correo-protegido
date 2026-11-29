=== MT Correo Protegido ===
Tags: email, contact, spam, turnstile, cloudflare
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.2.1
License: GPL-3.0-or-later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Shows the contact email only after a Cloudflare Turnstile check verified on the server, so bots cannot harvest it.

== Description ==

* Shortcode [mt_correo] shows a Cloudflare Turnstile check where the email should appear. The address is not written in the page.
* After the visitor passes Cloudflare Turnstile, the server verifies the token and only then returns the address.
* Settings > MT Correo Protegido: email address and Turnstile keys.

== External services ==

This plugin uses Cloudflare Turnstile to tell people from bots.

* Service: Cloudflare Turnstile. The browser loads https://challenges.cloudflare.com/turnstile/v0/api.js and the server checks the result at https://challenges.cloudflare.com/turnstile/v0/siteverify
* When: only on pages with the [mt_correo] shortcode, when the visitor asks to see the email.
* Data: the browser sends Cloudflare data needed for the check (IP address, browser data); the server sends the Turnstile token and the secret key.
* Terms: https://www.cloudflare.com/website-terms/
* Privacy: https://www.cloudflare.com/turnstile-privacy-policy/

== Installation ==

1. Plugins > Add New > Upload Plugin > choose mt-correo-protegido.zip > Activate.
2. Settings > MT Correo Protegido: email address, Turnstile site key and secret key.
3. Add the [mt_correo] shortcode where the email should appear.

== Uninstall ==

By default, deleting the plugin keeps its settings. To delete everything, tick "Al eliminar el plugin, borrar todos sus datos" at the end of the settings page and save before deleting the plugin. This removes the email address, the Turnstile keys and the rest of the stored settings. Deactivating or updating the plugin never deletes data.

== Changelog ==

= 2.2.1 =
* Full GPL-3.0-or-later notice and SPDX tags in every file; Update URI: false.
* GitHub links now point to the plugin repository.

= 2.2.0 =
* New "Desinstalación" setting: optionally delete all data when the plugin is deleted.
* Readme for Plugin Check.

= 2.1.0 =
* MasterTutoriales header (logo, website and GitHub) on the settings screen and links in the plugin list.
* Licence GPL-3.0-or-later.
