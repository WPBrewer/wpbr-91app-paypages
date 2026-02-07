<?php
/**
 * Installment Gateway settings
 *
 * @package wpbr-91app-paypages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings for 91APP Installment Gateway
 */
return array(

	'enabled'      => array(
		'title'   => __( '啟用/停用', 'wpbr-91app-paypages' ),
		'type'    => 'checkbox',
		'label'   => __( '啟用 91APP 信用卡分期付款', 'wpbr-91app-paypages' ),
		'default' => 'no',
	),

	'title'        => array(
		'title'       => __( '付款方式名稱', 'wpbr-91app-paypages' ),
		'type'        => 'text',
		'description' => __( '客戶在結帳時看到的付款方式名稱', 'wpbr-91app-paypages' ),
		'default'     => __( '信用卡分期付款', 'wpbr-91app-paypages' ),
		'desc_tip'    => true,
	),

	'description'  => array(
		'title'       => __( '付款說明', 'wpbr-91app-paypages' ),
		'type'        => 'textarea',
		'description' => __( '客戶在結帳頁面看到的付款說明', 'wpbr-91app-paypages' ),
		'default'     => __( '使用信用卡分期付款', 'wpbr-91app-paypages' ),
		'desc_tip'    => true,
	),

	'instalments'  => array(
		'title'       => __( '分期期數', 'wpbr-91app-paypages' ),
		'type'        => 'multiselect',
		'class'       => 'wc-enhanced-select',
		'description' => __( '選擇要提供的分期期數，顧客可於付款頁面選擇', 'wpbr-91app-paypages' ),
		'default'     => array( '3', '6', '12' ),
		'desc_tip'    => true,
		'options'     => array(
			'3'  => __( '3期', 'wpbr-91app-paypages' ),
			'6'  => __( '6期', 'wpbr-91app-paypages' ),
			'9'  => __( '9期', 'wpbr-91app-paypages' ),
			'12' => __( '12期', 'wpbr-91app-paypages' ),
			'18' => __( '18期', 'wpbr-91app-paypages' ),
			'24' => __( '24期', 'wpbr-91app-paypages' ),
			'30' => __( '30期', 'wpbr-91app-paypages' ),
		),
	),

);
