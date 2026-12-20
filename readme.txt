=== Taspinar Legacy API Bridge for WooCommerce ===
Contributors: nuhtaspinar
Tags: woocommerce, legacy api, rest api, wc-api, compatibility
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 8.1
Requires Plugins: woocommerce
Stable tag: 0.2.3
License: GPLv3
License URI: http://www.gnu.org/licenses/gpl-3.0.html

Keeps the retired WooCommerce legacy REST API (v1/v2/v3) alive on modern PHP, with per-version switches and a diagnostics panel.

== Description ==

WooCommerce removed the legacy REST API (`/wc-api/v1`, `/wc-api/v2`, `/wc-api/v3`) in version 9.0. The official companion plugin keeps it alive, but many stores report: a critical error on activation, PHP 8.3 deprecation noise, and no way to turn the endpoints off.

This plugin is a maintained fork (GPL-3.0, credits to WooCommerce) that adds what those stores asked for:

* **Per-version switches** — v1, v2 and v3 can be enabled or disabled independently.
* **Master switch** — turn the whole bridge off without deactivating the plugin.
* **Clear 403 JSON** — a disabled version answers with `code: lrab_version_disabled` instead of a blank page or a fatal error.
* **Safe activation** — if WooCommerce is not active, the bridge does not fatal; it waits and shows an admin notice.
* **Diagnostics panel** — PHP / WordPress / WooCommerce versions, active versions, HPOS state, last error, install time.
* **Clean uninstall** — all options are removed when the plugin is deleted.

Who needs this: stores with integrations, ERP/accounting connectors, label printers or marketplace syncs that still call the legacy `wc-api` endpoints and broke when WooCommerce 9 removed them.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install the ZIP via *Plugins → Add New → Upload Plugin*.
2. Activate it. WooCommerce must be active.
3. Open **WooCommerce → Legacy API Köprüsü** and choose which API versions stay enabled.

== Frequently Asked Questions ==

= Does this replace the WooCommerce REST API v3 (wp-json/wc/v3)? =
No. `wp-json/wc/v3` is untouched. This bridge only serves the retired `wc-api/v1|v2|v3` endpoints.

= Is it compatible with HPOS? =
The legacy API reads posts-based order data. The diagnostics panel shows whether HPOS is enabled; if it is, legacy endpoints may return incomplete order data — exactly as the official plugin behaves.

= Why version switches? =
Most stores only need one version (usually v3). Serving v1 and v2 needlessly keeps deprecated code paths reachable; disabling them reduces attack surface.

== Screenshots ==

1. Settings page with master switch, per-version switches and the diagnostics panel.
2. Example 403 response for a disabled version.

== Changelog ==

= 0.2.3 =
* Removed the opt-in filter that could re-enable customer writes; remote customer create/edit/delete/bulk routes are now permanently disabled (HTTP 403).
* Customer metadata in the ?filter[meta]=true response requires the list_users capability; sensitive keys (tokens, sessions, passwords, API keys) are never returned.
* v1 customer metadata now reads user meta only (no post meta fallback for WC_Customer objects).
* Tax rate queries use $wpdb->prepare() for the tax class filter.
* Development test files excluded from the distributed build; remaining test files guard against direct access.

= 0.2.2 =
* Input sanitization: GET, POST, JSON body and request headers are sanitized before they reach the dispatch filter (sanitize_text_field for plain values, wp_kses_post for rich text fields such as description, content and notes).
* XML response handler escapes the CDATA terminator so values cannot break the XML structure.

= 0.2.1 =
* Customer write operations (create, edit, delete, bulk) are now permanently disabled and always return 403; the opt-in filter was removed, so the plugin cannot perform remote administrative actions.
* Short description shortened to fit the 150-character limit.
* Plugin URI points to a working page.
* Removed direct loading of wp-admin/includes/admin.php and a deprecated get_terms() argument.
* Requires Plugins: woocommerce.

= 0.2.0 =
* Renamed to Taspinar Legacy API Bridge for WooCommerce (distinctive name, new slug).
* Added Requires Plugins: woocommerce header.
* Shortened the short description to 150 characters.
* Replaced deprecated get_terms() two-argument calls with the array signature (v2/v3 products API).
* Replaced direct loading of wp-admin/includes/admin.php with the specific user.php file needed by the API.
* Declared legacy API resource properties and allowed dynamic properties for third-party resources (PHP 8.2+ deprecation notices).
* Fixed customer metadata lookup in the meta filter (uses user meta for WC_Customer instead of post meta).

= 0.1.3 =
* readme: Tested up to 7.2; development tests excluded from the distributed build.

= 0.1.2 =
* Text domain unified to the plugin slug (Plugin Check: 482 occurrences fixed).
* Translators comments added for 150 placeholder strings (Plugin Check: I18n errors cleared).

= 0.1.1 =
* Plugin and author URIs made distinct (wordpress.org submission requirement).


= 0.1.1 =
* Fork of the official WooCommerce Legacy REST API plugin (1.0.6), GPL-3.0.
* Added: master switch and per-version switches (v1/v2/v3).
* Added: 403 JSON response with `lrab_version_disabled` for disabled versions.
* Added: safe activation when WooCommerce is missing (admin notice, no fatal).
* Added: diagnostics panel and uninstall cleanup.

== Upgrade Notice ==

= 0.1.1 =
First release of the maintained fork with per-version switches and diagnostics.
