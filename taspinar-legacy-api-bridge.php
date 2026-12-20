<?php
/**
 * Plugin Name: Taspinar Legacy API Bridge for WooCommerce
 * Plugin URI: https://xrechnungprofi.de/woocommerce-legacy-rest-api
 * Description: Keeps the retired WooCommerce legacy REST API (v1 / v2 / v3) alive on modern PHP and WooCommerce, with per-version switches, safe activation and a built-in diagnostics panel. Fork of the official "WooCommerce Legacy REST API" plugin (GPL-3.0).
 * Version: 0.2.3
 * Author: Nuh Taşpınar
 * Author URI: https://profiles.wordpress.org/nuhtaspinar/
 * License: GPL-3.0
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: taspinar-legacy-api-bridge-for-woocommerce
 * Domain Path: /i18n/languages/
 * Requires at least: 6.2
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 10.4
 *
 * @package LegacyRestApiBridge
 */

defined( 'ABSPATH' ) || exit;

define( 'LRAB_SURUM', '0.2.3' );
define( 'LRAB_DOSYA', __FILE__ );
define( 'LRAB_YOL', __DIR__ );

require_once __DIR__ . '/includes/class-lrab-guard.php';

LRAB_Guard::kancalar();

require_once __DIR__ . '/includes/class-wc-legacy-rest-api-plugin.php';
WC_Legacy_REST_API_Plugin::register_hook_handlers( __FILE__ );
