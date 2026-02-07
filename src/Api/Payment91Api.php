<?php
/**
 * Payment91 API class file
 *
 * @package wpbr-91app-paypages
 */

namespace WPBrewer\Payment91\PayPages\Api;

use WPBrewer\Payment91\PayPages\Plugin;

defined( 'ABSPATH' ) || exit;

/**
 * Payment91 API class for handling API requests to 91APP Payments.
 */
class Payment91Api {

	/**
	 * API Key.
	 *
	 * @var string
	 */
	private $api_key;

	/**
	 * API Secret.
	 *
	 * @var string
	 */
	private $api_secret;

	/**
	 * Test mode flag.
	 *
	 * @var bool
	 */
	private $test_mode;

	/**
	 * Base API URL.
	 *
	 * @var string
	 */
	private $base_url;

	/**
	 * Constructor.
	 *
	 * @param array $settings Gateway settings.
	 */
	public function __construct( $settings ) {
		$this->api_key    = isset( $settings['api_key'] ) ? $settings['api_key'] : '';
		$this->api_secret = isset( $settings['api_secret'] ) ? $settings['api_secret'] : '';
		$this->test_mode  = isset( $settings['test_mode'] ) && 'yes' === $settings['test_mode'];

		$this->base_url = $this->test_mode
			? 'https://api.developer.payments.91app.com'
			: 'https://api.payments.91app.com';
	}

	/**
	 * Create HMAC-SHA256 signature.
	 *
	 * @param string $data Data to sign.
	 * @return string Base64 encoded signature.
	 */
	public function create_signature( $data ) {
		$hmac_string     = hash_hmac( 'sha256', $data, trim( $this->api_secret ), false );
		$convert_to_utf8 = mb_convert_encoding( strtolower( $hmac_string ), 'UTF-8', 'ISO-8859-1' );
		return base64_encode( $convert_to_utf8 );
	}

	/**
	 * Create payment page URL.
	 *
	 * @param array $payload Payment payload.
	 * @return string|false Pay page URL or false on failure.
	 */
	public function create_transaction( $payload ) {
		Plugin::log( 'CreateTransaction - Body: ' . wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) );

		$encode_string = wp_json_encode( $payload );
		$signature     = $this->create_signature( $encode_string );

		$headers = array(
			'Content-Type'       => 'application/json; charset=UTF-8',
			'N1-API-KEY'         => $this->api_key,
			'N1-DATA-SIGNATURE'  => $signature,
		);

		$url      = $this->base_url . '/v2/pay-pages/url';
		$response = $this->send_request( $url, 'POST', $headers, $payload );

		if ( is_wp_error( $response ) ) {
			Plugin::log( 'CreateTransaction Error: ' . $response->get_error_message(), 'error' );
			return false;
		}

