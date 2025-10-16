<?php

/**
 * Easy Inventory And Stock Manager Pro 
 *
 * Easy Inventory And Stock Manager plugin file.
 *
 * @package   Smackcoders\EISMPRO
 *
 * @wordpress-plugin
 * Plugin Name: Easy Inventory And Stock Manager Pro
 * Version:     1.0
 * Plugin URI:  https://www.smackcoders.com/
 * Description: Easy stock management plugin for Easy Inventory And Stock Managers
 * Author:      Smackcoders
 * Author URI:  https://www.smackcoders.com/wordpress.html
 * Text Domain: easy-inventory-and-stock-manager-pro
 * License:     GPL v2
 * Woo: 18734003831018:688f6b7c7f14a869ddd034018d955b73
 * Copyright (C) Smackcoders. - All Rights Reserved under Smackcoders Proprietary License
 * Unauthorized copying of this file, via any medium is strictly prohibited
 * Proprietary and confidential
 * You can contact Smackcoders at email address info@smackcoders.com.
 */

namespace Smackcoders\EISMPRO;

if (!defined('ABSPATH')) {
	exit();
} // Exit if accessed directly

use Smackcoders\EISMPRO\includes;

define('ESIMDIR', plugin_dir_path(__FILE__));
$controller = glob(__DIR__ . '/includes/*.php');
foreach ($controller as $controller_files) {
	include_once $controller_files;
}

$onOnPageUpdate = new EISM_OnPageUpload();
$log = new EISM_Log();
$EISM_BulkEdit = new EISM_BulkEdit();
//$stockImport = new StockImport();
$exportOptions = new EISM_ExportOptions();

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
		$screen = get_current_screen();

		if (isset($screen->id)) {
			// Sanitize the screen ID
			$screen_id = sanitize_text_field($screen->id);
			if ($screen_id === 'edit-product') {

					wp_register_script('toast-alert-js', plugins_url('assets/toastr.min.js', __FILE__), ['jquery'],
					'2.1.4',
					true);
					
					wp_enqueue_script('toast-alert-js');
					wp_enqueue_style('toast-css', plugins_url('assets/toastr.min.css', __FILE__), array(), '1.0');  
					
					wp_enqueue_style('smackcoders_eism', plugins_url('assets/css/smack-custom.css', __FILE__), array(), '1.0');  
				
					wp_enqueue_style('dataTables2.2.2', plugins_url('assets/dataTables2.2.2/datatables.min.css', __FILE__), array(), '1.0');  

					wp_enqueue_style('export-options-style', plugins_url('assets/css/export-options.css', __FILE__),array(), '1.0');
					wp_enqueue_script('export-options-script', plugins_url('assets/js/export-options.js', __FILE__), ['jquery'], '1.0', true);
			
					
					wp_enqueue_script(
						'smackcoders_eism_js',
						plugins_url('assets/js/smack-custom.js', __FILE__),
						[],
						'1.0',
						true
					);
			}
		}
		if (
			isset($screen->id) && 
			isset($_GET['page']) && 
			in_array(sanitize_key($_GET['page']), ['smackcoders_eism_inventory_logs', 'smackcoders_eism_backup_restore'], true)
		) {
			wp_register_script('toast-alert-js', plugins_url('assets/toastr.min.js', __FILE__), ['jquery'],
			'2.1.4',
			true);
			
			wp_enqueue_script('toast-alert-js');
			wp_enqueue_style('toast-css', plugins_url('assets/toastr.min.css', __FILE__), array(), '1.0');  
			
			wp_enqueue_style('smackcoders_eism', plugins_url('assets/css/smack-custom.css', __FILE__), array(), '1.0');  
		
			wp_enqueue_style('dataTables2.2.2', plugins_url('assets/dataTables2.2.2/datatables.min.css', __FILE__), array(), '1.0');  

			wp_enqueue_script(
				'smackcoders_eism_js',
				plugins_url('assets/js/smack-custom.js', __FILE__),
				[],
				'1.0',
				true
			);
			// Verify nonce
			// if (!isset($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], 'custom_admin_action')) {
			// 	wp_die(__('Security check failed.', 'easy-inventory-and-stock-manager'));
			// }
		wp_enqueue_script(
				'smack-log-backup-js',
				plugins_url('assets/js/smack-log-backup.js', __FILE__),
				[],
				'1.0',
				true
			);
			wp_enqueue_script(
				'dataTables2.2.2-js',
				plugins_url('assets/dataTables2.2.2/datatables.min.js', __FILE__),
				[],
				'1.0',
				true
			);
		}
		wp_localize_script('smackcoders_eism_js', 'smackcoders_eism_admin_ajax', [
			'nonce' => wp_create_nonce('smackcoders_eism_admin_ajax_nonce'),
			'ajax_url' => admin_url('admin-ajax.php'),
		]);
		include_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
}
$mainObj = new ESIM();


register_activation_hook(__FILE__, 'Smackcoders\\EISMPRO\\create_product_meta_rollback_table');

function create_product_meta_rollback_table(){
	global $wpdb;

	$rollback_table_name = $wpdb->prefix . "product_meta_rollback";
	/* phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared */
	$wpdb->query("CREATE TABLE IF NOT EXISTS $rollback_table_name (
		`id` INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
		`product_id` BIGINT(20) UNSIGNED NOT NULL,
		`meta_key` VARCHAR(255) NOT NULL,
		`prev_meta` TEXT NOT NULL,
		 prev_from DATETIME NULL,
  		 prev_to DATETIME NULL,
		`updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		INDEX (`meta_key`)  -- Add index to optimize meta_key queries
	) ENGINE=InnoDB");
	/* phpcs:enable */

$table_name = $wpdb->prefix . "backup_logs";
/* phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared */
$wpdb->query("CREATE TABLE IF NOT EXISTS $table_name (
	`log_id` INT AUTO_INCREMENT PRIMARY KEY,
    `file_name` VARCHAR(255) NOT NULL,
    `size` INT NOT NULL,
    `timestamp` DATETIME NOT NULL
) ENGINE=InnoDB");
/* phpcs:enable */



}

