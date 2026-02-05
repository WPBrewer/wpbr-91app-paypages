<?php
/**
 * ATM Gateway class file
 *
 * @package wpbr-91app-pay-pages
 */

namespace WPBrewer\Payment91\Gateways;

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
		$this->id                 = self::GATEWAY_ID;
		$this->icon               = '';
		$this->has_fields         = false;
		$this->order_button_text  = __( '前往 ATM 轉帳付款', 'wpbr-91app-pay-pages' );
		$this->method_title       = __( '91APP ATM 轉帳', 'wpbr-91app-pay-pages' );
		$this->method_description = __( '透過 91APP Payments 使用 ATM 轉帳付款', 'wpbr-91app-pay-pages' );

		// ATM doesn't support refunds.
		$this->supports = array( 'products' );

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
	 * Get the Gateway ID.
	 *
	 * @return string Gateway ID.
	 */
	public static function get_gateway_id(): string {
		return self::GATEWAY_ID;
	}

	/**
	 * Initialize gateway settings form fields.
	 */
	public function init_form_fields() {
		$this->form_fields = include PAYMENT91_PLUGIN_DIR . 'includes/settings/AtmSetting.php';
	}
}
