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
 * Creates a top-level tab under WooCommerce > Settings.
 */
class SettingsTab extends \WC_Settings_Page {

	/**
	 * Settings ID.
	 */
	const SETTINGS_ID = 'payment_91app';

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->id    = self::SETTINGS_ID;
		$this->label = __( '91APP Payments', 'wpbr-91app-pay-pages' );

		add_action( 'woocommerce_settings_' . $this->id, array( $this, 'output' ) );
		add_action( 'woocommerce_settings_save_' . $this->id, array( $this, 'save' ) );
		add_action( 'admin_init', array( $this, 'redirect_default_section' ) );
		add_filter( 'woocommerce_get_sections_' . $this->id, array( $this, 'payment_sections' ), 10, 1 );

		parent::__construct();
	}

	/**
	 * Define sections for this tab.
	 *
	 * @param array $sections Existing sections.
	 * @return array
	 */
	public function payment_sections( $sections ) {
		unset( $sections[''] );
		if ( is_array( $sections ) && ! array_key_exists( 'payment', $sections ) ) {
			$sections['payment'] = __( '付款設定', 'wpbr-91app-pay-pages' );
		}
		return $sections;
	}

	/**
	 * Get settings for the payment section.
	 *
	 * @return array
	 */
	public function get_settings_for_payment_section() {
		return array(
			array(
				'title' => __( 'General Settings', 'wpbr-91app-pay-pages' ),
				'type'  => 'title',
				'id'    => 'payment_91app_general_settings',
			),
			array(
				'title'    => __( 'Debug Log', 'wpbr-91app-pay-pages' ),
				'type'     => 'checkbox',
				'default'  => 'yes',
				'desc'     => __( 'Log 91APP payment message', 'wpbr-91app-pay-pages' ),
				/* translators:  %s is the WooCommerce log page url */
				'desc_tip' => sprintf( __( 'You Can find logs with source name <strong>wpbr-91app-pay-pages</strong> at <strong>WooCommerce -> Status -> Logs</strong>. %s', 'wpbr-91app-pay-pages' ), $this->get_log_link() ),
				'id'       => 'payment_91app_debug_log_enabled',
			),
			array(
				'type' => 'sectionend',
				'id'   => 'payment_91app_general_settings',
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
				'title' => __( 'API Settings', 'wpbr-91app-pay-pages' ),
				'type' => 'title',
				'id' => 'payment_91app_api_settings',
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
		);
	}

	/**
	 * Redirect to default section when no section is specified.
	 *
	 * @return void
	 */
	public function redirect_default_section() {
		global $pagenow;

		if ( 'admin.php' !== $pagenow ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$page    = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		$tab     = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '';
		$section = isset( $_GET['section'] ) ? sanitize_text_field( wp_unslash( $_GET['section'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( 'wc-settings' === $page && self::SETTINGS_ID === $tab && empty( $section ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=wc-settings&tab=' . self::SETTINGS_ID . '&section=payment' ) );
			exit;
		}
	}

	/**
	 * Output the settings page.
	 *
	 * @return void
	 */
	public function output() {
		global $current_section;

		if ( 'payment' !== $current_section ) {
			return;
		}

		$settings = $this->get_settings( $current_section );
		\WC_Admin_Settings::output_fields( $settings );
	}

	/**
	 * Save the settings.
	 *
	 * @return void
	 */
	public function save() {
		global $current_section;

		if ( 'payment' !== $current_section ) {
			return;
		}

		$settings = $this->get_settings( $current_section );
		\WC_Admin_Settings::save_fields( $settings );
	}

	/**
	 * Get debug logs url.
	 */
	private function get_log_link() {
		return '<a href="' . esc_url( admin_url( 'admin.php?page=wc-status&tab=logs' ) ) . '" target="_blank">' . __( 'View logs', 'wpbr-91app-pay-pages' ) . '</a>';
	}
}
