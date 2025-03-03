<?php

/**
 * Easy Inventory And Stock Manager plugin file.
 *
 * Copyright (C) 2010-2020, Smackcoders Inc - info@smackcoders.com
 */

namespace Smackcoders\EISM;

if (!defined('ABSPATH')) {
    exit();
}

class EISM_Log
{
    public function __construct()
    {
        add_action('admin_menu', [$this, 'eism_inventory_logs_menu']);

        
        add_action('wp_ajax_fetch_inventory_logs', [
            $this,
            'eism_logList',
        ]);
       

        add_action('wp_ajax_backup', [
            $this,
            'eism_backupSettings',
        ]);
       
    }

 


  
    

    public function eism_backupSettings()
    {
        check_ajax_referer('smackcoders_eism_admin_ajax_nonce', 'nonce');

        // Verify if data is received
        if (isset($_POST['data'])) {
            // Step 1: Remove slashes
            $json_data = wp_unslash( sanitize_text_field( wp_unslash( $_POST['data'] ) ) );
        
            // Step 2: Decode JSON into an associative array
            $data = json_decode($json_data, true);
        
            // Step 3: Validate JSON data
            if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
                // Step 4: Sanitize data before storing
                $sanitized_data = array_map(function ($value) {
                    if (is_array($value)) {
                        return array_map('sanitize_text_field', $value); // Sanitize nested arrays
                    }
                    return sanitize_text_field($value); // Sanitize strings/numbers
                }, $data);
        
                // Step 5: Store sanitized data in wp_options
                update_option('eism_backupsettings', $sanitized_data);
            }
            wp_send_json_success($sanitized_data);
        }

                // Return the saved data
                
            
         else {
            wp_send_json_error(['message' => 'No data received']);
        }

