<?php
/**
 * Inventory Manager plugin file.
 *
 * Copyright (C) 2010-2020, Smackcoders Inc - info@smackcoders.com
 */

namespace Smackcoders\EISM;

if (!defined('ABSPATH')) {
	exit();
} // Exit if accessed directly

class StockImport {

	public function __construct() {

		add_action('admin_enqueue_scripts', [$this, 'enqueueRollbackScript']);
		add_action('manage_posts_extra_tablenav', [$this,'add_custom_import_button']);
		add_action('wp_ajax_process_csv_data', [$this, 'process_csv_data']);

	}

	public function enqueueRollbackScript() {
		global $pagenow;

		// Pass nonce and admin-ajax URL to script
		wp_localize_script('rollback-script', 'rollback_script_vars', [
			'nonce' => wp_create_nonce('rollback_sale_price_nonce'),
			'ajaxurl' => admin_url('admin-ajax.php'),
		]);

		wp_localize_script('custom-admin-scripts', 'custom_admin_ajax', [
			'nonce' => wp_create_nonce('custom_admin_ajax_nonce'),
			'ajax_url' => admin_url('admin-ajax.php'),
		]);
		//   }
	}

	public function add_custom_import_button($which) {

		echo '<div class="alignleft actions"  style=" display: flex; gap: 10px;">';
	      
		$img = plugins_url("../assets/easy-inventory-management-logo.png", __FILE__);
	
		echo "<img src= $img width='32' height='32'/ alt ='Inventory Manager'>";
		echo '<h2 style="color:#7F54B3; text-align: bottom;"> Inventory Manager</h2>';
		echo '<button id="custom-download-button" class="button" >Export Inventory</button>';
		echo '<input type="file" id="file" accept=".csv">';
		echo '<button id="custom-upload-button" class="button" >Import CSV</button>';
		echo '<button id="rollback-button" class="button" disabled >Rollback Inventory</button>';
		echo '</div>';

	}      


	public function process_csv_data() {
		check_ajax_referer('custom_admin_ajax_nonce', 'nonce');
			
		if (isset($_FILES['file']['error']) && UPLOAD_ERR_OK === $_FILES['file']['error']) {
			$upload_overrides = array( 'test_form' => false );
			$csv_file = wp_handle_upload(isset($_FILES['file']), $upload_overrides);
			$csv_file = $csv_file['file'];

			if ($csv_file && !isset($csv_file['error'])) {

				$file_url = $file['url'];
			} else {

				$error_message = $file['error'];
			}

			$handle = fopen($csv_file, 'r');
			$csv_data = array_map('str_getcsv', file($csv_file));
			$header = array_shift($csv_data); 

			// Loop through CSV data
			foreach ($csv_data as $row => $val) {

				$product_data = array_combine($header, $val);

				$product_id = $product_data['ID'];
				$product = wc_get_product($product_id);

				foreach ($product_data as $prodKey => $proVal) {
					$existing_product = wc_get_product_id_by_sku($product_data['_sku']);
					if (empty($existing_product) && 0 == $existing_product) {
						$prodID = wp_insert_post( array(
							'post_title'    => $product_data['name'],
							'post_status'   => 'publish',
							'post_type'     => 'product'
						) );


						update_post_meta ($prodID, $prodKey, $prodVal);

					} else {
						update_post_meta ($product_id, $prodKey, $prodVal);

					}
				}

			}   

			wp_send_json_success('Imported Successfully');
		} else {
			wp_send_json_error('Error while importing');
		}
	}



}
