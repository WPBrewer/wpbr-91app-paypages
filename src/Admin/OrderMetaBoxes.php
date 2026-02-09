<?php
/**
 * OrderMetaBoxes class file
 *
 * @package wpbr-91app-paypages
 */

namespace WPBrewer\Payment91\PayPages\Admin;

defined( 'ABSPATH' ) || exit;

use Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController;
use WPBrewer\Payment91\PayPages\Api\Payment91Api;
use WPBrewer\Payment91\PayPages\Plugin;
use WPBrewer\Payment91\PayPages\Utils\OrderMeta;

/**
 * OrderMetaBoxes class for displaying payment details in order admin.
 */
class OrderMetaBoxes {

	/**
	 * Single instance of this class.
	 *
	 * @var OrderMetaBoxes|null
	 */
	private static $instance = null;

	/**
	 * Get single instance of this class.
	 *
	 * @return OrderMetaBoxes
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Initialize class and add hooks.
	 *
	 * @return void
	 */
	public static function init() {
		self::get_instance();

		add_action( 'add_meta_boxes', array( self::get_instance(), 'add_meta_boxes' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( self::get_instance(), 'enqueue_admin_styles' ) );
	}

	/**
	 * Enqueue admin styles.
	 *
	 * @return void
	 */
	public function enqueue_admin_styles() {
		$screen = get_current_screen();
		if ( $screen && in_array( $screen->id, array( 'shop_order', wc_get_page_screen_id( 'shop-order' ) ), true ) ) {
			wp_enqueue_style(
				'payment-91app-admin',
				PAYMENT91_PLUGIN_URL . 'assets/css/styles-admin.css',
				array(),
				PAYMENT91_VERSION
			);
		}
	}

	/**
	 * Add meta box to order edit screen.
	 *
	 * @param string $post_type         The post type.
	 * @param object $post_or_order_object The post or order object.
	 * @return void
	 */
	public function add_meta_boxes( $post_type, $post_or_order_object ) {
		$order = ( $post_or_order_object instanceof \WP_Post ) ? wc_get_order( $post_or_order_object->ID ) : $post_or_order_object;

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		if ( ! array_key_exists( $order->get_payment_method(), Plugin::$allowed_payments ) ) {
			return;
		}

		$screen = wc_get_container()->get( CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled()
			? wc_get_page_screen_id( 'shop-order' )
			: 'shop_order';

		add_meta_box(
			'payment-91app-order-meta-boxes',
			__( '91APP Payments Detail', 'wpbr-91app-paypages' ),
			array(
				self::get_instance(),
				'render_meta_box',
			),
			$screen,
			'side',
			'high'
		);
	}

	/**
	 * Render meta box content.
	 *
	 * @param object $post_or_order_object The post or order object.
	 * @return void
	 */
	public function render_meta_box( $post_or_order_object ) {
		$order = ( $post_or_order_object instanceof \WP_Post ) ? wc_get_order( $post_or_order_object->ID ) : $post_or_order_object;

		if ( ! $order ) {
			return;
		}

		$record_status = $order->get_meta( OrderMeta::RECORD_STATUS );
		$pay_type      = $order->get_meta( OrderMeta::PAY_TYPE );
		$trade_id      = $order->get_meta( OrderMeta::TRADE_ID );

		// Merchant Order ID.
		$serial_no         = $order->get_meta( OrderMeta::ORDER_SERIAL_NO );
		$merchant_order_id = $serial_no ? $order->get_id() . '-' . $serial_no : '';

		// Transaction time.
		$transaction_time         = $order->get_meta( OrderMeta::TRANSACTION_TIME );
		$transaction_time_display = '';
		if ( ! empty( $transaction_time ) && (int) $record_status >= 4 ) {
			$transaction_time_display = wp_date( 'Y/m/d H:i:s', (int) ( $transaction_time / 1000 ) );
		}

		echo '<table>';

		// Merchant Order ID.
		echo '<tr><td><strong>' . esc_html__( '商店訂單編號', 'wpbr-91app-paypages' ) . '</strong></td><td>' . esc_html( $merchant_order_id ) . '</td></tr>';

		// Trade ID.
		echo '<tr><td><strong>' . esc_html__( '交易編號', 'wpbr-91app-paypages' ) . '</strong></td><td>' . esc_html( $trade_id ) . '</td></tr>';

		// Pay Page URL.
		$pay_page_url = $order->get_meta( OrderMeta::PAY_PAGE_URL );
		if ( ! empty( $pay_page_url ) ) {
			echo '<tr><td><strong>' . esc_html__( '付款連結', 'wpbr-91app-paypages' ) . '</strong></td><td><a href="' . esc_url( $pay_page_url ) . '" target="_blank">' . esc_html__( '檢視', 'wpbr-91app-paypages' ) . '</a></td></tr>';
		} else {
			echo '<tr><td><strong>' . esc_html__( '付款連結', 'wpbr-91app-paypages' ) . '</strong></td><td>N/A</td></tr>';
		}

		// Pay Type.
		echo '<tr><td><strong>' . esc_html__( '支付方式', 'wpbr-91app-paypages' ) . '</strong></td><td>' . esc_html( $pay_type ? Payment91Api::get_pay_type_description( $pay_type ) : '' ) . '</td></tr>';

		// Record Status.
		if ( '' !== $record_status ) {
			$status_desc  = Payment91Api::get_status_description( $record_status );
			$status_class = (int) $record_status >= 4 ? 'success' : ( 1 === (int) $record_status ? 'pending' : 'failed' );
			echo '<tr><td><strong>' . esc_html__( '付款狀態', 'wpbr-91app-paypages' ) . '</strong></td><td><span class="payment-91app-status-' . esc_attr( $status_class ) . '">' . esc_html( $status_desc ) . '</span></td></tr>';
		} else {
			echo '<tr><td><strong>' . esc_html__( '付款狀態', 'wpbr-91app-paypages' ) . '</strong></td><td></td></tr>';
		}

		// Transaction Time.
		echo '<tr><td><strong>' . esc_html__( '付款時間', 'wpbr-91app-paypages' ) . '</strong></td><td>' . esc_html( $transaction_time_display ) . '</td></tr>';

		// ATM specific fields.
		if ( 'ATM' === $pay_type ) {
			echo '<tr><td><strong>' . esc_html__( '銀行代碼', 'wpbr-91app-paypages' ) . '</strong></td><td>' . esc_html( $order->get_meta( OrderMeta::ATM_BANK_CODE ) ) . '</td></tr>';
			echo '<tr><td><strong>' . esc_html__( '銀行名稱', 'wpbr-91app-paypages' ) . '</strong></td><td>' . esc_html( $order->get_meta( OrderMeta::ATM_BANK_NAME ) ) . '</td></tr>';
			echo '<tr><td><strong>' . esc_html__( '虛擬帳號', 'wpbr-91app-paypages' ) . '</strong></td><td>' . esc_html( $order->get_meta( OrderMeta::ATM_VIRTUAL_ACCOUNT ) ) . '</td></tr>';
			echo '<tr><td><strong>' . esc_html__( '繳費期限', 'wpbr-91app-paypages' ) . '</strong></td><td>' . esc_html( $order->get_meta( OrderMeta::ATM_EXPIRE_DATE ) ) . '</td></tr>';
		}

		// CVS specific fields.
		if ( 'CVS' === $pay_type ) {
			echo '<tr><td><strong>' . esc_html__( '繳費超商', 'wpbr-91app-paypages' ) . '</strong></td><td>7-ELEVEN</td></tr>';
			echo '<tr><td><strong>' . esc_html__( '繳費代碼', 'wpbr-91app-paypages' ) . '</strong></td><td>' . esc_html( $order->get_meta( OrderMeta::CVS_PAYMENT_CODE ) ) . '</td></tr>';
			echo '<tr><td><strong>' . esc_html__( '繳費期限', 'wpbr-91app-paypages' ) . '</strong></td><td>' . esc_html( $order->get_meta( OrderMeta::CVS_EXPIRE_DATE ) ) . '</td></tr>';
		}

		// Instalment info (CreditCard pay type).
		if ( 'CreditCard' === $pay_type ) {
			$is_instalment = $order->get_meta( OrderMeta::IS_INSTALMENT );
			echo '<tr><td><strong>' . esc_html__( '是否分期', 'wpbr-91app-paypages' ) . '</strong></td><td>' . esc_html( 'yes' === $is_instalment ? __( '是', 'wpbr-91app-paypages' ) : __( '否', 'wpbr-91app-paypages' ) ) . '</td></tr>';

			if ( 'yes' === $is_instalment ) {
				$instalment_info = $order->get_meta( OrderMeta::INSTALMENT_INFO );
				if ( is_array( $instalment_info ) ) {
					if ( ! empty( $instalment_info['numberOfInstalments'] ) ) {
						echo '<tr><td><strong>' . esc_html__( '分期期數', 'wpbr-91app-paypages' ) . '</strong></td><td>' . esc_html( $instalment_info['numberOfInstalments'] . '期' ) . '</td></tr>';
					}
					if ( ! empty( $instalment_info['firstPayment'] ) ) {
						echo '<tr><td><strong>' . esc_html__( '首期金額', 'wpbr-91app-paypages' ) . '</strong></td><td>' . esc_html( $instalment_info['firstPayment'] ) . '</td></tr>';
					}
					if ( ! empty( $instalment_info['eachPayment'] ) ) {
						echo '<tr><td><strong>' . esc_html__( '每期金額', 'wpbr-91app-paypages' ) . '</strong></td><td>' . esc_html( $instalment_info['eachPayment'] ) . '</td></tr>';
					}
				}
			}
		}

		echo '</table>';
	}
}
