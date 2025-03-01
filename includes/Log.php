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

        add_action('wp_ajax_fetch_backup_logs', [
            $this,
            'eism_backupList',
        ]);
        add_action('wp_ajax_fetch_inventory_logs', [
            $this,
            'eism_logList',
        ]);
        add_action('wp_ajax_deleteBackup', [
            $this,
            'eism_deletebackup',
        ]);

        add_action('wp_ajax_backup', [
            $this,
            'eism_backupSettings',
        ]);
        add_action('wp_ajax_rollbackbackup', [
            $this,
            'eism_rollback',
        ]);
    }

 


    public function eism_rollback()
    {
        check_ajax_referer('custom_admin_ajax_nonce', 'nonce');

        global $wpdb;

         // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        $data = json_decode(wp_unslash($_POST['data']), true);

        $filename = isset($data['fileName']) ? sanitize_file_name($data['fileName']) : '';

        $upload = wp_upload_dir();
        $upload_dir = $upload['basedir'] . '/eism/rollback_files/';

        $filepath = $upload_dir . $filename;


        if (file_exists($filepath)) {
            global $wpdb;

            // Read the SQL file
            $sql_query = file_get_contents($filepath);

            // Replace static `wp_` prefix with the actual WordPress prefix
            $sql_query = str_replace('wp_', $wpdb->prefix, $sql_query);

            // Split and execute queries safely
            $queries = explode(";\n", $sql_query);

            foreach ($queries as $query) {
                $query = trim($query);
                if (!empty($query)) {
                  
/* phpcs:disable WordPress.DB.PreparedSQL.NotPrepared */
                    $prepared_query = $wpdb->prepare($query); // Ensures security
                    $result = $wpdb->query($prepared_query);
                    
                    /* phpcs:enable */
                    if ($result === false) {
                      
                        return  $wpdb->last_error;
                    }
                }
            }

            
            //echo "SQL import completed.";


            // Return success message
            return wp_send_json_success([
                'message' => 'Rollback Completed',
                'filename' => $filename,
                'timestamp' => current_time('mysql')
            ]);
        } else {
            return wp_send_json_error([
                'message' => 'File not exists',
                'filename' => $filename
            ]);
        }
    }

    public function eism_deleteBackup()
    {
        check_ajax_referer('custom_admin_ajax_nonce', 'nonce');


        global $wpdb;

        $upload_dir = wp_upload_dir();
        $upload_dir = $upload_dir['basedir'];
        $upload_dir = $upload_dir . '/eism/rollback_files/';
         // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        $data = json_decode(wp_unslash($_POST['data']), true);

        $filename = isset($data['fileName']) ? sanitize_file_name($data['fileName']) : '';


        $filepath = $upload_dir . '/' . $filename;

        if (file_exists($filepath) && wp_delete_file($filepath)) {
            $wpdb->delete($wpdb->prefix . 'backup_logs', ['file_name' => $filename]);
            wp_send_json_success(['message' => 'Backup Deleted']);
        } else {
            wp_send_json_error(['message' => 'Error Deleting Backup']);
        }
    }
    

    public function eism_backupSettings()
    {
        check_ajax_referer('custom_admin_ajax_nonce', 'nonce');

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
        check_ajax_referer('custom_admin_ajax_nonce', 'nonce');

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

    public function backup_restore_page()
    {
        $logs = $this->get_dummy_logs();
        ?>
        <div class="wrap backup-restore-logs">
            <h2  style="padding: 1rem 0;margin-bottom:1rem;border-bottom:1px solid #ddd;">Backup & Restore</h2>
            <p class="description">
                <span class="dashicons dashicons-info-outline" style="margin-right:1rem;"></span>
                Manage and monitor your Backup & Restore changes 

            </p>
            <div class="action-buttons" style="display:grid;grid-template-columns:40% 60%;font-size:13px;width:30%;row-gap:8px;margin:1rem 0;align-items:center;">
                    <span style="width: 150px; text-align: left;">
                        <label for="autoBackupToggle" style="margin-right: 0.5rem;">Auto Backup</label>
                    </span>
                    <span>:&nbsp;
                        <label class="switch" style="scale:0.8;">
                            <input type="checkbox" id="autoBackupToggle">
                            <span class="slider"></span>
                        </label>
                    </span>
                    <span style="width: 150px; text-align: left;">
                        <label for="backupFrequency" style="margin-right: 0.5rem;">Frequency</label>
                    </span>
                    <span style="display:flex;align-items:center">: 
                        <select id="backupFrequency" style="padding: 3px 8px;min-width:12rem;margin-left:10px;" disabled>
                            <option value="" disabled selected>Choose Frequency</option>
                            <option value="daily">Daily</option>
                            <option value="weekly">Weekly</option>
                        </select>
                        <button id="backupSaveButton" class="button button-primary" style="display:flex;align-items:center;gap:4px;padding:3px 1rem;margin-left:1rem;" disabled>
                            Save <span class="dashicons dashicons-yes"></span>
                        </button>
                    </span>
            </div>
            <table id="backupRestoreTable" class="wp-list-table widefat fixed striped backup-restore-logs-table">
                <thead>
                    <tr>


                        <th style="width:25%;text-align:center;">File Name</th>
                        <th style="width:20%;">Creation Date</th>
                        <th style="width:10%;">Size</th>
                        <th style="width:15%;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>
        <?php
    }

    public function backup($eventkey, $tables, $frequency)
    {
        global $wpdb;
        global $wp_filesystem;

        // Initialize WP_Filesystem
        if (empty($wp_filesystem)) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            \WP_Filesystem();
        }
        $filename = 'Backup_' . $eventkey . '.sql';
        $upload = wp_upload_dir();
        $upload_dir = $upload['basedir'] . '/eism/rollback_files/';

        $filepath = $upload_dir . $filename;
        //if (is_user_logged_in() && current_user_can('administrator')) {
        if (!is_dir($upload_dir)) {
            wp_mkdir_p($upload_dir);
            $wp_filesystem->chmod($upload_dir, 0755);
        }
        ////}
        $backtabs = implode(' ', $tables);
        $sql_dump = "-- WooCommerce Backup: " . gmdate('Y-m-d H:i:s') . "\n\n";

        $prefix = $wpdb->prefix; // Get WordPress table prefix
        // Fetch only published WooCommerce products
         /* phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared */

        $posts = $wpdb->get_results("
			SELECT * FROM {$prefix}posts 
			WHERE post_type = 'product' AND post_status = 'publish'
		", ARRAY_A);

        if ($posts) {
            foreach ($posts as $post) {
                $values = array_map(function ($value) {
                    return "'" . esc_sql($value) . "'";
                }, array_values($post));
                $sql_dump .= "INSERT INTO `{$prefix}posts` VALUES (" . implode(", ", $values) . ");\n";

                // Fetch postmeta data for this product
                 /* phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared */

                $postmeta = $wpdb->get_results("
					SELECT * FROM {$prefix}postmeta 
					WHERE post_id = {$post['ID']}
				", ARRAY_A);

                if ($postmeta) {
                    foreach ($postmeta as $meta) {
                        $meta_values = array_map(function ($value) {
                            return "'" . esc_sql($value) . "'";
                        }, array_values($meta));
                        $sql_dump .= "INSERT INTO `{$prefix}postmeta` VALUES (" . implode(", ", $meta_values) . ");\n";
                    }
                }
            }
        }
    // Write to SQL file
        file_put_contents($filepath, $sql_dump);

    // Log backup information to database
        $this->logBackupInfo($filename, $filepath);

    // Return success message
        return wp_send_json_success([
        'message' => 'Backup Completed',
        'filename' => $filename,
        'timestamp' => current_time('mysql')
        ]);
    }

    
    public function eism_backupList()
    {



        // Verify AJAX nonce for security
        check_ajax_referer('custom_admin_ajax_nonce', 'nonce');

        global $wpdb;
        //   check_ajax_referer('smack-ultimate-csv-importer', 'security');

        // Check user permissions
        if (!is_user_logged_in() || !current_user_can('administrator')) {
            wp_send_json_error(['message' => 'Unauthorized request']);
            wp_die();
        }

        // Define your table name
        $table_name = $wpdb->prefix . 'backup_logs'; // Change this to your actual table name

        // Fetch data from the table
         /* phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared */

        $results = $wpdb->get_results("SELECT timestamp, size, file_name FROM $table_name ORDER BY timestamp DESC", ARRAY_A);




        
        $backupSettings = get_option('eism_backupsettings');

        if (!empty($results) || !empty($backupSettings)) {
            wp_send_json_success([
                'data'   => $results,
                'backupInfo'   => $backupSettings
            ]);
        } else {
            wp_send_json_error(['message' => 'No backup logs found']);
        }

        wp_die();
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



function schedule_backups()
{
    $backupSettings = get_option('eism_backupsettings');

    if (!wp_next_scheduled('custom_backup_daily')) {
        wp_schedule_event(time(), $backupSettings['frequency'], 'Smackcoders\\EISM\\custom_backup_daily');
    }
}
add_action('init', 'Smackcoders\\EISM\\schedule_backups');


// Backup Task Trigger
add_action('custom_backup_daily', 'Smackcoders\\EISM\\perform_backup');
add_action('custom_backup_hourly', 'Smackcoders\\EISM\\perform_backup');
//perform_backup();
function perform_backup()
{
    global $wpdb;
    $log = new EISM_Log($wpdb);

    // Define the tables to backup
    $tables = [
    $wpdb->prefix . 'posts',
    $wpdb->prefix . 'postmeta'
    ];

    // Perform backup operation
    $eventkey = 'daily_backup_' . time(); // or any unique event key
    return $log->backup($eventkey, $tables, 'daily');
}

function unschedule_backups()
{
    wp_clear_scheduled_hook('Smackcoders\\EISM\\custom_backup_daily');
    wp_clear_scheduled_hook('Smackcoders\\EISM\\custom_backup_hourly');
}

register_deactivation_hook(__FILE__, 'Smackcoders\\EISM\\unschedule_backups');

?>