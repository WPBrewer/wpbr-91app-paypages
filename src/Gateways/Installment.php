<?php
/**
 * Installment Gateway class file
 *
 * @package wpbr-91app-paypages
 */

namespace WPBrewer\Payment91\PayPages\Gateways;

defined( 'ABSPATH' ) || exit;

/**
 * Installment Gateway class.
 * Handles credit card installment payments via 91APP Payments.
 */
class Installment extends GatewayBase {

	/**
	 * Gateway ID.
	 */
	const GATEWAY_ID = 'payment-91app-installment';

	/**
	 * PayType for 91APP API.
	 */
	const PAY_TYPE = 'CreditCard';

	/**
	 * Constructor.
	 */
	public function __construct() {

		parent::__construct();

		$this->id                 = self::GATEWAY_ID;
		$this->icon               = '';
		$this->has_fields         = false;
		$this->order_button_text  = __( '前往信用卡分期付款', 'wpbr-91app-paypages' );
		$this->method_title       = __( '91APP 信用卡分期', 'wpbr-91app-paypages' );
		$this->method_description = __( '透過 91APP Payments 使用信用卡分期付款', 'wpbr-91app-paypages' );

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
	 * Get the payType config array for API request.
	 * Includes Instalments array based on merchant settings.
	 *
	 * @return array
	 */
	public function get_pay_type_config(): array {
		$instalments = array_map( 'intval', (array) $this->get_option( 'instalments', array() ) );

		return array(
			'PayType'     => self::PAY_TYPE,
			'Instalments' => $instalments,
		);
	}

	/**
	 * Initialize gateway settings form fields.
	 */
	public function init_form_fields() {
		$this->form_fields = include PAYMENT91_PLUGIN_DIR . 'includes/settings/InstallmentSetting.php';
	}
}
