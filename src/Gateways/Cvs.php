<?php
/**
 * CVS Gateway class file
 *
 * @package wpbr-91app-paypages
 */

namespace WPBrewer\Payment91\PayPages\Gateways;

defined( 'ABSPATH' ) || exit;

/**
 * CVS Gateway class.
 * Handles convenience store code payments via 91APP Payments.
 */
class Cvs extends GatewayBase {

	/**
	 * Gateway ID.
	 */
	const GATEWAY_ID = 'payment-91app-cvs';

	/**
	 * PayType for 91APP API.
	 */
	const PAY_TYPE = 'CVS';

	/**
	 * Constructor.
	 */
	public function __construct() {

		$this->icon               = '';
		$this->has_fields         = false;
		$this->order_button_text  = __( '前往超商代碼付款', 'wpbr-91app-paypages' );
		$this->method_title       = __( '91APP 超商代碼', 'wpbr-91app-paypages' );
		$this->method_description = __( '透過 91APP Payments 使用超商代碼付款', 'wpbr-91app-paypages' );

		// CVS minimum amount is 30 TWD.
		$this->min_amount = 30;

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
	 * Get the payType config array with CVS expiry hours.
	 *
	 * @return array
	 */
	public function get_pay_type_config(): array {
		$hours = (int) $this->get_option( 'expire_hours', 72 );
		$hours = max( 2, min( 168, $hours ) );
		return array(
			'PayType' => self::PAY_TYPE,
			'data'    => array(
				'expiresAfterHours' => $hours,
				'cvsType' => 'SevenEleven',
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
	 * CVS doesn't support refunds.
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
		$this->form_fields = include PAYMENT91_PLUGIN_DIR . 'includes/settings/CvsSetting.php';
	}
}
