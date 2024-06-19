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

class ProdDownload {

	public function __construct() {
		add_action('admin_enqueue_scripts', [$this, 'enqueueRollbackScript']);
	//	add_action('manage_posts_extra_tablenav', [$this,'add_custom_download_button']);
		add_action('wp_ajax_download_products_csv', [$this,'download_products_csv']);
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


	public function download_products_csv() {
		check_ajax_referer('custom_admin_ajax_nonce', 'nonce');
		$args = array(
			'post_type' => 'product',
			'posts_per_page' => -1,
			'post_status'    => 'publish'
		);
		$products = get_posts($args);
	

		
		$csv_output = array();
		$csv_output[] = array('ID', 'name', '_sku', '_price', '_stock', '_regular_price','_sale_price','_sold_individuality','_low_stock_amount','_customer_returns','_gross_profit','_weight','_height','_length','_width','_back_orders');
		foreach ($products as $product) {
			$product_data[] = array(
				$product->ID,
				get_the_title($product),
				get_post_meta($product->ID, '_sku', true),
				get_post_meta($product->ID, '_price', true),
				get_post_meta($product->ID, '_stock', true),
				get_post_meta($product->ID, '_regular_price', true),
				get_post_meta($product->ID, '_sale_price', true),
				get_post_meta($product->ID, '_sold_individuality', true),
				get_post_meta($product->ID, '_low_stock_amount', true),
				get_post_meta($product->ID, '_customer_returns', true),
				get_post_meta($product->ID, '_gross_profit', true),
				get_post_meta($product->ID, '_weight', true),
				get_post_meta($product->ID, '_height', true),
				get_post_meta($product->ID, '_length', true),
				get_post_meta($product->ID, '_width', true),
				get_post_meta($product->ID, '_back_orders', true)
				
				
				

			);
			
		}

		$csv_data = array_merge($csv_output, $product_data);

		$csv = '';
		foreach ($csv_data as $row) {
			// Escape special characters and wrap each field in double quotes
			$csv .= '"' . implode('","', array_map('html_entity_decode', $row)) . '"' . "\n";
		}
	
		wp_send_json_success($csv);
	}

	public function add_custom_download_button($which) {
		echo '<div class="alignleft actions"  style=" display: flex; gap: 10px;">';
		echo '<button id="custom-download-button" class="button">Export Inventory</button>';
		echo '</div>';

	}      
}
