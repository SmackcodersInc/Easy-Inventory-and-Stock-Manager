<?php
/**
 * Easy Inventory And Stock Manager plugin file.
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

		echo "<img src= $img width='32' height='32' alt ='Easy Inventory And Stock Manager'>";
		echo '<h2 style="color:#7F54B3; text-align: bottom;"> Easy Inventory And Stock Manager</h2>';
		echo '<button id="custom-download-button" class="button" >Export Inventory</button>';
		echo '<input type="file" id="file" style="width: 200px;" accept=".csv">';
		echo '<button id="custom-upload-button" class="button" >Import CSV</button>';
		echo '<button id="rollback-button" class="button" style="position: absolute; right: 0;" disabled >Rollback Inventory</button>';
		echo '</div>';

	}   


	public function process_csv_data() {
		check_ajax_referer('custom_admin_ajax_nonce', 'nonce');

		if (isset($_FILES['file']) && UPLOAD_ERR_OK === $_FILES['file']['error']) {

			$upload_overrides = array( 'test_form' => false );
			$csv_file = wp_handle_upload($_FILES['file'], $upload_overrides);
			$csv_file = $csv_file['file'];

			if ($csv_file && !isset($csv_file['error'])) {

				$file_url = $file['url'];
			} else {

				$error_message = $file['error'];
			}

			$handle = fopen($csv_file, 'r');
			$csv_data = array_map('str_getcsv', file($csv_file));
			$header = array_shift($csv_data); 

			foreach ($csv_data as $row) {
				if (count($row) < count($header)) {
					continue; 
				}
				$product_data = array_combine($header, $row);
				$existing_product = wc_get_product_id_by_sku($product_data['_sku']);

				if (empty($existing_product) && 0 == $existing_product) {

					$post_id = wp_insert_post(array(
						'post_title'  => $product_data['name'],
						'post_status' => 'publish',
						'post_type'   => 'product'
					));
				}
				else{
					$post_id = $existing_product;
				}

				if ($post_id) {

					update_post_meta($post_id, '_regular_price', $product_data['_price']);
					update_post_meta($post_id, '_stock', $product_data['_stock']);
					update_post_meta($post_id, '_sku', $product_data['_sku']);
					update_post_meta($post_id, '_price', $product_data['_price']);
					update_post_meta($post_id, '_sale_price', $product_data['_sale_price']);
					update_post_meta($post_id, '_sold_individuality', $product_data['_sold_individuality']);
					update_post_meta($post_id, '_low_stock_amount', $product_data['_low_stock_amount']);
					update_post_meta($post_id, '_customer_returns', $product_data['_customer_returns']);
					update_post_meta($post_id, '_gross_profit', $product_data['_gross_profit']);
					update_post_meta($post_id, '_weight', $product_data['_weight']);
					update_post_meta($post_id, '_height', $product_data['_height']);
					update_post_meta($post_id, '_length', $product_data['_length']);
					update_post_meta($post_id, '_width', $product_data['_width']);
					update_post_meta($post_id, '_back_orders', $product_data['_back_orders']);

					if (!empty($product_data['categories'])) {
						$categories = array_map('trim', explode(',', $product_data['categories']));
						wp_set_object_terms($post_id, $categories, 'product_cat');
					}


				}
			}


			wp_send_json_success('Imported Successfully');
		} else {
			wp_send_json_error('Error while importing');
		}
	}



}
