<?php
/**
 * GatewayBase abstract class file
 *
 * @package wpbr-91app-paypages
 */

namespace WPBrewer\Payment91\PayPages\Gateways;

use WPBrewer\Payment91\PayPages\Api\Payment91Api;
use WPBrewer\Payment91\PayPages\Plugin;
use WPBrewer\Payment91\PayPages\Utils\OrderMeta;

defined( 'ABSPATH' ) || exit;

/**
 * Abstract base class for 91APP payment gateways.
 * Extends WC_Payment_Gateway for WooCommerce integration.
 */
abstract class GatewayBase extends \WC_Payment_Gateway {

	/**
	 * Return URL for payment completion.
	 *
	 * @var string
	 */
	public $return_url;

	/**
	 * Callback URL for background notification.
	 *
	 * @var string
	 */
	public $notify_url;

	/**
	 * Shared settings loaded from SettingsTab.
	 *
	 * @var array
	 */
	protected $shared_settings;

	/**
	 * Minimum amount for this payment method.
	 *
	 * @var int
	 */
	protected $min_amount = 0;

	/**
	 * Get the PayType for this gateway.
	 *
	 * @return string PayType value for 91APP API.
	 */
	abstract public function get_pay_type(): string;

	/**
	 * Get the payType config array for API request.
	 * Override in subclasses to add extra parameters (e.g. expiry).
	 *
	 * @return array
	 */
	public function get_pay_type_config(): array {
		return array(
			'PayType' => $this->get_pay_type(),
		);
	}

	/**
	 * Get the Gateway ID constant.
	 *
	 * @return string Gateway ID.
	 */
	abstract public static function get_gateway_id(): string;

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Set the ID before loading settings, the settings option key is built from it.
		$this->id = static::get_gateway_id();

		// URL endpoints for callbacks (shared across all gateways).
		$this->return_url = WC()->api_request_url( 'payment_91app_return' );
		$this->notify_url = WC()->api_request_url( 'payment_91app_notify' );

		// Load shared settings from the shared settings tab.
		$this->load_shared_settings();

		$this->supports = $this->get_supports();

		// Load settings.
		$this->init_form_fields();
		$this->init_settings();

