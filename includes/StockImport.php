<?php
/**
 * Easy Inventory And Stock Manager plugin file.
 *
 * Copyright (C) 2010-2020, Smackcoders Inc - info@smackcoders.com
 */

namespace Smackcoders\EISM;

if (!defined("ABSPATH")) {
	exit();
} // Exit if accessed directly

class StockImport
{
	public function __construct()
	{ 

		add_action("admin_enqueue_scripts", [$this, "enqueueRollbackScript"]);
		add_action('manage_posts_extra_tablenav', [$this,'add_custom_import_button']);
		add_action('wp_ajax_import_products_from_csv',[$this, 'import_products_from_csv']);
		add_action('wp_ajax_process_csv_data',[$this, 'process_csv_data']);

	}

	public function enqueueRollbackScript()
	{
		global $pagenow;

		// Pass nonce and admin-ajax URL to script
		wp_localize_script("rollback-script", "rollback_script_vars", [
			"nonce" => wp_create_nonce("rollback_sale_price_nonce"),
			"ajaxurl" => admin_url("admin-ajax.php"),
		]);

		wp_localize_script("custom-admin-scripts", "custom_admin_ajax", [
			"nonce" => wp_create_nonce("custom_admin_ajax_nonce"),
			"ajax_url" => admin_url("admin-ajax.php"),
		]);
		//   }
	}

	public function add_custom_import_button($which) {

		echo '<div class="alignleft actions">';
		echo '<input type="file" id="file" accept=".csv">';
		echo '<button id="custom-upload-button" class="button">Upload CSV</button>';
		echo '</div>';

	}      


	public function process_csv_data() {
		check_ajax_referer('custom_admin_ajax_nonce', 'nonce');
		if (isset($_FILES['file'])) {
			$csv_file = $_FILES['file']['tmp_name'];
			$handle = fopen($csv_file, 'r');
			$csv_data = array_map('str_getcsv', file($csv_file));
			$header = array_shift($csv_data); 

			// Loop through CSV data
			foreach($csv_data as $row => $val){

				$product_data = array_combine($header, $val);
				error_log(print_r($product_data,true), 3, "/var/www/html/error.log");

				$product_id = $product_data['ID'];
				$product = wc_get_product($product_id);

				foreach($product_data as $prodKey => $proVal){
					$existing_product = wc_get_product_id_by_sku($product_data['_sku']);

					if(empty($existing_product) && $existing_product == 0){
						$prodID = wp_insert_post( array(
							'post_title'    => $product_data['name'],
							'post_status'   => 'publish',
							'post_type'     => 'product'
						) );


						update_post_meta ($prodID,$prodKey,$prodVal);

					}
				}

			}   

			wp_send_json_success('Imported Successfully');
		} else {
			wp_send_json_error('Error while importing');
		}
	}

	public function import_products_from_csv() {
		check_ajax_referer('custom_admin_ajax_nonce', 'nonce');

		if (!empty($_FILES['csv_file']['tmp_name'])) {
			$csv_file = $_FILES['csv_file']['tmp_name'];

			// Parse CSV file
			$csv_data = array_map('str_getcsv', file($csv_file));

			// Loop through each row
			foreach ($csv_data as $row) {
				$product_id = $row[0]; // Assuming the product ID is in the first column        
				wp_insert_post($row); 
			}
			$result['success'] = true;
			$result['message'] = 'Products imported successfully.';
			echo wp_json_encode($result);
		} else {

			$result['success'] = false;
			$result['message'] = 'No CSV file uploaded.';
			echo wp_json_encode($result);

		}
		wp_die();
	}


}
