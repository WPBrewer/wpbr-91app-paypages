<?php
/**
 * ATM Gateway class file
 *
 * @package wpbr-91app-paypages
 */

namespace WPBrewer\Payment91\PayPages\Gateways;

defined( 'ABSPATH' ) || exit;

/**
 * ATM Gateway class.
 * Handles ATM transfer payments via 91APP Payments.
 */
class Atm extends GatewayBase {

	/**
	 * Gateway ID.
	 */
	const GATEWAY_ID = 'payment-91app-atm';

	/**
	 * PayType for 91APP API.
	 */
	const PAY_TYPE = 'ATM';

	/**
	 * Constructor.
	 */
	public function __construct() {

		$this->icon               = '';
		$this->has_fields         = false;
		$this->order_button_text  = __( '前往 ATM 轉帳付款', 'wpbr-91app-paypages' );
		$this->method_title       = __( '91APP ATM 轉帳', 'wpbr-91app-paypages' );
		$this->method_description = __( '透過 91APP Payments 使用 ATM 轉帳付款', 'wpbr-91app-paypages' );

		parent::__construct();
	}

	/**
	 * Get the PayType for this gateway.
	 *
	 * @return string PayType value for 91APP API.
	 */
	public function get_pay_type(): string {
		return self::PAY_TYPE;
	}

	/**
	 * Get the payType config array with ATM expiry days.
	 *
	 * @return array
	 */
	public function get_pay_type_config(): array {
		return array(
			'PayType' => self::PAY_TYPE,
			'data'    => array(
				'expiresAfterDays' => max( 1, (int) $this->get_option( 'expire_days', 7 ) ),
				'bankCode'         => '013',
			),
		);
	}

	/**
	 * Get the Gateway ID.
	 *
	 * @return string Gateway ID.
	 */
	public static function get_gateway_id(): string {
		return self::GATEWAY_ID;
	}

	/**
	 * Get the features this gateway supports.
	 * ATM doesn't support refunds.
	 *
	 * @return array
	 */
	protected function get_supports(): array {
		return array( 'products' );
	}

	/**
	 * Initialize gateway settings form fields.
	 */
	public function init_form_fields() {
		$this->form_fields = include PAYMENT91_PLUGIN_DIR . 'includes/settings/AtmSetting.php';
	}
}
