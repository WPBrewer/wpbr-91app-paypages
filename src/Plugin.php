<?php
/**
 * Plugin main class file
 *
 * @package wpbr-91app-paypages
 */

namespace WPBrewer\Payment91\PayPages;

use WPBrewer\Payment91\PayPages\Admin\OrderMetaBoxes;
use WPBrewer\Payment91\PayPages\Gateways\Payment91Response;
use WPBrewer\Payment91\PayPages\Gateways\CreditCard;
use WPBrewer\Payment91\PayPages\Gateways\ApplePay;
use WPBrewer\Payment91\PayPages\Gateways\Atm;
use WPBrewer\Payment91\PayPages\Gateways\Cvs;
use WPBrewer\Payment91\PayPages\Gateways\Installment;
use WPBrewer\Payment91\PayPages\Settings\SettingsTab;
use WPBrewer\Payment91\PayPages\Utils\OrderMeta;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin main class for handling all payment related processes.
 */
class Plugin {

	/**
	 * Single instance of this class.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Whether or not logging is enabled.
	 *
	 * @var boolean
	 */
	public static $log_enabled = false;

	/**
	 * WC_Logger instance.
	 *
	 * @var \WC_Logger|false
	 */
	public static $log = false;

	/**
	 * If the payment is in test mode.
	 *
	 * @var boolean
	 */
	public static $testmode = false;

	/**
	 * Allowed payment gateways.
	 *
	 * @var array
	 */
	public static $allowed_payments = array();

	/**
	 * Get single instance of this class.
	 *
	 * @return Plugin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialize class and add hooks.
	 *
	 * @return void
	 */
	public static function init() {
		self::get_instance();

		// Define available gateways.
		self::$allowed_payments = array(
			CreditCard::GATEWAY_ID => CreditCard::class,
			ApplePay::GATEWAY_ID   => ApplePay::class,
			Atm::GATEWAY_ID        => Atm::class,
			Cvs::GATEWAY_ID        => Cvs::class,
			Installment::GATEWAY_ID => Installment::class,
		);

		add_action( 'after_setup_theme', array( self::get_instance(), 'load_textdomain' ), 10 );
		add_action( 'woocommerce_init', array( self::get_instance(), 'plugin_init' ), 10 );

		add_filter( 'plugin_action_links_' . PAYMENT91_BASENAME, array( self::get_instance(), 'add_action_links' ) );
		add_filter( 'woocommerce_payment_gateways', array( self::get_instance(), 'add_payment_gateways' ) );

		// Register settings tab under WooCommerce > Settings.
		add_filter( 'woocommerce_get_settings_pages', array( self::get_instance(), 'add_settings_tab' ) );
	}

	/**
	 * Load plugin textdomain.
	 *
	 * @return void
	 */
	public function load_textdomain() {
		load_plugin_textdomain( 'wpbr-91app-paypages', false, dirname( PAYMENT91_BASENAME ) . '/languages' );
	}

	/**
	 * Initialize plugin after WooCommerce is loaded.
	 *
	 * @return void
	 */
	public function plugin_init() {
		// Get settings from shared settings.
		$gateway_settings    = get_option( 'woocommerce_payment_91app_settings', array() );
		self::$log_enabled   = isset( $gateway_settings['debug'] ) && 'yes' === $gateway_settings['debug'];
		self::$testmode      = isset( $gateway_settings['test_mode'] ) && 'yes' === $gateway_settings['test_mode'];

		// Initialize response handler for webhooks.
		Payment91Response::init();

		// Initialize admin order meta boxes.
		OrderMetaBoxes::init();
	}

	/**
	 * Plugin action links.
	 *
	 * @param array $links Action links array.
	 * @return array
	 */
	public function add_action_links( $links ) {
		$setting_links = array(
			'<a href="' . admin_url( 'admin.php?page=wc-settings&tab=payment_91app&section=payment' ) . '">' . esc_html__( '設定', 'wpbr-91app-paypages' ) . '</a>',
		);
		return array_merge( $links, $setting_links );
	}

	/**
	 * Add 91APP Payments settings tab to WooCommerce settings.
	 *
	 * @param array $settings Existing settings pages.
	 * @return array
	 */
	public function add_settings_tab( $settings ) {
		$settings[] = new SettingsTab();
		return $settings;
	}

	/**
	 * Add payment gateways to WooCommerce.
	 *
	 * @param array $gateways Payment gateways.
	 * @return array
	 */
	public function add_payment_gateways( $gateways ) {
		foreach ( self::$allowed_payments as $gateway_class ) {
			$gateways[] = $gateway_class;
		}
		return $gateways;
	}

	/**
	 * Log method.
	 *
	 * @param string $message The message to be logged.
	 * @param string $level   The log level. Default 'info'.
	 * @return void
	 */
	public static function log( $message, $level = 'info' ) {
		if ( self::$log_enabled ) {
			if ( empty( self::$log ) ) {
				self::$log = new \WC_Logger();
			}
			self::$log->log( $level, $message, array( 'source' => 'wpbr-91app-paypages' ) );
		}
	}

	/**
	 * Build merchant order ID with sequence number.
	 * Format: {order_id}-{sequence_number} (e.g., "157-1")
	 *
	 * @param int $order_id WooCommerce order ID.
	 * @return string
	 */
	public static function build_merchant_order_id( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return (string) $order_id;
		}

		$serial_no = $order->get_meta( OrderMeta::ORDER_SERIAL_NO );

		if ( $serial_no && $serial_no < 999 ) {
			$serial_no += 1;
		} else {
			$serial_no = 1;
		}

		$order->update_meta_data( OrderMeta::ORDER_SERIAL_NO, $serial_no );
		$order->save();

		return $order_id . '-' . $serial_no;
	}

	/**
	 * Parse merchant order ID to WooCommerce order ID.
	 *
	 * @param string $merchant_order_id Merchant order ID (e.g., "157-1").
	 * @return string Real WooCommerce order ID.
	 */
	public static function parse_merchant_order_id( $merchant_order_id ) {
		if ( strpos( $merchant_order_id, '-' ) !== false ) {
			return explode( '-', $merchant_order_id )[0];
		}
		return $merchant_order_id;
	}
}
