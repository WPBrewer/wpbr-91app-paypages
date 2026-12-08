<?php
/**
 * 91APP Pay Pages Payment Gateway for WooCommerce
 *
 * @package           wpbr-91app-paypages
 *
 * @wordpress-plugin
 * Plugin Name:       91APP Pay Pages for WooCommerce
 * Description:       透過 91APP 付款連結功能來提供 WooCommerce 網站付款服務
 * Version:           1.0.1
 * Plugin URI:        https://wpbrewer.com/wpbr-91app-paypages
 * Author:            WPBrewer
 * Author URI:        https://wpbrewer.com
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       wpbr-91app-paypages
 * Domain Path:       /languages
 * Requires Plugins:  woocommerce
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * WC requires at least: 6.0
 * WC tested up to:   10.5
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

define( 'PAYMENT91_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PAYMENT91_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PAYMENT91_BASENAME', plugin_basename( __FILE__ ) );
define( 'PAYMENT91_VERSION', '1.0.1' );

// Load Composer autoloader.
if ( file_exists( plugin_dir_path( __FILE__ ) . 'vendor/autoload.php' ) ) {
	require_once plugin_dir_path( __FILE__ ) . 'vendor/autoload.php';
}

/**
 * Declare compatibility with WooCommerce Custom Order Tables.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

/**
 * Display message if WooCommerce is not activated.
 *
 * @return void
 */
function payment91_needs_woocommerce() {
	echo '<div id="message" class="error">';
	echo '  <p>' . esc_html__( '91APP Pay Pages 需要 WooCommerce，請先安裝並啟用 WooCommerce！', 'wpbr-91app-paypages' ) . '</p>';
	echo '</div>';
}

/**
 * Execute 91APP Pay Pages Payment
 *
 * @return void
 */
function run_payment91() {

	if ( ! in_array( 'woocommerce/woocommerce.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ), true ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
		if ( is_plugin_active( 'wpbr-91app-paypages/wpbr-91app-paypages.php' ) ) {
			deactivate_plugins( plugin_basename( __FILE__ ) );
			add_action( 'admin_notices', 'payment91_needs_woocommerce' );
			return;
		}
	}

	// Initialize the plugin using the autoloaded class.
	\WPBrewer\Payment91\PayPages\Plugin::init();
}
add_action( 'plugins_loaded', 'run_payment91' );
