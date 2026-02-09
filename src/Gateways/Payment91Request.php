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
		Plugin::log( sprintf( 'Starting refund process for order #%d, amount: %s', $order_id, $amount ) );

		// 1. Get order object.
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			Plugin::log( sprintf( 'Refund failed: Order #%d not found', $order_id ), 'error' );
			return new \WP_Error(
				'invalid_order',
				sprintf(
					/* translators: %d: order ID */
					__( '找不到訂單 #%d', 'wpbr-91app-paypages' ),
					$order_id
				)
			);
		}

		// 2. Validate payment method.
		if ( $order->get_payment_method() !== $this->gateway->id ) {
			Plugin::log( sprintf( 'Refund failed: Order #%d payment method is %s, not %s', $order_id, $order->get_payment_method(), $this->gateway->id ), 'error' );
			return new \WP_Error(
				'invalid_payment_method',
				__( '此訂單未使用 91APP Payments 付款', 'wpbr-91app-paypages' )
			);
		}

		// 3. Validate trade ID.
		$trade_id = $order->get_meta( OrderMeta::TRADE_ID );

		if ( empty( $trade_id ) ) {
			Plugin::log( sprintf( 'Refund failed: Order #%d has no trade ID', $order_id ), 'error' );
			return new \WP_Error(
				'no_trade_id',
				__( '找不到 91APP Payments 交易編號，無法執行退款', 'wpbr-91app-paypages' )
			);
		}

		Plugin::log( sprintf( 'Order #%d trade ID: %s', $order_id, $trade_id ) );

		// 4. Instalment refund restriction — only full refund allowed.
		$is_instalment = $order->get_meta( OrderMeta::IS_INSTALMENT );
		if ( 'yes' === $is_instalment ) {
			$order_total = (float) $order->get_total();
			if ( abs( $amount - $order_total ) > 0.01 ) {
				Plugin::log( sprintf( 'Refund failed: Instalment order #%d only allows full refund. Requested: %s, Total: %s', $order_id, $amount, $order_total ), 'error' );
				return new \WP_Error(
					'partial_refund_not_allowed',
						__( '分期付款訂單僅支援全額退款', 'wpbr-91app-paypages' )
				);
			}
		}

		// 5. 24-hour restriction — refund not allowed within 24 hours of payment.
		$date_paid = $order->get_date_paid();

		if ( $date_paid ) {
			$reference_timestamp = $date_paid->getTimestamp();
			$date_type           = __( '付款', 'wpbr-91app-paypages' );
		} else {
			$date_created        = $order->get_date_created();
			$reference_timestamp = $date_created->getTimestamp();
			$date_type           = __( '訂單建立', 'wpbr-91app-paypages' );

			Plugin::log(
				sprintf( 'Order #%s: Payment date not found, using order created date for refund time validation', $order_id ),
				'warning'
			);
		}
	
		// 6. Call refund API.
		try {
			$response = $this->api->refund_transaction( $trade_id, (int) $amount );

			if ( is_wp_error( $response ) ) {
				Plugin::log( sprintf( 'Refund failed for order #%d: %s', $order_id, $response->get_error_message() ), 'error' );
				$order->add_order_note(
					sprintf(
						/* translators: %s: error message */
						__( '91APP Payments 退款失敗: %s', 'wpbr-91app-paypages' ),
						$response->get_error_message()
					)
				);
				return $response;
			}

			// 7. Validate response — check for tradeId in response.
			if ( empty( $response['tradeId'] ) ) {
				Plugin::log( sprintf( 'Refund API response missing tradeId for order #%d', $order_id ), 'error' );
				return new \WP_Error( 'refund_failed', __( '退款失敗：API 回應格式錯誤', 'wpbr-91app-paypages' ) );
			}

			// 8. Save refund metadata to WC Refund object.
			$refunds = wc_get_orders(
				array(
					'type'    => 'shop_order_refund',
					'parent'  => $order_id,
					'limit'   => 1,
					'orderby' => 'date',
					'order'   => 'DESC',
				)
			);

			if ( ! empty( $refunds ) ) {
				$refund = $refunds[0];
				$refund->update_meta_data( OrderMeta::REFUND_TRADE_ID, $response['tradeId'] );

				if ( isset( $response['recordStatus'] ) ) {
					$refund->update_meta_data( OrderMeta::REFUND_RECORD_STATUS, $response['recordStatus'] );
				}

				$refund->update_meta_data( OrderMeta::REFUND_DATE, current_time( 'timestamp' ) );
				$refund->save();

				Plugin::log( sprintf( 'Saved refund info to Refund object #%d for order #%d', $refund->get_id(), $order_id ) );
			}

			// 9. Add order note with refund details.
			$note = sprintf(
				__( '91APP Payments 退款成功%s', 'wpbr-91app-paypages' ),
				"\n"
			);
			$note .= sprintf(
				__( '退款金額: %s', 'wpbr-91app-paypages' ),
				wc_price( $amount )
			) . "\n";
			$note .= sprintf(
				__( '退款交易ID: %s', 'wpbr-91app-paypages' ),
				$response['tradeId']
			) . "\n";

			if ( ! empty( $response['recordStatus'] ) ) {
				$note .= sprintf(
					__( '退款狀態: %s', 'wpbr-91app-paypages' ),
					$response['recordStatus']
				) . "\n";
			}

			if ( ! empty( $reason ) ) {
				$note .= sprintf(
					__( '退款原因: %s', 'wpbr-91app-paypages' ),
					$reason
				);
			}

			$order->add_order_note( $note );

			Plugin::log( sprintf( 'Refund successful for order #%d, amount: %s, tradeId: %s', $order_id, $amount, $response['tradeId'] ) );

			return true;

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
