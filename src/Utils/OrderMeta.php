<?php
/**
 * Order Meta Keys utility class
 *
 * @package wpbr-91app-paypages
 */

namespace WPBrewer\Payment91\PayPages\Utils;

defined( 'ABSPATH' ) || exit;

/**
 * OrderMeta class.
 * Centralized constants for all 91APP order meta keys.
 */
class OrderMeta {

	/**
	 * Pay page URL for payment redirection.
	 */
	const PAY_PAGE_URL = '_91app_pay_page_url';

	/**
	 * Trade ID from 91APP.
	 */
	const TRADE_ID = '_91app_trade_id';

	/**
	 * Record status from 91APP.
	 */
	const RECORD_STATUS = '_91app_record_status';

	/**
	 * Payment type (CreditCard, ATM, CVS, etc.).
	 */
	const PAY_TYPE = '_91app_pay_type';

	/**
	 * Authorization code for credit card payments.
	 */
	const AUTH_CODE = '_91app_auth_code';

	/**
	 * Transaction time.
	 */
	const TRANSACTION_TIME = '_91app_transaction_time';

	/**
	 * Credit card info (first 6 + last 4 digits).
	 */
	const CARD_INFO = '_91app_card_info';

	/**
	 * Whether the payment is instalment.
	 */
	const IS_INSTALMENT = '_91app_is_instalment';

	/**
	 * Instalment information.
	 */
	const INSTALMENT_INFO = '_91app_instalment_info';

	/**
	 * ATM bank code.
	 */
	const ATM_BANK_CODE = '_91app_atm_bank_code';

	/**
	 * ATM bank name.
	 */
	const ATM_BANK_NAME = '_91app_atm_bank_name';

	/**
	 * ATM virtual account number.
	 */
	const ATM_VIRTUAL_ACCOUNT = '_91app_atm_virtual_account';

	/**
	 * ATM payment expire date.
	 */
	const ATM_EXPIRE_DATE = '_91app_atm_expire_date';

	/**
	 * CVS payment code.
	 */
	const CVS_PAYMENT_CODE = '_91app_cvs_payment_code';

	/**
	 * CVS payment expire date.
	 */
	const CVS_EXPIRE_DATE = '_91app_cvs_expire_date';

	/**
	 * Order serial number for payment retry.
	 */
	const ORDER_SERIAL_NO = '_91app_order_serial_no';

	/**
	 * Refund trade ID from 91APP.
	 */
	const REFUND_TRADE_ID = '_91app_refund_trade_id';

	/**
	 * Refund record status from 91APP.
	 */
	const REFUND_RECORD_STATUS = '_91app_refund_record_status';

	/**
	 * Refund date timestamp.
	 */
	const REFUND_DATE = '_91app_refund_date';
}