		return isset( $response['payPageUrl'] ) ? $response['payPageUrl'] : false;
	}

	/**
	 * Get the API base URL.
	 *
	 * @return string API base URL.
	 */
	public function get_api_url() {
		return $this->base_url;
	}

	/**
	 * Query transaction by merchant order ID.
	 *
	 * @param string $merchant_order_id Merchant order ID (e.g., "157-1").
	 * @return array|null Transaction data or null on failure.
	 */
	public function query_transaction_by_merchant_order_id( $merchant_order_id ) {
		$path      = '/v2/trades/';
		$signature_uri = $this->base_url . $path;
		$query = http_build_query(['merchantOrderId' => $merchant_order_id]);
		$signature_uri .= '?' . $query;
		$input_data = str_replace('?', '', parse_url($signature_uri, PHP_URL_PATH) . '?' . parse_url($signature_uri, PHP_URL_QUERY));

		$signature = $this->create_signature( $input_data );

		$headers = array(
			'Content-Type'      => 'application/json; charset=UTF-8',
			'N1-API-KEY'        => $this->api_key,
			'N1-DATA-SIGNATURE' => $signature,
		);

		
		$url      = $signature_uri;
		$response = $this->send_request( $url, 'GET', $headers );

		if ( is_wp_error( $response ) ) {
			Plugin::log( 'query_transaction_by_merchant_order_id error: ' . $response->get_error_message(), 'error' );
			return null;
		}

		return $response;
	}

	/**
	 * Query transaction result.
	 *
	 * @param string $trade_id 91APP trade ID.
	 * @return array|null Transaction result or null on failure.
	 */
	public function query_transaction( $trade_id ) {
		Plugin::log( 'QueryTransaction - TradeId: ' . $trade_id );

		$path      = '/v2/trades/' . $trade_id;
		$signature = $this->create_signature( $path );

		$headers = array(
			'Content-Type'       => 'application/json; charset=UTF-8',
			'N1-API-KEY'         => $this->api_key,
			'N1-DATA-SIGNATURE'  => $signature,
		);

		$url      = $this->base_url . $path;
		$response = $this->send_request( $url, 'GET', $headers );

		if ( is_wp_error( $response ) ) {
			Plugin::log( 'QueryTransaction Error: ' . $response->get_error_message(), 'error' );
			return null;
		}

		return $response;
	}

	/**
	 * Refund transaction.
	 * Note: This method is prepared for future implementation when refund API is confirmed.
	 *
	 * @param string $trade_id     91APP trade ID.
	 * @param int    $amount       Refund amount.
	 * @param string $reason       Refund reason.
	 * @return array|WP_Error Response array or WP_Error on failure.
	 */
	public function refund_transaction( $trade_id, $amount, $reason = '' ) {
		Plugin::log( sprintf( 'RefundTransaction - TradeId: %s, Amount: %d, Reason: %s', $trade_id, $amount, $reason ) );

		// Note: Refund API endpoint needs to be confirmed with 91APP.
		// Estimated endpoint: POST /v2/trades/{tradeId}/refund
		$path    = '/v2/trades/' . $trade_id . '/refund';
		$payload = array(
			'amount' => $amount,
			'reason' => $reason,
		);

		$encode_string = wp_json_encode( $payload );
		$signature     = $this->create_signature( $encode_string );

		$headers = array(
			'Content-Type'       => 'application/json; charset=UTF-8',
			'N1-API-KEY'         => $this->api_key,
			'N1-DATA-SIGNATURE'  => $signature,
		);

		$url      = $this->base_url . $path;
		$response = $this->send_request( $url, 'POST', $headers, $payload );

		if ( is_wp_error( $response ) ) {
			Plugin::log( 'RefundTransaction Error: ' . $response->get_error_message(), 'error' );
		}

		return $response;
	}

	/**
	 * Check if transaction is successful based on status.
	 *
	 * @param int $status Record status.
	 * @return bool True if successful (status >= 4).
	 */
	public function is_success_transaction( $status ) {
		return (int) $status >= 4;
	}

	/**
	 * Send HTTP request.
	 *
	 * @param string $url     Request URL.
	 * @param string $method  HTTP method.
	 * @param array  $headers Request headers.
	 * @param array  $body    Request body (for POST requests).
	 * @return array|WP_Error Response array or WP_Error on failure.
	 */
	private function send_request( $url, $method = 'GET', $headers = array(), $body = array() ) {
		Plugin::log( 'API Request URL: ' . $url );

		$args = array(
			'method'      => $method,
			'headers'     => $headers,
			'timeout'     => 30,
			'httpversion' => '1.1',
		);

		if ( 'POST' === $method && ! empty( $body ) ) {
			$args['body'] = json_encode( $body );
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$http_code = wp_remote_retrieve_response_code( $response );
		$body      = wp_remote_retrieve_body( $response );

		Plugin::log( 'API Response Code: ' . $http_code );
		Plugin::log( 'API Response Body: ' . $body );

		if ( 200 !== $http_code ) {
			return new \WP_Error(
				'api_error',
				sprintf(
					/* translators: %1$d: HTTP status code, %2$s: response body */
					__( 'API 請求失敗。HTTP 狀態碼: %1$d, 回應: %2$s', 'wpbr-91app-paypages' ),
					$http_code,
					$body
				)
			);
		}

		return json_decode( $body, true );
	}

	/**
	 * Get record status description.
	 *
	 * @param int $status Record status code.
	 * @return string Status description.
	 */
	public static function get_status_description( $status ) {
		$statuses = array(
			1 => __( '待付款', 'wpbr-91app-paypages' ),
			2 => __( '付款失敗', 'wpbr-91app-paypages' ),
			3 => __( '付款取消', 'wpbr-91app-paypages' ),
			4 => __( '付款成功', 'wpbr-91app-paypages' ),
		);

		if ( (int) $status >= 4 ) {
			return $statuses[4];
		}

		return isset( $statuses[ $status ] ) ? $statuses[ $status ] : __( '未知狀態', 'wpbr-91app-paypages' );
	}

	/**
	 * Get pay type description.
	 *
	 * @param string $pay_type Pay type code.
	 * @return string Pay type description.
	 */
	public static function get_pay_type_description( $pay_type ) {
		$types = array(
			'CreditCard' => __( '信用卡', 'wpbr-91app-paypages' ),
			'ApplePay'   => __( 'Apple Pay', 'wpbr-91app-paypages' ),
			'ATM'        => __( 'ATM 轉帳', 'wpbr-91app-paypages' ),
			'CVS'        => __( '超商代碼', 'wpbr-91app-paypages' ),
		);

		return isset( $types[ $pay_type ] ) ? $types[ $pay_type ] : $pay_type;
	}
}
