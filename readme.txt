=== MT Correo Protegido ===
Tags: email, turnstile, cloudflare, anti-spam, contact
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.4.0
License: GPL-3.0-or-later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Shows the contact email address only after a Cloudflare Turnstile check that is verified on the server.

== Description ==

MT Correo Protegido keeps the contact email address out of the page HTML, so that address harvesters cannot collect it. The [mt_correo] shortcode shows a Cloudflare Turnstile widget. When the visitor passes the check, the browser sends the Turnstile token to the site, the site verifies it with Cloudflare using the secret key, and only then returns the address.

Security:

* The email address is never written in the page HTML.
* The Turnstile token is verified on the server with the secret key.
* The token must belong to this site and to this use (action "mt_correo").
* Each token works once and expires after 5 minutes (enforced by Cloudflare).
* At most 10 attempts every 10 minutes per IP address. The IP address is not stored: only a salted hash is used.
* The secret key is never shown on the settings screen and never sent to the browser.
* No dependency on other plugins.

Limits: a program that passes Turnstile the way a person does gets the address. No captcha can prevent that.

== External services ==

This plugin uses Cloudflare Turnstile, a service that checks that the visitor is a person, to protect the email address.

* In the browser: on the page with the [mt_correo] shortcode, the Turnstile script (https://challenges.cloudflare.com/turnstile/v0/api.js) is loaded from Cloudflare. Cloudflare receives the usual browser data, such as IP address, user agent and the page URL, and signals needed to tell people from bots. Cloudflare requires this script to be loaded from its own server, unmodified.
* On the server: when the visitor passes the check, the site sends the Turnstile token and the secret key to https://challenges.cloudflare.com/turnstile/v0/siteverify to confirm the token. No other data is sent.
* Service provider: Cloudflare, Inc. Terms: https://www.cloudflare.com/website-terms/ Privacy policy: https://www.cloudflare.com/privacypolicy/

== Installation ==

1. Plugins > Add New > Upload Plugin > choose mt-correo-protegido.zip > Activate.
2. Settings > MT Correo Protegido: enter the email address, the Turnstile Site Key and the Secret Key, then save.
3. On the contact page, add a "Shortcode" block with: [mt_correo]

To test it: open the contact page in a private window, view the page source and search for the address (it must not be there), then pass the check (the address appears).

== Uninstall ==

By default, deleting the plugin keeps its settings for a future reinstall. To delete every trace, tick "Al eliminar el plugin, borrar todos sus datos" at the end of the settings page before deleting the plugin. This removes the email address, both Turnstile keys and the attempt counters. Deactivating or updating the plugin never deletes data.

== Changelog ==

= 2.4.0 =
* The contact e-mail address and the Turnstile secret key are now stored encrypted in the database (libsodium secretbox, key derived with HKDF from the WordPress security keys in wp-config.php, with a context unique to this plugin). A database dump or export alone no longer reveals them.
* The e-mail address is no longer autoloaded on every page.
* Existing plain-text values are encrypted automatically the first time the new version runs; nothing has to be typed again.
* If the WordPress security keys change, the plugin cannot read the stored values: it stops showing the address and the settings screen asks to type them again.

= 2.3.1 =
* Restored from the signed 2.2.2 release: full GPL-3.0-or-later notice, SPDX tags, Update URI: false and author; settings tables are no longer marked as layout tables (SonarQube Cloud: Web:S5258).
* GitHub links point to the shared repository: https://github.com/MasterTutoriales/mt-plugins
* LICENSE file included in the zip.

= 2.3.0 =
* Export and import settings as a JSON file (Ajustes › MT Correo Protegido › Exportar e importar ajustes). Imported values go through the same validation as the settings form. For security the file never contains the e-mail address or the Turnstile secret key.

= 2.2.2 =
* Code quality fixes from SonarQube Cloud (no security issues).
* Full GPL-3.0-or-later notice, SPDX tags, Update URI: false and GitHub links restored.

= 2.2.1 =
* Accessibility of the settings screen: settings tables are no longer marked as layout tables (SonarQube Cloud: Web:S5258).

= 2.2.0 =
* New "Desinstalación" setting: optionally delete all plugin data, including the secret key and the attempt counters, when the plugin is deleted.
* Readme in English with "Tested up to" and an "External services" section; the two required Cloudflare addresses are documented as intended exceptions for Plugin Check.

= 2.1.0 =
* MasterTutoriales header (logo, website and GitHub) on the settings screen and links in the plugin list.
* Licence GPL-3.0-or-later.

= 2.0.0 =
* Only the plugin's own Turnstile keys are used (no dependency on "Simple Cloudflare Turnstile").
* Site Key and Secret Key are required.

= 1.0.0 =
* First version.
