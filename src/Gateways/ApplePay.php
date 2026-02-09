<?php
/**
 * ApplePay Gateway class file
 *
 * @package wpbr-91app-paypages
 */

namespace WPBrewer\Payment91\PayPages\Gateways;

defined( 'ABSPATH' ) || exit;

/**
 * ApplePay Gateway class.
 * Handles Apple Pay payments via 91APP Payments.
 */
class ApplePay extends GatewayBase {

	/**
	 * Gateway ID.
	 */
	const GATEWAY_ID = 'payment-91app-applepay';

	/**
	 * PayType for 91APP API.
	 */
	const PAY_TYPE = 'ApplePay';

	/**
	 * Constructor.
	 */
	public function __construct() {

		parent::__construct();
		
		$this->id                 = self::GATEWAY_ID;
		$this->icon               = '';
		$this->has_fields         = false;
		$this->order_button_text  = __( '前往 Apple Pay 付款', 'wpbr-91app-paypages' );
		$this->method_title       = __( '91APP Apple Pay', 'wpbr-91app-paypages' );
		$this->method_description = __( '透過 91APP Payments 使用 Apple Pay 付款', 'wpbr-91app-paypages' );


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
		$this->form_fields = include PAYMENT91_PLUGIN_DIR . 'includes/settings/ApplePaySetting.php';
	}
}
