<?php
/**
 * Kaldırma: köprünün bıraktığı seçenekleri temizle.
 *
 * @package LegacyRestApiBridge
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'lrab_aktif' );
delete_option( 'lrab_surumler' );
delete_option( 'lrab_son_hata' );
delete_option( 'lrab_kurulum_zamani' );
