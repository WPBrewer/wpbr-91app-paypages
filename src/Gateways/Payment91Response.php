<?php
/**
 * Payment91 Response class file
 *
 * @package wpbr-91app-paypages
 */

namespace WPBrewer\Payment91\PayPages\Gateways;

use WPBrewer\Payment91\PayPages\Api\Payment91Api;
use WPBrewer\Payment91\PayPages\Plugin;
use WPBrewer\Payment91\PayPages\Utils\OrderMeta;

defined( 'ABSPATH' ) || exit;

/**
 * Payment91 Response class.
 * Handles payment callbacks and notifications from 91APP.
 */
class Payment91Response {

	/**
	 * Single instance of this class.
	 *
	 * @var Payment91Response|null
	 */
	private static $instance = null;

	/**
	 * Get single instance of this class.
	 *
	 * @return Payment91Response
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialize the response handler.
	 *
	 * @return void
	 */
	public static function init() {
		self::get_instance();

		// Payment return handler (redirect URL).
		add_action( 'woocommerce_api_payment_91app_return', array( self::get_instance(), 'return_handler' ) );

		// Payment notification handler (callback URL).
		add_action( 'woocommerce_api_payment_91app_notify', array( self::get_instance(), 'notify_handler' ) );
	}

	/**
	 * Handle payment return (redirect from 91APP after payment).
	 *
	 * @return void
	 */
	public function return_handler() {
		Plugin::log( 'return_handler called' );
		Plugin::log( 'request params: ' . wc_print_r( $_REQUEST, true ) );

		// Get order ID from URL parameters (we add this when creating payment).
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$order_id = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;

		if ( $order_id ) {
			$order = wc_get_order( $order_id );
			if ( $order ) {
				// Try to save pending payment info (ATM/CVS) before redirecting.
				$this->try_save_pending_payment_info( $order );

				// Redirect to thank you page.
				$redirect_url = $order->get_checkout_order_received_url();
				wp_safe_redirect( $redirect_url );
				exit;
			}
		}

		// Fallback: try to get order from TradeId (for backward compatibility).
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$trade_id = isset( $_GET['TradeId'] ) ? sanitize_text_field( wp_unslash( $_GET['TradeId'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $trade_id ) && isset( $_GET['tradeId'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$trade_id = sanitize_text_field( wp_unslash( $_GET['tradeId'] ) );
		}

		if ( ! empty( $trade_id ) ) {
			$gateway_settings = get_option( 'woocommerce_payment_91app_settings', array() );
			$api              = new Payment91Api( $gateway_settings );
			$query_result     = $api->query_transaction( $trade_id );

			if ( $query_result ) {
				$merchant_order_id = isset( $query_result['merchantOrderId'] ) ? $query_result['merchantOrderId'] : '';
				$order_id          = Plugin::parse_merchant_order_id( $merchant_order_id );
				$order             = wc_get_order( $order_id );

				if ( $order ) {
					$redirect_url = $order->get_checkout_order_received_url();
					wp_safe_redirect( $redirect_url );
					exit;
				}
			}
		}

		// No order found, redirect to checkout.
		Plugin::log( 'return_handler: No order found', 'error' );
		wp_safe_redirect( wc_get_checkout_url() );
		exit;
	}

	/**
	 * Try to save pending payment info for ATM/CVS orders.
	 * Query 91APP API and save payment details if available.
	 *
	 * @param \WC_Order $order Order object.
	 * @return void
	 */
	private function try_save_pending_payment_info( $order ) {
		// Always query by merchantOrderId (not trade_id) because the customer may have re-initiated payment.
		$serial_no = $order->get_meta( OrderMeta::ORDER_SERIAL_NO );
		if ( ! $serial_no ) {
			Plugin::log( sprintf( '[try_save_pending_payment_info] Order #%s has no serial_no, skipping', $order->get_id() ) );
			return;
		}

		$merchant_order_id = $order->get_id() . '-' . $serial_no;
		Plugin::log( sprintf( '[try_save_pending_payment_info] Order #%s, merchantOrderId: %s', $order->get_id(), $merchant_order_id ) );

		$gateway_settings = get_option( 'woocommerce_payment_91app_settings', array() );
		$api              = new Payment91Api( $gateway_settings );
		$query_result     = $api->query_transaction_by_merchant_order_id( $merchant_order_id );

		if ( ! $query_result || empty( $query_result['tradeId'] ) ) {
			Plugin::log( '[try_save_pending_payment_info] No transaction found' );
			return;
		}

		Plugin::log( sprintf( '[try_save_pending_payment_info] Found transaction: %s', wc_print_r( $query_result, true ) ) );

		// Save transaction metadata to order.
		$this->save_transaction_meta( $order, $query_result );

		// Add order note with payment info for ATM/CVS.
		$pay_type = $query_result['payType'] ?? '';

		$payment_data = null;
		if ( isset( $query_result['paymentDetails'][0]['data'] ) ) {
			$payment_data = $query_result['paymentDetails'][0]['data'];
		}
		$expiry_date = '';
		if ( isset( $query_result['expiryTime'] ) ) {
			$expiry_date = wp_date( 'Y/m/d H:i:s', (int) ( $query_result['expiryTime'] / 1000 ) );
		}

		$merchant_order_id_value = $query_result['merchantOrderId'] ?? '';

		if ( 'ATM' === $pay_type && $payment_data ) {
			$note  = "<strong>91APP Payment Return - ATM 付款資訊</strong><br>";
			$note .= sprintf( __( '商店訂單編號：%s', 'wpbr-91app-paypages' ), $merchant_order_id_value ) . "<br>";
			$note .= sprintf( __( '銀行代碼：%s', 'wpbr-91app-paypages' ), $payment_data['bankCode'] ?? '' ) . "<br>";
			$note .= sprintf( __( '銀行名稱：%s', 'wpbr-91app-paypages' ), $payment_data['bankName'] ?? '' ) . "<br>";
			$note .= sprintf( __( '虛擬帳號：%s', 'wpbr-91app-paypages' ), $payment_data['payCode'] ?? '' ) . "<br>";
			$note .= sprintf( __( '繳費期限：%s', 'wpbr-91app-paypages' ), $expiry_date ) . "<br>";
			$order->add_order_note( $note );
		} elseif ( 'CVS' === $pay_type && $payment_data ) {
			$note  = "<strong>91APP Payment Return - 超商代碼付款資訊</strong><br>";
			$note .= sprintf( __( '商店訂單編號：%s', 'wpbr-91app-paypages' ), $merchant_order_id_value ) . "<br>";
			$note .= sprintf( __( '繳費代碼：%s', 'wpbr-91app-paypages' ), $payment_data['payCode'] ?? '' ) . "<br>";
			$note .= sprintf( __( '繳費期限：%s', 'wpbr-91app-paypages' ), $expiry_date ) . "<br>";
			$order->add_order_note( $note );
		}
	}

	/**
	 * Handle payment notification (callback from 91APP).
	 *
	 * @return void
	 */
	public function notify_handler() {
		Plugin::log( 'notify_handler called' );

		// Get raw POST data.
		$raw_data = file_get_contents( 'php://input' );
		Plugin::log( 'notify_handler raw data: ' . $raw_data );

		$data = json_decode( $raw_data, true );

		// Get trade ID from notification data.
		$trade_id = isset( $data['TradeId'] ) ? $data['TradeId'] : '';
		if ( empty( $trade_id ) && isset( $data['tradeId'] ) ) {
			$trade_id = $data['tradeId'];
		}

		if ( empty( $trade_id ) ) {
			Plugin::log( 'notify_handler: No trade ID found', 'error' );
			status_header( 400 );
			exit;
		}

		// Query transaction result from 91APP.
		$gateway_settings = get_option( 'woocommerce_payment_91app_settings', array() );
		$api              = new Payment91Api( $gateway_settings );
		$query_result     = $api->query_transaction( $trade_id );

		if ( null === $query_result ) {
			Plugin::log( 'notify_handler: Failed to query transaction', 'error' );
			status_header( 500 );
			exit;
		}

		$merchant_order_id = isset( $query_result['merchantOrderId'] ) ? $query_result['merchantOrderId'] : '';
		$order_id          = Plugin::parse_merchant_order_id( $merchant_order_id );
		$order             = wc_get_order( $order_id );

		if ( ! $order ) {
			Plugin::log( 'notify_handler: Order not found - ' . $order_id, 'error' );
			status_header( 404 );
			exit;
		}

		// Verify amount.
		$order_total          = (int) $order->get_total();
		$transaction_amount   = isset( $query_result['merchantOrderAmount'] ) ? (int) $query_result['merchantOrderAmount'] : 0;

		if ( $order_total !== $transaction_amount ) {
			Plugin::log(
				sprintf(
					'notify_handler: Amount mismatch - Order: %d, Transaction: %d',
					$order_total,
					$transaction_amount
				),
				'error'
			);

			$order->update_status(
				$gateway_settings['order_status_failed'] ?? 'failed',
				__( '交易異常: 結帳金額與訂單金額不一致', 'wpbr-91app-paypages' )
			);
			status_header( 200 );
			exit;
		}

		// Process based on transaction status.
		$record_status = isset( $query_result['recordStatus'] ) ? (int) $query_result['recordStatus'] : 0;

		if ( $api->is_success_transaction( $record_status ) ) {
			// Payment successful.
			$this->process_successful_payment( $order, $query_result, $gateway_settings );
		} elseif ( 2 === $record_status ) {
			// Payment failed.
			$this->process_failed_payment( $order, $query_result, $gateway_settings );
		} elseif ( 3 === $record_status ) {
			// Payment cancelled.
			$this->process_cancelled_payment( $order, $query_result, $gateway_settings );
		} else {
			// Unknown status - mark as on-hold.
			$order->update_status( 'on-hold', __( '交易狀態異常，請聯繫 91APP 確認', 'wpbr-91app-paypages' ) );
		}

		status_header( 200 );
		exit;
	}

	/**
	 * Process successful payment.
	 *
	 * @param \WC_Order $order         Order object.
	 * @param array     $query_result  Query result from API.
	 * @param array     $settings      Gateway settings.
	 * @return void
	 */
	private function process_successful_payment( $order, $query_result, $settings ) {
		Plugin::log( 'Processing successful payment for order: ' . $order->get_id() );

		$trade_id = $query_result['tradeId'] ?? '';

		// Save transaction data to order meta.
		$this->save_transaction_meta( $order, $query_result );

		// Complete payment.
		$order->payment_complete( $trade_id );

		// Determine success status.
		$virtual_complete = $settings['virtual_order_complete'] ?? 'no';
		if ( 'yes' === $virtual_complete && ! $order->needs_shipping_address() ) {
			$success_status = 'completed';
		} else {
			$success_status = 'processing';
		}
		if ( ! $order->has_status( $success_status ) ) {
			$order->update_status( $success_status );
		}

		// Add order note with transaction details.
		$order->add_order_note( $this->create_transaction_note( $query_result, true ) );
	}

	/**
	 * Process failed payment.
	 *
	 * @param \WC_Order $order         Order object.
	 * @param array     $query_result  Query result from API.
	 * @param array     $settings      Gateway settings.
	 * @return void
	 */
	private function process_failed_payment( $order, $query_result, $settings ) {
		Plugin::log( 'Processing failed payment for order: ' . $order->get_id() );

		$failed_status = $settings['order_status_failed'] ?? 'failed';
		$order->update_status( $failed_status );

		// Add order note.
		$order->add_order_note( $this->create_transaction_note( $query_result, false ) );
	}

	/**
	 * Process cancelled payment.
	 *
	 * @param \WC_Order $order         Order object.
	 * @param array     $query_result  Query result from API.
	 * @param array     $settings      Gateway settings.
	 * @return void
	 */
	private function process_cancelled_payment( $order, $query_result, $settings ) {
		Plugin::log( 'Processing cancelled payment for order: ' . $order->get_id() );

		$order->update_status( 'cancelled', __( '付款已取消', 'wpbr-91app-paypages' ) );

		// Add order note.
		$order->add_order_note( $this->create_transaction_note( $query_result, false ) );
	}

	/**
	 * Save transaction metadata to order.
	 *
	 * @param \WC_Order $order        Order object.
	 * @param array     $query_result Query result from API.
	 * @return void
	 */
	private function save_transaction_meta( $order, $query_result ) {
		$order->update_meta_data( OrderMeta::TRADE_ID, $query_result['tradeId'] ?? '' );
		$order->update_meta_data( OrderMeta::RECORD_STATUS, $query_result['recordStatus'] ?? '' );
		$order->update_meta_data( OrderMeta::PAY_TYPE, $query_result['payType'] ?? '' );

		// Transaction time (convert from milliseconds).
		if ( isset( $query_result['transactionTime'] ) ) {
			$order->update_meta_data( OrderMeta::TRANSACTION_TIME, $query_result['transactionTime'] );
		}

		// Instalment info.
		if ( isset( $query_result['isInstalment'] ) ) {
			$order->update_meta_data( OrderMeta::IS_INSTALMENT, $query_result['isInstalment'] ? 'yes' : 'no' );
		}
		if ( isset( $query_result['instalmentInfo'] ) ) {
			$order->update_meta_data( OrderMeta::INSTALMENT_INFO, $query_result['instalmentInfo'] );
		}

		// Extract payment details data from paymentDetails[0].data.
		$payment_data = null;
		if ( isset( $query_result['paymentDetails'][0]['data'] ) ) {
			$payment_data = $query_result['paymentDetails'][0]['data'];
		}
		$expiry_date = '';
		if ( isset( $query_result['expiryTime'] ) ) {
			$expiry_date = wp_date( 'Y/m/d H:i:s', (int) ( $query_result['expiryTime'] / 1000 ) );
		}
		$pay_type = $query_result['payType'] ?? '';

		// ATM info.
		if ( 'ATM' === $pay_type && $payment_data ) {
			if ( ! empty( $payment_data['bankCode'] ) ) {
				$order->update_meta_data( OrderMeta::ATM_BANK_CODE, $payment_data['bankCode'] );
			}
			if ( ! empty( $payment_data['bankName'] ) ) {
				$order->update_meta_data( OrderMeta::ATM_BANK_NAME, $payment_data['bankName'] );
			}
			if ( ! empty( $payment_data['payCode'] ) ) {
				$order->update_meta_data( OrderMeta::ATM_VIRTUAL_ACCOUNT, $payment_data['payCode'] );
			}
			if ( ! empty( $expiry_date ) ) {
				$order->update_meta_data( OrderMeta::ATM_EXPIRE_DATE, $expiry_date );
			}
		}

		// CVS info.
		if ( 'CVS' === $pay_type && $payment_data ) {
			if ( ! empty( $payment_data['payCode'] ) ) {
				$order->update_meta_data( OrderMeta::CVS_PAYMENT_CODE, $payment_data['payCode'] );
			}
			if ( ! empty( $expiry_date ) ) {
				$order->update_meta_data( OrderMeta::CVS_EXPIRE_DATE, $expiry_date );
			}
		}

		$order->save();
	}

	/**
	 * Create order note with transaction details.
	 *
	 * @param array $query_result Query result from API.
	 * @param bool  $is_success   Whether transaction was successful.
	 * @return string
	 */
	private function create_transaction_note( $query_result, $is_success ) {
		$status_desc = Payment91Api::get_status_description( $query_result['recordStatus'] ?? 0 );
		$trade_id    = $query_result['tradeId'] ?? '';

		// Transaction time (convert from milliseconds to readable format).
		$transaction_time = '';
		if ( isset( $query_result['transactionTime'] ) ) {
			$timestamp        = (int) ( $query_result['transactionTime'] / 1000 );
			$transaction_time = wp_date( 'Y/m/d H:i:s', $timestamp );
		}

		$note = "<strong>91APP Payments Notify</strong><br>";
		$note .= sprintf( __( '商店訂單編號：%s', 'wpbr-91app-paypages' ), $query_result['merchantOrderId'] ?? '' ) . "<br>";
		$note .= sprintf( __( '交易狀態：%s', 'wpbr-91app-paypages' ), $status_desc ) . "<br>";
		$note .= sprintf( __( '交易編號：%s', 'wpbr-91app-paypages' ), $trade_id ) . "<br>";

		if ( $is_success ) {
			$note .= sprintf( __( '交易時間：%s', 'wpbr-91app-paypages' ), $transaction_time ) . "<br>";
			$note .= sprintf( __( '交易金額：%s', 'wpbr-91app-paypages' ), $query_result['merchantOrderAmount'] ?? '' ) . "<br>";

			$pay_type = $query_result['payType'] ?? '';
			$note .= sprintf( __( '支付方式：%s', 'wpbr-91app-paypages' ), Payment91Api::get_pay_type_description( $pay_type ) ) . "<br>";

			// Extract payment details data from paymentDetails[0].data.
			$payment_data = null;
			if ( isset( $query_result['paymentDetails'][0]['data'] ) ) {
				$payment_data = $query_result['paymentDetails'][0]['data'];
			}
			$expiry_date = '';
			if ( isset( $query_result['expiryTime'] ) ) {
				$expiry_date = wp_date( 'Y/m/d H:i:s', (int) ( $query_result['expiryTime'] / 1000 ) );
			}

			// ATM info.
			if ( 'ATM' === $pay_type && $payment_data ) {
				if ( ! empty( $payment_data['bankCode'] ) ) {
					$note .= sprintf( __( '銀行代碼：%s', 'wpbr-91app-paypages' ), $payment_data['bankCode'] ) . "<br>";
				}
				if ( ! empty( $payment_data['bankName'] ) ) {
					$note .= sprintf( __( '銀行名稱：%s', 'wpbr-91app-paypages' ), $payment_data['bankName'] ) . "<br>";
				}
				if ( ! empty( $payment_data['payCode'] ) ) {
					$note .= sprintf( __( '虛擬帳號：%s', 'wpbr-91app-paypages' ), $payment_data['payCode'] ) . "<br>";
				}
				if ( ! empty( $expiry_date ) ) {
					$note .= sprintf( __( '繳費期限：%s', 'wpbr-91app-paypages' ), $expiry_date ) . "<br>";
				}
			}

			// CVS info.
			if ( 'CVS' === $pay_type && $payment_data ) {
				if ( ! empty( $payment_data['payCode'] ) ) {
					$note .= sprintf( __( '繳費代碼：%s', 'wpbr-91app-paypages' ), $payment_data['payCode'] ) . "<br>";
				}
				if ( ! empty( $expiry_date ) ) {
					$note .= sprintf( __( '繳費期限：%s', 'wpbr-91app-paypages' ), $expiry_date ) . "<br>";
				}
			}

			// Instalment info (only for credit card).
			if ( 'CreditCard' === $pay_type ) {
				$is_instalment = $query_result['isInstalment'] ?? false;
				$note .= sprintf( __( '是否分期：%s', 'wpbr-91app-paypages' ), $is_instalment ? __( '是', 'wpbr-91app-paypages' ) : __( '否', 'wpbr-91app-paypages' ) ) . "<br>";

				if ( $is_instalment && isset( $query_result['instalmentInfo'] ) ) {
					$instalment_info = $query_result['instalmentInfo'];
					if ( ! empty( $instalment_info['numberOfInstalments'] ) ) {
						$note .= sprintf( __( '分期期數：%s期', 'wpbr-91app-paypages' ), $instalment_info['numberOfInstalments'] ) . "<br>";
					}
					if ( ! empty( $instalment_info['firstPayment'] ) ) {
						$note .= sprintf( __( '分期首期付款金額：%s', 'wpbr-91app-paypages' ), $instalment_info['firstPayment'] ) . "<br>";
					}
					if ( ! empty( $instalment_info['eachPayment'] ) ) {
						$note .= sprintf( __( '分期每期付款金額：%s', 'wpbr-91app-paypages' ), $instalment_info['eachPayment'] ) . "<br>";
					}
				}
			}
		}

		return $note;
	}
}
