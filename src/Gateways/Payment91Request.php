<?php
/**
 * Payment91 Request class file
 *
 * @package wpbr-91app-paypages
 */

namespace WPBrewer\Payment91\PayPages\Gateways;

use WPBrewer\Payment91\PayPages\Api\Payment91Api;
use WPBrewer\Payment91\PayPages\Plugin;
use WPBrewer\Payment91\PayPages\Utils\OrderMeta;

defined( 'ABSPATH' ) || exit;

/**
 * Payment91 Request class.
 * Handles payment request creation and refund requests.
 */
class Payment91Request {

	/**
	 * Payment gateway instance.
	 *
	 * @var GatewayBase
	 */
	private $gateway;

	/**
	 * API instance.
	 *
	 * @var Payment91Api
	 */
	private $api;

	/**
	 * Constructor.
	 *
	 * @param GatewayBase $gateway Gateway instance.
	 */
	public function __construct( $gateway ) {
		$this->gateway = $gateway;
		$this->api     = new Payment91Api( $gateway->get_gateway_settings() );
	}

	/**
	 * Create payment and redirect to 91APP pay page.
	 *
	 * @param int $order_id Order ID.
	 * @return array
	 */
	public function create_payment( $order_id ) {
		try {
			$order = wc_get_order( $order_id );

			if ( ! $order ) {
				throw new \Exception( __( '找不到訂單', 'wpbr-91app-paypages' ) );
			}

			$payload = $this->build_payment_payload( $order );

			Plugin::log( sprintf( '[create_payment][order_id:%s] Payload: %s', $order_id, wc_print_r( $payload, true ) ) );

			$pay_page_url = $this->api->create_transaction( $payload );

			if ( ! $pay_page_url ) {
				throw new \Exception( __( '無法取得 91APP Payments 付款連結', 'wpbr-91app-paypages' ) );
			}

			// Save the pay page URL to order meta for later use.
			$order->update_meta_data( OrderMeta::PAY_PAGE_URL, $pay_page_url );
			$order->save();

			// Update order status to pending.
			$settings       = $this->gateway->get_gateway_settings();
			$pending_status = $settings['order_status_pending'];
			$order->update_status( $pending_status, __( '等待 91APP Payments 付款中...', 'wpbr-91app-paypages' ) );

			return array(
				'result'   => 'success',
				'redirect' => $pay_page_url,
			);

		} catch ( \Exception $e ) {
			Plugin::log( 'create_payment error: ' . $e->getMessage(), 'error' );

			wc_add_notice(
				sprintf(
					/* translators: %s: error message */
					__( '[91APP Payments] 付款請求失敗: %s', 'wpbr-91app-paypages' ),
					$e->getMessage()
				),
				'error'
			);

			return array(
				'result'   => 'fail',
				'redirect' => '',
			);
		}
	}

	/**
	 * Build payment payload for API request.
	 *
	 * @param \WC_Order $order Order object.
	 * @return array
	 */
	private function build_payment_payload( $order ) {
		// Build product detail string.
		$product_details = array();
		foreach ( $order->get_items() as $item ) {
			$product_details[] = $item->get_name() . ' * ' . $item->get_quantity();
		}

		// Get customer name.
		$customer_name = trim(  $order->get_billing_last_name() . $order->get_billing_first_name() );
		if ( empty( $customer_name ) ) {
			$customer_name = $order->get_billing_company();
		}

		// Build payTypes array with the specific payment type config from the gateway.
		$pay_types = array(
			$this->gateway->get_pay_type_config(),
		);

		return array(
			'merchantOrderId' => Plugin::build_merchant_order_id( $order->get_id() ),
			'productDetail'   => implode( "\n", $product_details ),
			'amount'          => (int) $order->get_total(),
			'payTypes'        => $pay_types,
			'redirectUrl'     => add_query_arg( 'order_id', $order->get_id(), $this->gateway->return_url ),
			'callbackUrl'     => $this->gateway->notify_url,
			'returnUrl'       => add_query_arg( 'order_id', $order->get_id(), $this->gateway->return_url ),
			'consumerInfo'    => array(
				'phoneNumber' => array(
					'isRequired' => true,
					'displayValue'      => $order->get_billing_phone(),
				),
				'name'        => array(
					'isRequired' => true,
					'displayValue'      => $customer_name,
				),
				'email'       => array(
					'isRequired' => true,
					'displayValue'      => $order->get_billing_email(),
				),
			),
		);
	}

	/**
	 * Process refund request.
	 *
	 * @param int    $order_id Order ID.
	 * @param float  $amount   Refund amount.
	 * @param string $reason   Refund reason.
	 * @return bool|WP_Error
	 */
	public function refund( $order_id, $amount, $reason = '' ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return new \WP_Error(
				'refund_error',
				sprintf(
					/* translators: %d: order ID */
					__( '找不到訂單 #%d', 'wpbr-91app-paypages' ),
					$order_id
				)
			);
		}

		$trade_id = $order->get_meta( OrderMeta::TRADE_ID );

		if ( empty( $trade_id ) ) {
			return new \WP_Error(
				'refund_error',
				__( '找不到 91APP Payments 交易編號，無法執行退款', 'wpbr-91app-paypages' )
			);
		}

		Plugin::log( sprintf( '[refund][order_id:%s][trade_id:%s] Amount: %s, Reason: %s', $order_id, $trade_id, $amount, $reason ) );

		try {
			$response = $this->api->refund_transaction( $trade_id, (int) $amount, $reason );

			if ( is_wp_error( $response ) ) {
				$order->add_order_note(
					sprintf(
						/* translators: %s: error message */
						__( '91APP Payments 退款失敗: %s', 'wpbr-91app-paypages' ),
						$response->get_error_message()
					)
				);
				return $response;
			}

			// Check if refund was successful based on response.
			// Note: Response structure needs to be confirmed with 91APP refund API documentation.
			if ( isset( $response['success'] ) && $response['success'] ) {
				$refund_id = isset( $response['refundId'] ) ? $response['refundId'] : '';
				$order->add_order_note(
					sprintf(
						/* translators: 1: refund amount, 2: refund ID */
						__( '91APP Payments 退款成功。退款金額: %1$s, 退款編號: %2$s', 'wpbr-91app-paypages' ),
						wc_price( $amount ),
						$refund_id
					)
				);
				return true;
			} else {
				$error_message = isset( $response['message'] ) ? $response['message'] : __( '未知錯誤', 'wpbr-91app-paypages' );
				$order->add_order_note(
					sprintf(
						/* translators: %s: error message */
						__( '91APP Payments 退款失敗: %s', 'wpbr-91app-paypages' ),
						$error_message
					)
				);
				return new \WP_Error( 'refund_error', $error_message );
			}

		} catch ( \Exception $e ) {
			Plugin::log( 'refund error: ' . $e->getMessage(), 'error' );
			$order->add_order_note(
				sprintf(
					/* translators: %s: error message */
					__( '91APP Payments 退款發生錯誤: %s', 'wpbr-91app-paypages' ),
					$e->getMessage()
				)
			);
			return new \WP_Error( 'refund_error', $e->getMessage() );
		}
	}

	/**
	 * Get return URL (thank you page).
	 *
	 * @param \WC_Order|null $order Order object.
	 * @return string
	 */
	public static function get_return_url( $order = null ) {
		if ( $order ) {
			$return_url = $order->get_checkout_order_received_url();
		} else {
			$return_url = wc_get_endpoint_url( 'order-received', '', wc_get_checkout_url() );
		}

		return apply_filters( 'woocommerce_get_return_url', $return_url, $order );
	}
}