        wp_die(); // Required to terminate AJAX request
    }


    // Function to get overall stock data
    public function eism_logList()
    {
        check_ajax_referer('smackcoders_eism_admin_ajax_nonce', 'nonce');

        // Step 1: Get all products
        $products = $this->getAllProducts();

        // Step 2: Get stock information for each product
        $stock_data = [];
        foreach ($products as $product) {
            $product_id = $product->ID;

            // Fetch stock details (stock quantity, reserved stock, etc.)
            $stock_info = $this->getProductStockInfo($product_id);
            $stock_data[] = $stock_info;
        }
        //  wp_send_json_success($stock_data);
        //  print_r($stock_data);
        if (!empty($stock_data)) {
            wp_send_json_success(['data' => $stock_data]);
        } else {
            wp_send_json_error(['message' => 'No backup logs found']);
        }
        // Step 3: Return the stock data
    }

    // Get all WooCommerce products (Products are stored as "post_type = product")
    private function getAllProducts()
    {
        global $wpdb;
        global $wpdb;

$query = "
    SELECT ID, post_title 
    FROM {$wpdb->posts}
    WHERE post_type = %s 
    AND post_status = %s
";

  /* phpcs:disable WordPress.DB.PreparedSQL.NotPrepared */
     
   
// Prepare the query using the actual values ('product' and 'publish') as parameters
$query = $wpdb->prepare($query, 'product', 'publish');

// Execute the prepared query
$products = $wpdb->get_results($query);
/* phpcs:enable */
        return $products;
    }

    // Get stock details for a specific product
    private function getProductStockInfo($product_id)
    {
        global $wpdb;
        // Get stock quantity from _stock
        $stock_quantity = $this->getMetaValue($product_id, '_stock');
        $stock_status = $this->getMetaValue($product_id, '_stock_status');

        // Get reserved stock (for this example, let's assume reserved stock is a custom field or a WooCommerce extension feature)
        $reserved_stock = $this->getReservedStock($product_id);

        // Get returns (order items marked as 'returned' or similar)
        $returns = $this->getReturns($product_id);

        // Get incoming shipments (assuming there's a custom table or meta for incoming shipments)
        $incoming_shipments = $this->getIncomingShipments($product_id);

        // Get damages (assuming there's a custom field or table for damage tracking)
        $damages = $this->getDamages($product_id);

        // Aggregate all stock info
        return [
            'product_id' => $product_id,
            'stock_quantity' => $stock_quantity,
            'stock_status' => $stock_status,
            'reserved_stock' => $reserved_stock,
            'returns' => $returns,
            'incoming_shipments' => $incoming_shipments,
            'damages' => $damages
        ];
    }

    public function logBackupInfo($filename, $filepath)
    {
        global $wpdb;
        $filesize = filesize($filepath);
        $wpdb->insert(
            $wpdb->prefix . 'backup_logs',
            [
            'file_name' => $filename,
            'size' => $filesize,
            'timestamp' => current_time('mysql')
            ],
            ['%s', '%d', '%s']
        );
    }


    // Get meta value from wp_postmeta table (generalized function)
    private function getMetaValue($product_id, $meta_key)
    {
        global $wpdb;
        $meta_value = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s LIMIT 1",
                $product_id,
                $meta_key
            )
        );
        return $meta_value;
    }

    // Get reserved stock (example with a custom approach, adapt based on your implementation)
    private function getReservedStock($product_id)
    {
        global $wpdb;
        // Assuming reserved stock is stored as a custom order item meta field with the key "_reserved_stock"
        $query = "
				SELECT SUM(meta_value)
				FROM {$wpdb->prefix}woocommerce_order_itemmeta
				WHERE meta_key = '_reserved_stock' AND order_item_id IN (
					SELECT order_item_id 
					FROM {$wpdb->prefix}woocommerce_order_items
					WHERE order_id IN (
						SELECT ID 
						FROM {$wpdb->posts}
						WHERE post_type = 'shop_order' AND post_status = 'wc-processing'
					)
				)
			";
     
           /* phpcs:disable WordPress.DB.PreparedSQL.NotPrepared */ 
        $reserved_stock = $wpdb->get_var($query);

        return $reserved_stock ?: 0; // Return 0 if no reserved stock is found
    }

    // Get returns (if tracked through an order return mechanism)
    private function getReturns($product_id)
    {
      
        global $wpdb;

       $returns = $wpdb->get_var(
    $wpdb->prepare(
        "SELECT COUNT(*) 
         FROM {$wpdb->prefix}woocommerce_order_items oi
         JOIN {$wpdb->prefix}woocommerce_order_itemmeta oim
         ON oi.order_item_id = oim.order_item_id
         WHERE oim.meta_key = '_product_id' 
         AND oim.meta_value = %d
         AND oi.order_id IN (
             SELECT ID 
             FROM {$wpdb->posts} 
             WHERE post_type = 'shop_order' 
             AND post_status = %s
         )",
        $product_id, 'wc-refunded'
    )
);
        return $returns ?: 0; // Return 0 if no returns
    }

    // Get incoming shipments (example, adjust for your system)
    private function getIncomingShipments($product_id)
    {
        // You can replace this with a custom query for incoming shipments tracking
        return 0; // Placeholder value for now
    }

    // Get damages (example, adjust for your system)
    private function getDamages($product_id)
    {
        // You can replace this with a custom query or meta value for tracking damages
        return 0; // Placeholder value for now
    }







    public function eism_inventory_logs_menu()
    {
            if (!function_exists('is_plugin_active')) {
                include_once ABSPATH . 'wp-admin/includes/plugin.php';
                include_once( ABSPATH . 'wp-includes/pluggable.php' );
            }
            
            if (!is_plugin_active('easy-inventory-and-stock-manager-pro/easy-inventory-and-stock-manager-pro.php')) {
          

                add_submenu_page(
                    'edit.php?post_type=product',
                    'Inventory Logs',
                    'Inventory Logs',
                    'manage_options',
                    'smackcoders_eism_inventory_logs',
                    [$this, 'inventory_logs_page']
                );
            }
      
    }

    /**
     * Generates dummy log data
     */
    private function get_dummy_logs($count = 20)
    {
        $logs = [];
        for ($i = 1; $i <= $count; $i++) {
            $logs[] = [
                'log_id' => $i,
                'timestamp' => current_time('mysql'),
                'reserved_stock' => wp_rand(1, 100),
                'lost' => wp_rand(1, 10),
                'returns' => wp_rand(1, 5),
                'inbound_stock' => wp_rand(1, 20),
                'damages' => wp_rand(1, 3),
            ];
        }
        return $logs;
    }

  


    
 

    /**
     * Displays the inventory logs page
     */

    public function inventory_logs_page()
    {
        $logs = $this->get_dummy_logs();
        ?>
        <div class="wrap inventory-logs">
            <h2 style="padding: 1rem 0;margin-bottom:1rem;border-bottom:1px solid #ddd;">Inventory Logs</h2>

            <table id="inventoryLogTable" class="wp-list-table widefat fixed striped inventory-logs-table">
                <thead>
                    <tr>
                        <th style="width:10%;">Product ID</th>
                        <th style="width:10%;">Stock Qty</th>
                        <th style="width:10%;">Stock Status</th>
                        <th style="width:10%;">Reserved Stock</th>
                        <th style="width:10%;">Returns</th>
                        <th style="width:10%;">Inbound Stock</th>
                        <th style="width:10%;">Damages</th>
                    </tr>
                </thead>
                <tbody>

                </tbody>
            </table>
        </div>
        <?php
    }


  

  
}





?>