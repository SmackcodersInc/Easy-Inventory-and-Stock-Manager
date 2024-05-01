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
		echo '<input type="file" id="csv-upload" accept=".csv">';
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
			foreach($csv_data as $row){
				$product_data = array_combine($header, $row);

				foreach($product_data as $prodKey => $proVal){
					$prodID = $product_data['ID'];
					update_post_meta ($prodID,$prodKey,$prodVal);
				}

			}   
			wp_send_json_success();
		} else {
			wp_send_json_error();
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
