<?php
/**
 * Köprü koruması: açma/kapama, sürüm bazlı anahtarlar, güvenli etkinleştirme,
 * tanılama paneli.
 *
 * @package LegacyRestApiBridge
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ayarların ve tanılamanın tek merkezi.
 */
class LRAB_Guard {

	public const OPSIYON_AKTIF    = 'lrab_aktif';
	public const OPSIYON_SURUMLER = 'lrab_surumler';
	public const OPSIYON_SON_HATA = 'lrab_son_hata';
	public const OPSIYON_KURULUM  = 'lrab_kurulum_zamani';
	public const YETKI            = 'manage_woocommerce';
	public const NONCE            = 'lrab_ayar_kaydet';

	/**
	 * Varsayılan sürüm anahtarları (hepsi AÇIK — eski davranışı bozmamak için).
	 *
	 * @return array<string,string>
	 */
	public static function varsayilan_surumler(): array {
		return array(
			'v1' => 'yes',
			'v2' => 'yes',
			'v3' => 'yes',
		);
	}

	/**
	 * Ana açma/kapama. Varsayılan: açık.
	 */
	public static function aktif(): bool {
		return 'no' !== get_option( self::OPSIYON_AKTIF, 'yes' );
	}

	/**
	 * Sürüm anahtarları (v1/v2/v3 => 'yes'|'no').
	 *
	 * @return array<string,string>
	 */
	public static function surumler(): array {
		$kayit = get_option( self::OPSIYON_SURUMLER, array() );
		if ( ! is_array( $kayit ) ) {
			$kayit = array();
		}
		return array_merge( self::varsayilan_surumler(), $kayit );
	}

	/**
	 * Belirtilen sürüm açık mı?
	 *
	 * @param int $surum 1, 2 veya 3.
	 */
	public static function surum_acik( int $surum ): bool {
		if ( ! self::aktif() ) {
			return false;
		}
		$surumler = self::surumler();
		$anahtar  = 'v' . $surum;
		if ( ! array_key_exists( $anahtar, $surumler ) ) {
			return false;
		}
		return 'yes' === $surumler[ $anahtar ];
	}

