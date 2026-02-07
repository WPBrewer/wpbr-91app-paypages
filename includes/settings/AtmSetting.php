<?php
/**
 * ATM Gateway settings
 *
 * @package wpbr-91app-paypages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings for 91APP ATM Gateway
 */
return array(

	'enabled'     => array(
		'title'   => __( '啟用/停用', 'wpbr-91app-paypages' ),
		'type'    => 'checkbox',
		'label'   => __( '啟用 91APP ATM 轉帳付款', 'wpbr-91app-paypages' ),
		'default' => 'no',
	),

	'title'       => array(
		'title'       => __( '付款方式名稱', 'wpbr-91app-paypages' ),
		'type'        => 'text',
		'description' => __( '客戶在結帳時看到的付款方式名稱', 'wpbr-91app-paypages' ),
		'default'     => __( 'ATM 轉帳', 'wpbr-91app-paypages' ),
		'desc_tip'    => true,
	),

	'description' => array(
		'title'       => __( '付款說明', 'wpbr-91app-paypages' ),
		'type'        => 'textarea',
		'description' => __( '客戶在結帳頁面看到的付款說明', 'wpbr-91app-paypages' ),
		'default'     => __( '使用 ATM 或網路銀行轉帳付款', 'wpbr-91app-paypages' ),
		'desc_tip'    => true,
	),

	'expire_days' => array(
		'title'             => __( '繳費期限（天）', 'wpbr-91app-paypages' ),
		'type'              => 'number',
		'description'       => __( '虛擬帳號的有效天數，最短為 1 天', 'wpbr-91app-paypages' ),
		'default'           => '7',
		'desc_tip'          => true,
		'custom_attributes' => array(
			'min'  => '1',
			'step' => '1',
		),
	),

);
