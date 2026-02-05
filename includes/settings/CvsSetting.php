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

);
