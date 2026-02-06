<?php
/**
 * CVS Gateway settings
 *
 * @package wpbr-91app-pay-pages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings for 91APP CVS Gateway
 */
return array(

	'enabled'     => array(
		'title'   => __( '啟用/停用', 'wpbr-91app-pay-pages' ),
		'type'    => 'checkbox',
		'label'   => __( '啟用 91APP 超商代碼付款', 'wpbr-91app-pay-pages' ),
		'default' => 'no',
	),

	'title'       => array(
		'title'       => __( '付款方式名稱', 'wpbr-91app-pay-pages' ),
		'type'        => 'text',
		'description' => __( '客戶在結帳時看到的付款方式名稱', 'wpbr-91app-pay-pages' ),
		'default'     => __( '超商代碼', 'wpbr-91app-pay-pages' ),
		'desc_tip'    => true,
	),

	'description' => array(
		'title'       => __( '付款說明', 'wpbr-91app-pay-pages' ),
		'type'        => 'textarea',
		'description' => __( '客戶在結帳頁面看到的付款說明', 'wpbr-91app-pay-pages' ),
		'default'     => __( '取得代碼後至超商繳費', 'wpbr-91app-pay-pages' ),
		'desc_tip'    => true,
	),

	'expire_hours' => array(
		'title'             => __( '繳費期限（小時）', 'wpbr-91app-pay-pages' ),
		'type'              => 'number',
		'description'       => __( '繳費代碼的有效時數，最短 2 小時，最長 168 小時', 'wpbr-91app-pay-pages' ),
		'default'           => '72',
		'desc_tip'          => true,
		'custom_attributes' => array(
			'min'  => '2',
			'max'  => '168',
			'step' => '1',
		),
	),

);