	/**
	 * WooCommerce etkin mi?
	 */
	public static function wc_var(): bool {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Kancaları bağla.
	 */
	public static function kancalar(): void {
		register_activation_hook( LRAB_DOSYA, array( __CLASS__, 'etkinlestir' ) );
		register_deactivation_hook( LRAB_DOSYA, array( __CLASS__, 'devre_disi' ) );
		add_action( 'admin_notices', array( __CLASS__, 'uyarilari_bas' ) );
		add_action( 'admin_menu', array( __CLASS__, 'menu_ekle' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( LRAB_DOSYA ), array( __CLASS__, 'eylem_baglantilari' ) );
	}

	/**
	 * Etkinleştirme: WooCommerce yoksa ÖLÜMCÜL HATA verme, not düş ve çık.
	 */
	public static function etkinlestir(): void {
		update_option( self::OPSIYON_KURULUM, gmdate( 'c' ) );
		if ( ! self::aktif_opsiyon_yaz() ) {
			update_option( self::OPSIYON_AKTIF, 'yes' );
		}
		update_option( self::OPSIYON_SURUMLER, self::surumler() );

		if ( ! self::wc_var() ) {
			update_option( self::OPSIYON_SON_HATA, 'WooCommerce bulunamadı; köprü beklemede. WooCommerce etkinleştirildiğinde çalışacak.' );
			return;
		}
		delete_option( self::OPSIYON_SON_HATA );
	}

	/**
	 * Var olan bir değer dönüyor mu (update_option'ı gereksiz çağırmamak için).
	 */
	private static function aktif_opsiyon_yaz(): bool {
		return false !== get_option( self::OPSIYON_AKTIF, false );
	}

	/**
	 * Devre dışı bırakma.
	 */
	public static function devre_disi(): void {
		// Ayarlar silinmez; kullanıcı tekrar açtığında kaldığı yerden devam eder.
	}

	/**
	 * Yönetici uyarıları.
	 */
	public static function uyarilari_bas(): void {
		if ( ! current_user_can( self::YETKI ) ) {
			return;
		}
		if ( ! self::wc_var() ) {
			echo '<div class="notice notice-error"><p><b>Legacy REST API Bridge:</b> '
				. esc_html__( 'WooCommerce etkin değil. Köprü, WooCommerce etkinleştirilene kadar istek sunmaz.', 'taspinar-legacy-api-bridge-for-woocommerce' )
				. '</p></div>';
			return;
		}
		$son = (string) get_option( self::OPSIYON_SON_HATA, '' );
		if ( '' !== $son ) {
			echo '<div class="notice notice-warning"><p><b>Legacy REST API Bridge:</b> ' . esc_html( $son ) . '</p></div>';
		}
		$surumler = self::surumler();
		$acik     = array_keys( array_filter( $surumler, static fn( $d ) => 'yes' === $d ) );
		if ( empty( $acik ) ) {
			echo '<div class="notice notice-warning"><p><b>Legacy REST API Bridge:</b> '
				. esc_html__( 'Bütün sürümler kapalı — hiçbir legacy istek sunulmuyor.', 'taspinar-legacy-api-bridge-for-woocommerce' )
				. '</p></div>';
		}
	}

	/**
	 * Ayarlar sayfası (WooCommerce menüsü altında).
	 */
	public static function menu_ekle(): void {
		add_submenu_page(
			'woocommerce',
			__( 'Legacy REST API Bridge', 'taspinar-legacy-api-bridge-for-woocommerce' ),
			__( 'Legacy API Köprüsü', 'taspinar-legacy-api-bridge-for-woocommerce' ),
			self::YETKI,
			'lrab-ayarlar',
			array( __CLASS__, 'sayfa_ciz' )
		);
	}

	/**
	 * Eklenti satırından ayarlara kısayol.
	 *
	 * @param array<int,string> $baglar Mevcut bağlantılar.
	 * @return array<int,string>
	 */
	public static function eylem_baglantilari( array $baglar ): array {
		$url      = admin_url( 'admin.php?page=lrab-ayarlar' );
		$baglar[] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Ayarlar', 'taspinar-legacy-api-bridge-for-woocommerce' ) . '</a>';
		return $baglar;
	}

	/**
	 * Ayarları kaydet (POST).
	 */
	public static function kaydet(): bool {
		if ( ! current_user_can( self::YETKI ) ) {
			return false;
		}
		$nonce = isset( $_POST['lrab_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['lrab_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE ) ) {
			return false;
		}

		$aktif = isset( $_POST['lrab_aktif'] ) ? 'yes' : 'no';
		update_option( self::OPSIYON_AKTIF, $aktif );

		$surumler = array();
		foreach ( array( 'v1', 'v2', 'v3' ) as $anahtar ) {
			$surumler[ $anahtar ] = isset( $_POST[ 'lrab_' . $anahtar ] ) ? 'yes' : 'no';
		}
		update_option( self::OPSIYON_SURUMLER, $surumler );
		return true;
	}

	/**
	 * Tanılama verisi.
	 *
	 * @return array<string,mixed>
	 */
	public static function tanilama(): array {
		global $wp_version;
		return array(
			'kopru_surum'    => defined( 'LRAB_SURUM' ) ? LRAB_SURUM : '?',
			'php'            => PHP_VERSION,
			'wp'             => isset( $wp_version ) ? $wp_version : '?',
			'wc'             => defined( 'WC_VERSION' ) ? WC_VERSION : ( self::wc_var() ? 'bilinmiyor' : 'yok' ),
			'wc_etkin'       => self::wc_var(),
			'kopru_aktif'    => self::aktif(),
			'surumler'       => self::surumler(),
			'json'           => function_exists( 'wp_json_encode' ) ? 'var' : 'yok',
			'hpos'           => self::hpos(),
			'son_hata'       => (string) get_option( self::OPSIYON_SON_HATA, '' ),
			'kurulum'        => (string) get_option( self::OPSIYON_KURULUM, '' ),
		);
	}

	/**
	 * HPOS etkin mi (varsa).
	 */
	public static function hpos(): string {
		if ( ! class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) ) {
			return 'bilinmiyor';
		}
		return \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ? 'açık' : 'kapalı';
	}

	/**
	 * Ayarlar sayfası içeriği.
	 */
	public static function sayfa_ciz(): void {
		$kaydedildi = false;
		if ( isset( $_POST['lrab_kaydet'] ) ) {
			$kaydedildi = self::kaydet();
		}
		$surumler = self::surumler();
		$t        = self::tanilama();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Legacy REST API Bridge', 'taspinar-legacy-api-bridge-for-woocommerce' ); ?></h1>
			<?php if ( $kaydedildi ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Ayarlar kaydedildi.', 'taspinar-legacy-api-bridge-for-woocommerce' ); ?></p></div>
			<?php endif; ?>
			<form method="post">
				<?php wp_nonce_field( self::NONCE, 'lrab_nonce' ); ?>
				<h2><?php esc_html_e( 'Ana anahtar', 'taspinar-legacy-api-bridge-for-woocommerce' ); ?></h2>
				<p>
					<label>
						<input type="checkbox" name="lrab_aktif" value="1" <?php checked( self::aktif() ); ?> />
						<?php esc_html_e( 'Köprü açık (kapatırsan hiçbir legacy istek sunulmaz)', 'taspinar-legacy-api-bridge-for-woocommerce' ); ?>
					</label>
				</p>
				<h2><?php esc_html_e( 'Sürüm anahtarları', 'taspinar-legacy-api-bridge-for-woocommerce' ); ?></h2>
				<p>
					<?php foreach ( array( 'v1', 'v2', 'v3' ) as $anahtar ) : ?>
						<label style="margin-right:18px">
							<input type="checkbox" name="lrab_<?php echo esc_attr( $anahtar ); ?>" value="1" <?php checked( 'yes', $surumler[ $anahtar ] ); ?> />
							<?php echo esc_html( strtoupper( $anahtar ) ); ?>
						</label>
					<?php endforeach; ?>
				</p>
				<p class="description"><?php esc_html_e( 'Kapatılan sürüme gelen istek 403 ve açıklayıcı JSON ile yanıtlanır.', 'taspinar-legacy-api-bridge-for-woocommerce' ); ?></p>
				<p><button class="button button-primary" name="lrab_kaydet" value="1"><?php esc_html_e( 'Kaydet', 'taspinar-legacy-api-bridge-for-woocommerce' ); ?></button></p>
			</form>
			<h2><?php esc_html_e( 'Tanılama', 'taspinar-legacy-api-bridge-for-woocommerce' ); ?></h2>
			<table class="widefat striped" style="max-width:720px">
				<tbody>
				<?php foreach ( $t as $ad => $deger ) : ?>
					<tr>
						<td style="width:180px"><b><?php echo esc_html( $ad ); ?></b></td>
						<td><?php echo esc_html( is_array( $deger ) ? wp_json_encode( $deger ) : (string) $deger ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Köprü devre dışıysa legacy sunucunun hiç kurulmaması için.
	 */
	public static function kopru_calisir(): bool {
		return self::aktif() && self::wc_var();
	}

	/**
	 * Uzak müşteri yazma işlemleri (oluştur/düzenle/sil) varsayılan olarak KAPALI.
	 *
	 * WordPress.org incelemesi uzak yönetim yeteneğini "remote administration" sayıyor;
	 * bu yüzden müşteri oluşturma/düzenleme/silme uçları her zaman 403 döner.
	 */
	public static function musteri_yazma_izni(): bool {
		// Uzak müşteri yazma/silme yeteneği kalıcı olarak kapatıldı.
		// Filtre kaldırıldı: hiçbir eklenti/entegrasyon bu yolu yeniden açamaz.
		return false;
	}


	/**
	 * İstek verisini (GET/POST/JSON gövde) özyinelemeli temizler.
	 *
	 * Kural: metin alanları sanitize_text_field(), zengin metin alanları wp_kses_post().
	 * Sayı/bool/null olduğu gibi kalır. Anahtarlar DEĞİŞTİRİLMEZ (API sözleşmesi bozulmasın).
	 *
	 * @param mixed  $deger   Temizlenecek değer.
	 * @param string $anahtar Üst anahtar adı (zengin alan tespiti için).
	 * @return mixed
	 */
	public static function sanitize_deep( $deger, $anahtar = '' ) {
		if ( is_array( $deger ) ) {
			$temiz = array();
			foreach ( $deger as $k => $v ) {
				$temiz[ $k ] = self::sanitize_deep( $v, is_string( $k ) ? $k : $anahtar );
			}
			return $temiz;
		}
		if ( is_object( $deger ) ) {
			return self::sanitize_deep( (array) $deger, $anahtar );
		}
		if ( is_string( $deger ) ) {
			$zengin = array( 'description', 'short_description', 'content', 'post_content', 'post_excerpt', 'note', 'customer_note', 'message', 'reason', 'excerpt' );
			if ( in_array( strtolower( (string) $anahtar ), $zengin, true ) ) {
				return wp_kses_post( $deger );
			}
			return sanitize_text_field( $deger );
		}
		return $deger;
	}

	/**
	 * Başlık değerlerini temizler (X-* başlıkları dispatch argümanlarına gidiyor).
	 *
	 * @param array $basliklar Başlık listesi.
	 * @return array
	 */
	public static function sanitize_headers( $basliklar ) {
		if ( ! is_array( $basliklar ) ) {
			return array();
		}
		foreach ( $basliklar as $k => $v ) {
			$basliklar[ $k ] = is_string( $v ) ? sanitize_text_field( $v ) : $v;
		}
		return $basliklar;
	}

}
