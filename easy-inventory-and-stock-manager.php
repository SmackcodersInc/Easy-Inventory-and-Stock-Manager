<?php

/**
 * Easy Inventory And Stock Manager
 *
 * Easy Inventory And Stock Manager plugin file.
 *
 * @package   Smackcoders\EISM
 *
 * @wordpress-plugin
 * Plugin Name: Easy Inventory And Stock Manager
 * Version:     1.0.0
 * Plugin URI:  https://www.smackcoders.com/
 * Description: Easy stock management plugin for inventory managers
 * Author:      Smackcoders
 * Author URI:  https://www.smackcoders.com/wordpress.html
 * Text Domain: easy-inventory-and-stock-manager
 * Domain Path: /languages
 * License:     GPL v3
 * Requires Plugins: woocommerce
 *
 * WC requires at least: 4.0.0
 * WC tested up to: 8.9.3
 * Woo: 18734003831018:688f6b7c7f14a869ddd034018d955b73
 *
 * Copyright (C) Smackcoders. - All Rights Reserved under Smackcoders Proprietary License
 * Unauthorized copying of this file, via any medium is strictly prohibited
 * Proprietary and confidential
 * You can contact Smackcoders at email address info@smackcoders.com.
 */

namespace Smackcoders\EISM;

if (!defined('ABSPATH')) {
	exit();
} // Exit if accessed directly

use Smackcoders\EISM\includes;

define('ESIMDIR', plugin_dir_path(__FILE__));
$controller = glob(__DIR__ . '/includes/*.php');
foreach ($controller as $controller_files) {
	include_once $controller_files;
}

$onOnPageUpdate = new OnPageUpload();
$log = new Log();
$oneClickReversal = new OneClickReversal();
$bulkEdit = new BulkEdit();
$prodDownload = new ProdDownload();
$stockImport = new StockImport();
//$vis = new VisualIndicator();

class ESIM {

	public $version = '1.0';
	public function __construct() {
		if (!function_exists('is_plugin_active')) {
			include_once ABSPATH . 'wp-admin/includes/plugin.php';
			include_once( ABSPATH . 'wp-includes/pluggable.php' );
		}
		if (is_plugin_active('woocommerce/woocommerce.php')) {
			add_action('admin_enqueue_scripts', [$this, 'enqueueRollbackScript']);       
		}
	}

	public function enqueueRollbackScript() {
	   wp_register_script('toast-alert-js', plugins_url('assets/toastr.min.js', __FILE__), ['jquery'],
		'2.1.3',
		true);

		wp_enqueue_script('toast-alert-js');
		wp_enqueue_style('toast-css', plugins_url('assets/toastr.min.css', __FILE__), array(), '1.0');  

		wp_enqueue_script(
			'custom-admin-scripts',
			plugins_url('assets/roll-back.js', __FILE__),
			['jquery'],
			'1.0',
			true
		);
		wp_localize_script('custom-admin-scripts', 'custom_admin_ajax', [
			'nonce' => wp_create_nonce('custom_admin_ajax_nonce'),
			'ajax_url' => admin_url('admin-ajax.php'),
		]);
		include_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
}
$mainObj = new ESIM();

