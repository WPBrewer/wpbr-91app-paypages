<?php
/**
 * SettingsTab class file
 *
 * @package wpbr-91app-pay-pages
 */

namespace WPBrewer\Payment91\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * SettingsTab class for 91APP Payments shared settings.
 * Creates a settings section under WooCommerce > Settings > Payments.
 */
class SettingsTab {

	/**
	 * Settings ID.
	 */
	const SETTINGS_ID = 'payment_91app';

	/**
	 * Single instance of this class.
	 *
	 * @var SettingsTab|null
	 */
	private static $instance = null;

	/**
	 * Get single instance of this class.
	 *
	 * @return SettingsTab
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialize the settings tab.
	 *
	 * @return void
	 */
	public static function init() {
		$instance = self::get_instance();

		// Add settings section under Payments tab.
		add_filter( 'woocommerce_get_sections_checkout', array( $instance, 'add_settings_section' ) );
		add_filter( 'woocommerce_get_settings_checkout', array( $instance, 'get_settings' ), 10, 2 );
	}

	/**
	 * Add settings section to WooCommerce Checkout/Payments tab.
	 *
	 * @param array $sections Existing sections.
	 * @return array
	 */
	public function add_settings_section( $sections ) {
		$sections[ self::SETTINGS_ID ] = __( '91APP Payments', 'wpbr-91app-pay-pages' );
		return $sections;
	}

	/**
	 * Get settings for the 91APP Payments section.
	 *
	 * @param array  $settings        Current settings array.
	 * @param string $current_section Current section ID.
	 * @return array
	 */
	public function get_settings( $settings, $current_section ) {
		if ( self::SETTINGS_ID !== $current_section ) {
			return $settings;
		}

		return array(
			array(
				'title' => __( '91APP Payments 設定', 'wpbr-91app-pay-pages' ),
				'type'  => 'title',
				'desc'  => sprintf(
					/* translators: %s: 91APP developer portal URL */
					__( '這些是所有 91APP 付款方式共用的 API 設定。請至 %s 取得 API 金鑰。', 'wpbr-91app-pay-pages' ),
					'<a href="https://developer.91app.com/docs/index.html" target="_blank">91APP 開發者入口</a>'
				),
				'id'    => 'payment_91app_api_settings',
			),

			array(
				'title'   => __( '測試模式', 'wpbr-91app-pay-pages' ),
				'type'    => 'checkbox',
				'desc'    => __( '啟用測試模式（使用測試環境 API）', 'wpbr-91app-pay-pages' ),
				'id'      => 'woocommerce_payment_91app_settings[test_mode]',
				'default' => 'yes',
			),

			array(
				'title'   => __( 'API Key', 'wpbr-91app-pay-pages' ),
				'type'    => 'text',
				'desc'    => __( '91APP Payments 提供的 N1 API KEY', 'wpbr-91app-pay-pages' ),
				'id'      => 'woocommerce_payment_91app_settings[api_key]',
				'default' => '',
			),

			array(
				'title'   => __( 'API Secret', 'wpbr-91app-pay-pages' ),
				'type'    => 'password',
				'desc'    => __( '91APP Payments 提供的 Shared Secret', 'wpbr-91app-pay-pages' ),
				'id'      => 'woocommerce_payment_91app_settings[api_secret]',
				'default' => '',
			),

			array(
				'type' => 'sectionend',
				'id'   => 'payment_91app_api_settings',
			),

			array(
				'title' => __( '訂單狀態設定', 'wpbr-91app-pay-pages' ),
				'type'  => 'title',
				'desc'  => __( '設定不同付款結果對應的訂單狀態', 'wpbr-91app-pay-pages' ),
				'id'    => 'payment_91app_order_status_settings',
			),

			array(
				'title'   => __( '待付款狀態', 'wpbr-91app-pay-pages' ),
				'type'    => 'select',
				'desc'    => __( '客戶前往付款時的訂單狀態', 'wpbr-91app-pay-pages' ),
				'id'      => 'woocommerce_payment_91app_settings[order_status_pending]',
				'default' => 'pending',
				'options' => array(
					'pending' => _x( '待付款', 'Order status', 'wpbr-91app-pay-pages' ),
					'on-hold' => _x( '保留中', 'Order status', 'wpbr-91app-pay-pages' ),
				),
			),

			array(
				'title'   => __( '付款成功狀態', 'wpbr-91app-pay-pages' ),
				'type'    => 'select',
				'desc'    => __( '付款成功後的訂單狀態', 'wpbr-91app-pay-pages' ),
				'id'      => 'woocommerce_payment_91app_settings[order_status_completed]',
				'default' => 'processing',
				'options' => array(
					'processing' => _x( '處理中', 'Order status', 'wpbr-91app-pay-pages' ),
					'completed'  => _x( '已完成', 'Order status', 'wpbr-91app-pay-pages' ),
				),
			),

			array(
				'title'   => __( '付款失敗狀態', 'wpbr-91app-pay-pages' ),
				'type'    => 'select',
				'desc'    => __( '付款失敗後的訂單狀態', 'wpbr-91app-pay-pages' ),
				'id'      => 'woocommerce_payment_91app_settings[order_status_failed]',
				'default' => 'failed',
				'options' => array(
					'failed'    => _x( '失敗', 'Order status', 'wpbr-91app-pay-pages' ),
					'cancelled' => _x( '已取消', 'Order status', 'wpbr-91app-pay-pages' ),
					'on-hold'   => _x( '保留中', 'Order status', 'wpbr-91app-pay-pages' ),
				),
			),

			array(
				'type' => 'sectionend',
				'id'   => 'payment_91app_order_status_settings',
			),

			array(
				'title' => __( '進階設定', 'wpbr-91app-pay-pages' ),
				'type'  => 'title',
				'id'    => 'payment_91app_advanced_settings',
			),

			array(
				'title'   => __( '除錯日誌', 'wpbr-91app-pay-pages' ),
				'type'    => 'checkbox',
				'desc'    => sprintf(
					/* translators: %s: log file path */
					__( '啟用除錯日誌。日誌位置: %s', 'wpbr-91app-pay-pages' ),
					'<code>wp-content/uploads/wc-logs/</code>'
				),
				'id'      => 'woocommerce_payment_91app_settings[debug]',
				'default' => 'no',
			),

			array(
				'type' => 'sectionend',
				'id'   => 'payment_91app_advanced_settings',
			),
		);
	}
}