		// Get settings values.
		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );
		$this->enabled     = $this->get_option( 'enabled' );

		// Actions.
		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_filter( 'woocommerce_gateway_title', array( $this, 'maybe_add_test_mode_label' ), 100, 2 );
		add_action( 'woocommerce_thankyou_' . $this->id, array( $this, 'thankyou_page' ) );
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'display_payment_details' ), 10, 1 );
	}

	/**
	 * Get the features this gateway supports.
	 * Override in subclasses that don't support refunds.
	 *
	 * @return array
	 */
	protected function get_supports(): array {
		return array(
			'products',
			'refunds',
		);
	}

	/**
	 * Load shared settings from the 91APP Payments settings tab.
	 *
	 * @return void
	 */
	protected function load_shared_settings() {
		$this->shared_settings = get_option( 'woocommerce_payment_91app_settings', array() );
	}

	/**
	 * Get a shared setting value.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	protected function get_shared_setting( $key, $default = '' ) {
		return isset( $this->shared_settings[ $key ] ) ? $this->shared_settings[ $key ] : $default;
	}

	/**
	 * Process the payment and return the result.
	 *
	 * @param int $order_id Order ID.
	 * @return array
	 */
	public function process_payment( $order_id ) {
		WC()->cart->empty_cart();

		$request = new Payment91Request( $this );
		return $request->create_payment( $order_id );
	}

	/**
	 * Process refund.
	 *
	 * @param int    $order_id Order ID.
	 * @param float  $amount   Refund amount.
	 * @param string $reason   Refund reason.
	 * @return bool|WP_Error
	 */
	public function process_refund( $order_id, $amount = null, $reason = '' ) {
		$request = new Payment91Request( $this );
		return $request->refund( $order_id, $amount, $reason );
	}

	/**
	 * Check if the gateway is available.
	 *
	 * @return bool
	 */
	public function is_available() {
		if ( 'yes' !== $this->enabled ) {
			return false;
		}

		// Check if API credentials are set in shared settings.
		$api_key    = $this->get_shared_setting( 'api_key' );
		$api_secret = $this->get_shared_setting( 'api_secret' );

		if ( empty( $api_key ) || empty( $api_secret ) ) {
			return false;
		}

		// Check minimum amount.
		if ( WC()->cart && 0 < $this->get_order_total() && $this->min_amount > $this->get_order_total() ) {
			return false;
		}

		return true;
	}

	/**
	 * Add test mode label to gateway title if in test mode.
	 *
	 * @param string $title      Gateway title.
	 * @param string $payment_id Gateway ID.
	 * @return string
	 */
	public function maybe_add_test_mode_label( $title, $payment_id ) {
		if ( $payment_id === $this->id && 'yes' === $this->get_shared_setting( 'test_mode' ) ) {
			$title .= ' (' . __( '測試模式', 'wpbr-91app-paypages' ) . ')';
		}
		return $title;
	}

	/**
	 * Output for the thank you page.
	 *
	 * @param int $order_id Order ID.
	 */
	public function thankyou_page( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		// Display payment status message.
		if ( $order->has_status( 'on-hold' ) ) {
			echo '<p class="woocommerce-info">' . esc_html__( '我們已收到您的訂單，但付款狀態需要確認。如有問題請聯繫客服。', 'wpbr-91app-paypages' ) . '</p>';
		} elseif ( $order->has_status( 'pending' ) ) {
			echo '<p class="woocommerce-info">' . esc_html__( '我們已收到您的訂單，但正在等待付款。請重新付款。', 'wpbr-91app-paypages' ) . '</p>';
		}
	}

	/**
	 * Display payment details on order details page.
	 *
	 * @param \WC_Order $order Order object.
	 */
	public function display_payment_details( $order ) {
		if ( $order->get_payment_method() !== $this->id ) {
			return;
		}

		$trade_id     = $order->get_meta( OrderMeta::TRADE_ID );
		$pay_page_url = $order->get_meta( OrderMeta::PAY_PAGE_URL );

		// Return if no payment info available.
		if ( empty( $trade_id ) && empty( $pay_page_url ) ) {
			return;
		}

		echo '<h2>' . esc_html__( '91APP Payments 付款資訊', 'wpbr-91app-paypages' ) . '</h2>';
		echo '<table class="woocommerce-table shop_table payment-details">';
		echo '<tbody>';

		// Merchant Order ID.
		$serial_no = $order->get_meta( OrderMeta::ORDER_SERIAL_NO );
		if ( ! empty( $serial_no ) ) {
			$merchant_order_id = $order->get_id() . '-' . $serial_no;
			echo '<tr><th>' . esc_html__( '商店訂單編號', 'wpbr-91app-paypages' ) . '</th><td>' . esc_html( $merchant_order_id ) . '</td></tr>';
		}

		// Trade ID.
		if ( ! empty( $trade_id ) ) {
			echo '<tr><th>' . esc_html__( '交易編號', 'wpbr-91app-paypages' ) . '</th><td>' . esc_html( $trade_id ) . '</td></tr>';
		}

		// Payment status.
		$record_status = $order->get_meta( OrderMeta::RECORD_STATUS );
		if ( '' !== $record_status ) {
			echo '<tr><th>' . esc_html__( '付款狀態', 'wpbr-91app-paypages' ) . '</th><td>' . esc_html( Payment91Api::get_status_description( $record_status ) ) . '</td></tr>';
		}

		// Transaction time (only show if payment is successful).
		$transaction_time = $order->get_meta( OrderMeta::TRANSACTION_TIME );
		$transaction_time_display = '';
		if ( ! empty( $transaction_time ) && (int) $record_status >= 4 ) {
			$transaction_time_display = wp_date( 'Y/m/d H:i:s', (int) ( $transaction_time / 1000 ) );
		}
		echo '<tr><th>' . esc_html__( '付款時間', 'wpbr-91app-paypages' ) . '</th><td>' . esc_html( $transaction_time_display ) . '</td></tr>';

		$is_paid = (int) $record_status >= 4;

		// When paid, wrap extra details in a collapsible section (hidden by default).
		if ( $is_paid ) {
			echo '<tr class="payment-91app-toggle-row"><td colspan="2"><a href="#" class="payment-91app-toggle">' . esc_html__( '顯示更多資訊', 'wpbr-91app-paypages' ) . '</a></td></tr>';
			echo '</tbody><tbody class="payment-91app-extra" style="display:none;">';
		}

		// Pay page URL.
		if ( ! empty( $pay_page_url ) ) {
			echo '<tr><th>' . esc_html__( '付款網址', 'wpbr-91app-paypages' ) . '</th><td><a href="' . esc_url( $pay_page_url ) . '" target="_blank">' . esc_html__( '檢視', 'wpbr-91app-paypages' ) . '</a></td></tr>';
		}

		// Display extra fields based on pay type.
		$pay_type = $order->get_meta( OrderMeta::PAY_TYPE );

		if ( 'ATM' === $pay_type ) {
			echo '<tr><th>' . esc_html__( '銀行代碼', 'wpbr-91app-paypages' ) . '</th><td>' . esc_html( $order->get_meta( OrderMeta::ATM_BANK_CODE ) ) . '</td></tr>';
			echo '<tr><th>' . esc_html__( '銀行名稱', 'wpbr-91app-paypages' ) . '</th><td>' . esc_html( $order->get_meta( OrderMeta::ATM_BANK_NAME ) ) . '</td></tr>';
			echo '<tr><th>' . esc_html__( '虛擬帳號', 'wpbr-91app-paypages' ) . '</th><td>' . esc_html( $order->get_meta( OrderMeta::ATM_VIRTUAL_ACCOUNT ) ) . '</td></tr>';
			echo '<tr><th>' . esc_html__( '繳費期限', 'wpbr-91app-paypages' ) . '</th><td>' . esc_html( $order->get_meta( OrderMeta::ATM_EXPIRE_DATE ) ) . '</td></tr>';
		} elseif ( 'CVS' === $pay_type ) {
			echo '<tr><th>' . esc_html__( '繳費超商', 'wpbr-91app-paypages' ) . '</th><td>7-ELEVEN</td></tr>';
			echo '<tr><th>' . esc_html__( '繳費代碼', 'wpbr-91app-paypages' ) . '</th><td>' . esc_html( $order->get_meta( OrderMeta::CVS_PAYMENT_CODE ) ) . '</td></tr>';
			echo '<tr><th>' . esc_html__( '繳費期限', 'wpbr-91app-paypages' ) . '</th><td>' . esc_html( $order->get_meta( OrderMeta::CVS_EXPIRE_DATE ) ) . '</td></tr>';
		}

		// Instalment info (CreditCard pay type).
		if ( 'CreditCard' === $pay_type ) {
			$is_instalment = $order->get_meta( OrderMeta::IS_INSTALMENT );
			if ( 'yes' === $is_instalment ) {
				$instalment_info = $order->get_meta( OrderMeta::INSTALMENT_INFO );
				if ( is_array( $instalment_info ) ) {
					if ( ! empty( $instalment_info['numberOfInstalments'] ) ) {
						echo '<tr><th>' . esc_html__( '分期期數', 'wpbr-91app-paypages' ) . '</th><td>' . esc_html( $instalment_info['numberOfInstalments'] . '期' ) . '</td></tr>';
					}
					if ( ! empty( $instalment_info['firstPayment'] ) ) {
						echo '<tr><th>' . esc_html__( '首期金額', 'wpbr-91app-paypages' ) . '</th><td>' . esc_html( $instalment_info['firstPayment'] ) . '</td></tr>';
					}
					if ( ! empty( $instalment_info['eachPayment'] ) ) {
						echo '<tr><th>' . esc_html__( '每期金額', 'wpbr-91app-paypages' ) . '</th><td>' . esc_html( $instalment_info['eachPayment'] ) . '</td></tr>';
					}
				}
			}
		}

		echo '</tbody></table>';

		// Inline toggle script (only when paid).
		if ( $is_paid ) {
			?>
			<script>
			(function(){
				var link = document.querySelector('.payment-91app-toggle');
				if (!link) return;
				link.addEventListener('click', function(e) {
					e.preventDefault();
					var extra = document.querySelector('.payment-91app-extra');
					if (extra.style.display === 'none') {
						extra.style.display = '';
						link.textContent = <?php echo wp_json_encode( __( '隱藏更多資訊', 'wpbr-91app-paypages' ) ); ?>;
					} else {
						extra.style.display = 'none';
						link.textContent = <?php echo wp_json_encode( __( '顯示更多資訊', 'wpbr-91app-paypages' ) ); ?>;
					}
				});
			})();
			</script>
			<?php
		}
	}

	/**
	 * Get gateway settings for API requests.
	 *
	 * @return array
	 */
	public function get_gateway_settings() {
		return array(
			'api_key'                => $this->get_shared_setting( 'api_key' ),
			'api_secret'             => $this->get_shared_setting( 'api_secret' ),
			'test_mode'              => $this->get_shared_setting( 'test_mode' ),
			'order_status_pending'      => 'on-hold',
			'order_status_failed'       => $this->get_shared_setting( 'order_status_failed', 'failed' ),
			'virtual_order_complete'    => $this->get_shared_setting( 'virtual_order_complete', 'no' ),
			'debug'                     => $this->get_shared_setting( 'debug' ),
		);
	}
}
