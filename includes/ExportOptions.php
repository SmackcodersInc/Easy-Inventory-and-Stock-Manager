<?php

/**
 * Easy Inventory And Stock Manager plugin file.
 *
 * Copyright (C) 2010-2020, Smackcoders Inc - info@smackcoders.com
 */

namespace Smackcoders\EISMPRO;

if (!defined('ABSPATH')) {
    exit();
} // Exit if accessed directly


class EISM_ExportOptions
{
    public function __construct()
    {
        if (!function_exists('is_plugin_active')) {
            include_once ABSPATH . 'wp-admin/includes/plugin.php';
            include_once( ABSPATH . 'wp-includes/pluggable.php' );
        }
        if (!is_plugin_active('easy-inventory-and-stock-manager/easy-inventory-and-stock-manager.php')) {
  
            add_action('admin_head', [$this, 'add_export_options']);
            add_action('wp_ajax_get_export_data', [
                $this,
                'eism_exportOptions',
            ]);
            add_action('wp_ajax_saveexport', [
                $this,
                'eism_exportProcess',
            ]);
            add_action('wp_ajax_import', [
                $this,
                'eism_importProcess',
            ]);
        }
    }
    
    public function eism_exportOptions()
    {
        check_ajax_referer('smackcoders_eism_admin_ajax_nonce', 'nonce');

        $columns = [
            'sku' => 'SKU',
            'price' => 'Price',
            'sale_price' => 'Sale Price',
            'regular_price' => 'Regular Price',
            'stock' => 'Stock Count',
            'weight' => 'Weight',
            'height' => 'Height',
            'width' => 'Width',
            'length' => 'Length',
            'low_stock_amount' => 'Low Stock Threshold',
        ];

        $response = array_map(function ($label, $name) {
            return [
                'label' => $label,
                'name' => $name,
                'state' => true, // Set 'state' dynamically, defaulting to true
            ];
        }, $columns, array_keys($columns));


        $result['productTypeOptions'] =  [
            'all' => 'All',
            'simple' => 'Simple',
            'variable' => 'Variable',
            'external' => 'External'
            
        ];
        $categories = get_terms([
            'taxonomy'   => 'product_cat',
            'hide_empty' => false, // Set to true to hide empty categories
        ]);
        $all_category = (object) [
            'term_id' => 0,
            'name'    => 'All Categories',
            'slug'    => 'all-categories',
        ];
        
        array_unshift($categories, $all_category);

        $result['productCatOptions'] = [];

        if (!empty($categories) && !is_wp_error($categories)) {
            foreach ($categories as $category) {
                $result['productCatOptions'][$category->slug] = $category->name;
            }
        }

        // Output the result
        $result['columns'] = array_values($response);
        $result['success'] = true;
        wp_send_json_success($result);
    }

    public function eism_importProcess()
    {
        check_ajax_referer('smackcoders_eism_admin_ajax_nonce', 'nonce');

        // check_ajax_referer('smack-ultimate-csv-importer', 'securekey');
        global $wpdb;
        global $wp_filesystem;

        // Initialize WP_Filesystem
        if (empty($wp_filesystem)) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            \WP_Filesystem();
        }

        // File handling
        if (isset($_FILES['file']) && isset($_FILES['file']['name']) && !empty($_FILES['file']['name'])) {
             $file_name = sanitize_file_name($_FILES['file']['name']);
        }
        $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
        $upload = wp_upload_dir();
        $upload_dir = $upload['basedir'] . '/eism/imports/';

        // Ensure directory exists
        if (is_user_logged_in() && current_user_can('administrator')) {
           

            $permissions = 0755;  // Example permissions
            $wp_filesystem->chmod($upload_dir, $permissions);
        }

        // Move file to upload directory
        $csv_file = $upload_dir . '/' . $file_name;
       

        if (isset($_FILES['file']) && isset($_FILES['file']['name']) && !empty($_FILES['file']['name'])) {
            $destination_path = $upload_dir; // User-defined destination
 // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
            if ( isset( $_FILES['file'] ) && $_FILES['file']['error'] === UPLOAD_ERR_OK ) {
                // Sanitize and validate before passing it further
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
                $file = $_FILES['file'];
                $csv_file = $this->handle_custom_file_upload($file, $destination_path);
            }
            // if (is_wp_error($result)) {
            //     return $result->get_error_message();
            // } 
        }

        global $wp_filesystem;
        require_once ABSPATH . 'wp-admin/includes/file.php';
        
        if (!WP_Filesystem()) {
            return new \WP_Error('filesystem_error', 'WP Filesystem could not be initialized.');
        }
        
        $csv_file = $upload_dir . '/' . $file_name;
       
        
        // Read CSV file contents using WP_Filesystem
        $file_contents = $wp_filesystem->get_contents($csv_file);
        
        if ($file_contents === false) {
            wp_send_json_error(['message' => 'Failed to read CSV file.']);
            wp_die();
        }
        
        // Convert CSV string into an array
        $lines = explode("\n", trim($file_contents));
        $headers = str_getcsv(array_shift($lines)); // Extract headers
        
        // Import Settings
        $start_line = isset($_POST['next_start_line']) ? intval($_POST['next_start_line']) : 0;
        $limit = 5; // Process 5 rows per request
        $line_number = 0;
        $processed_count = 0;
        
        foreach ($lines as $line) {
            if (empty(trim($line))) continue; // Skip empty lines
            if ($line_number < $start_line) {
                $line_number++;
                continue;
            }
        
            $row = str_getcsv($line);
            $data = array_combine($headers, $row);
            $product_data = [];
            $meta_data = [];
            $taxonomy_data = [];
            $gallery_images = [];
        
            // Extract core product details
            foreach ($data as $key => $value) {
                if (strpos($key, 'ID') !== false) {
                    continue; // Skip ID column
                }
                if ($key === 'Product Gallery') {
                    $gallery_images = array_map('trim', explode(',', $value));
                } elseif ($key === 'Category' || $key === 'Tags' || $key === 'Product Type') {
                    $taxonomy_data[$key] = array_map('trim', explode(',', $value));
                } elseif (in_array($key, ['Name', 'SKU', 'Price', 'Stock Status', 'Stock Quantity'])) {
                    $product_data[$key] = sanitize_text_field($value);
                } else {
                    $meta_data[$key] = sanitize_text_field($value);
                }
            }
        
            // Check if product exists using SKU
            $existing_product_id = wc_get_product_id_by_sku($product_data['SKU']);
            $product = $existing_product_id ? wc_get_product($existing_product_id) : new \WC_Product_Simple();
 
            if(empty($existing_product_id)){
                if (!empty($product_data['SKU'])) {
                    $product->set_sku($product_data['SKU']);
                }
            }

            // Set core product data
            if (!empty($product_data['Name'])) {
                $product->set_name($product_data['Name']);
            }
           
            if (!empty($product_data['Price'])) {
                $product->set_price((float)$product_data['Price']);
            }
            if (!empty($product_data['stock_status'])) {
                $product->set_stock_status($product_data['stock_status']);
            }
            if (!empty($product_data['stock'])) {
                $product->set_stock_quantity((int)$product_data['stock']);
            }
        
            // Save product
            $post_id = $product->save();
            if (!is_wp_error($post_id)) {
                // Insert/update meta data

            
                foreach ($meta_data as $meta_key => $meta_value) {
                    update_post_meta($post_id, '_' . $meta_key, $meta_value);
                }
        
                // Assign categories and tags
                if (!empty($taxonomy_data['Category'])) {
                    wp_set_object_terms($post_id, $taxonomy_data['Category'], 'product_cat');
                }
                if (!empty($taxonomy_data['Tags'])) {
                    wp_set_object_terms($post_id, $taxonomy_data['Tags'], 'product_tag');
                }
        
                // Assign product type
                if (!empty($taxonomy_data['Product Type'])) {
                    wp_set_object_terms($post_id, $taxonomy_data['Product Type'], 'product_type');
                }
        
                // Set product gallery images
                if (!empty($gallery_images)) {
                    $gallery_ids = [];
                    foreach ($gallery_images as $image_url) {
                        $attachment_id = attachment_url_to_postid($image_url);
                        if ($attachment_id) {
                            $gallery_ids[] = $attachment_id;
                        }
                    }
                    update_post_meta($post_id, '_product_image_gallery', implode(',', $gallery_ids));
                }
        
                // Set featured image
                if (!empty($data['Featured Image'])) {
                    $attachment_id = attachment_url_to_postid($data['Featured Image']);
                    if ($attachment_id) {
                        set_post_thumbnail($post_id, $attachment_id);
                    }
                }
            }
        
            $processed_count++;
            $line_number++;
        
            // Stop iteration after processing limit
            if ($processed_count >= $limit) {
                break;
            }
        }
        
        // Check if there are more records to process
        $more_records = ($line_number < $start_line + $limit) ? false : true;
        
        $response = [
            'success' => true,
            'message' => "Inserted/Updated $processed_count products.",
            'next_start_line' => $line_number,
            'more_records' => $more_records
        ];
        
        wp_send_json_success($response);
        wp_die();
  
    }


    public function handle_custom_file_upload($file, $destination_path) {
        require_once(ABSPATH . 'wp-admin/includes/file.php'); // Include WP_Filesystem functions

global $wp_filesystem;
if (empty($wp_filesystem)) {
    \WP_Filesystem(); // Initialize WP_Filesystem
}
        if (empty($file) || empty($destination_path)) {
            return new \WP_Error('missing_data', __('File or destination path is missing.','easy-inventory-and-stock-manager-pro'));
        }
    
        // Ensure the directory exists
        if (!file_exists($destination_path)) {
            wp_mkdir_p($destination_path); // Create directory if it doesn’t exist
        }
    
        // Set upload overrides to disable form validation
        $upload_overrides = array('test_form' => false);
    
        // Process the upload
        $uploaded_file = wp_handle_upload($file, $upload_overrides);
    
        if (isset($uploaded_file['error'])) {
            return new \WP_Error('upload_error', $uploaded_file['error']);
        }
    
        // Get filename from uploaded path
        $filename = basename($uploaded_file['file']);
    
        // Move file to user-specified destination
        $new_file_path = trailingslashit($destination_path) . $filename;
        if (!$wp_filesystem->move($uploaded_file['file'], $new_file_path)) {
            return new \WP_Error('move_error', __('Failed to move uploaded file.','easy-inventory-and-stock-manager-pro'));
        }
    
        return $new_file_path; // Return final file path
    }



    public function eism_exportProcess()
    {
        require_once(ABSPATH . 'wp-admin/includes/file.php'); // Include WP_Filesystem functions

global $wp_filesystem;
if (empty($wp_filesystem)) {
    \WP_Filesystem(); // Initialize WP_Filesystem
}
        check_ajax_referer('smackcoders_eism_admin_ajax_nonce', 'nonce');

        global $wpdb;

        // Verify user permissions
        if (!is_user_logged_in() || !current_user_can('administrator')) {
            wp_send_json_error(['message' => 'Unauthorized access']);
        }

        if (isset($_POST['data'])) {
            // Step 1: Remove slashes
            $json_data = wp_unslash( sanitize_text_field( wp_unslash( $_POST['data'] ) ) );
        
            // Step 2: Decode JSON into an associative array
            $dataArray = json_decode($json_data, true);
             // Step 3: Validate and sanitize if decoding was successful
            if (is_array($dataArray)) {
                // Sanitize array-based data
                $columns = $dataArray['checkbox'];

        
                // Sanitize integer values
                $limit = isset($dataArray['limit']) ? intval($dataArray['limit']) : 1;
                $offset = isset($dataArray['next_offset']) ? intval($dataArray['next_offset']) : 0;
        
                // Sanitize text values
                $selected_category = isset($dataArray['select-box-2']['value']) ? sanitize_text_field($dataArray['select-box-2']['value']) : '';
                $selected_type = isset($dataArray['select-box-1']['value']) ? sanitize_text_field($dataArray['select-box-1']['value']) : '';
            } 
        }
        // Prepare Upload Directory
        $upload = wp_upload_dir();
        $upload_dir = $upload['basedir'] . '/eism/exports/';
        global $wp_filesystem;

            // Initialize WP_Filesystem
            if (empty($wp_filesystem)) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
                \WP_Filesystem();
            }

            $permissions = 0755;  // Example permissions
            $wp_filesystem->chmod($upload_dir, $permissions);

        // Generate a random file name for the CSV export (this ensures a unique file for the export session)
        if (empty($offset)) {
            $file_path = $upload_dir . 'Stock.csv';
            wp_delete_file($file_path);
        }
        $file_path = $upload_dir . 'Stock.csv';
        // Open the file in write mode (creates the file if it doesn't exist)
        global $wp_filesystem;
        require_once ABSPATH . 'wp-admin/includes/file.php';
        
        if (!WP_Filesystem()) {
            return new WP_Error('filesystem_error', 'WP Filesystem could not be initialized.');
        }
        
        $upload_dir = wp_upload_dir();
        $file_path = $upload_dir['basedir'] . '/eism/exports/Stock.csv';
        
        // Ensure the directory exists
        $wp_filesystem->mkdir(dirname($file_path));
        
        // Check if file exists
        $file_exists = $wp_filesystem->exists($file_path);

        
        
        // Fetch all meta keys across all products for headers
        $all_meta_keys = [];
        $all_taxonomies = ['product_cat', 'product_tag']; // Add more if needed
        $all_products = get_posts(['post_type' => 'product', 'numberposts' => -1]);
        
        foreach ($all_products as $product) {
            $meta_data = get_post_meta($product->ID);
            foreach ($meta_data as $meta_key => $meta_values) {
                $all_meta_keys[$meta_key] = $meta_key;
            }
        }
        
        // Define core headers
        $core_headers = [ 'ID', 'Name', 'SKU', 'Price', 'Stock'];
        
        // Filter columns based on state == 1
        $filtered_columns = array_filter($columns, function ($column) {
            return isset($column['state']) && $column['state'] == 1;
        });
        
        // Extract column names
        $filtered_headers = array_map(function ($column) {
            return $column['name'];
        }, $filtered_columns);
        
        // Merge headers (only if state == 1)
        $headers = array_merge($core_headers, $filtered_headers);
   
        // Prepare CSV content
        $csv_content = '';
        if (!$file_exists) {
            $csv_content .= implode(',', $headers) . "\n";
        }
        
    //     // Query WooCommerce products with filters
    //     $args = [
    //         'post_type'      => 'product',
    //         'post_status'    => 'publish',
    //         'posts_per_page' => $limit,
    //         'offset'         => $offset,
    //         'tax_query'      => [],
    //     ];
        
    //     if (!empty($selected_category)) {
    //         $args['tax_query'][] = [
    //             'taxonomy' => 'product_cat',
    //             'field'    => 'slug',
    //             'terms'    => $selected_category,
    //             'operator' => 'IN',
    //         ];
    //     }
        
    //     if (!empty($selected_type)) {
    //         $args['tax_query'][] = [
    //             'taxonomy' => 'product_type',
    //             'field'    => 'slug',
    //             'terms'    => $selected_type,
    //             'operator' => 'IN',
    //         ];
    //     }
    //     if (!empty($args['tax_query'])) {
    //         $args['tax_query']['relation'] = 'AND';
    //     }
        
    //     $query = new \WP_Query($args);
 
    //     $products = $query->posts;

    // Query WooCommerce products with filters
$args = [
    'limit'  => $limit,
    'offset' => $offset,
    'status' => 'publish',
];

// Filter by category
if (!empty($selected_category) && $selected_category != 'all-categories' ) {
    $args['category'] = (array) $selected_category; // Ensure it's an array
}

//Filter by product type
if (!empty($selected_type) && $selected_type != 'all') {
    $args['type'] = (array) $selected_type; // Supports multiple product types
}

// Fetch products

$products = wc_get_products($args);

// Log query results for debugging

        $args = [
            'limit'  => -1, // Get all products
            'status' => 'publish',
            'return' => 'ids', // Only return product IDs for better performance
        ];
        
        if (!empty($selected_category) && $selected_category != 'all-categories' ) {
            $args['category'] = (array) $selected_category; // Ensure it's an array
        }

        //Filter by product type
        if (!empty($selected_type) && $selected_type != 'all') {
            $args['type'] = (array) $selected_type; // Supports multiple product types
        }
        $total_products = count(wc_get_products($args));
     
        // Write product data
       
foreach ($products as $product_obj) { 
    $product_id = $product_obj->get_id(); // Ensure we're getting the product ID
    $stock = $product_obj->get_stock_quantity();

    // Basic product details
    $csv_row = [
        $product_id,
        $product_obj->get_name(),
        $product_obj->get_sku(),
        $product_obj->get_price(),
        $stock,
    ];

    // Add meta values dynamically
    foreach ($filtered_headers as $meta_key) {
        $meta_value = get_post_meta($product_id, '_' . $meta_key, true);
        $csv_row[] = is_array($meta_value) ? implode(', ', $meta_value) : $meta_value;
    }

    // Append row to CSV content
    $csv_content .= implode(',', $csv_row) . "\n";
}

        
        // Write content to file using WP_Filesystem
       
  

        $existing_content = $wp_filesystem->exists($file_path) ? $wp_filesystem->get_contents($file_path) : '';

        // Append new data
        $csv_content = $existing_content . $csv_content;
        
        // Write back the full content
    //    $wp_filesystem->put_contents($file_path, $csv_content, FS_CHMOD_FILE);
        $wp_filesystem->put_contents($file_path, $csv_content, FS_CHMOD_FILE);
        
        $file_url = $upload_dir['baseurl'] . '/eism/exports/Stock.csv';
        
        if (empty($total_products)){
          
            wp_send_json_error(['message' => 'No records found']);
            
        //    wp_send_json_success($response);
        }
        $response = [
            'success'     => true,
            'file_path'   => $file_url,
            'total_count' => $total_products,
            'next_offset' => $offset + $limit,
        ];
        
        wp_send_json_success($response);
        
    }


    public function add_export_options()
    {
        $screen = get_current_screen();
		if (isset($screen->id)) {
			// Sanitize the screen ID
		$screen_id = sanitize_text_field($screen->id);
		if ($screen_id === 'edit-product') {

        ?>
    <div id="export-options-wrap" class="hide-if-no-js hidden">
        <div id="smack-easyinv-tabs-wrap">
        <ul class="tabs">
            <li class="tab active" id="import-tab">Import</li>
            <li class="tab" id="export-tab">Export</li>
            <div style="position: absolute;display: flex;flex-direction: column;text-align: right;font-size: 10px;right: 0;line-height: 12px;">
            <legend style="font-size:11px;">Easy Inventory & Stock Manager</legend>
            <i style="font-size:8px;">Version 0.1</i>
            </div>
        </ul>
        <div class="">
        <div class="import-tab tab-content active">
            <div style="display:flex;flex-direction:column;margin-bottom:8px;width:30%;">
            <legend for="import-file">Import File</legend>
            <input type="file" id="import-file" class="import-file" accept=".csv" style="background-color:#f5f5f5;width:100%;border-radius:4px;padding:1rem;">
            <div id="progress-container" style="width: 100%; margin-top: 1rem;">
                <div id="progress-bar" style="background-color: #2271b1; height:3px; width: 0%; border-radius: 4px; transition: width 0.1s;"></div>
            </div>
            <small id="message" style="color: #d9534f;"></small>
            </div>
            <button id="smack-easyinv-import-btn" class="button button-primary" style="width: fit-content;display: flex;align-items: center;gap: 1rem;">Import</button>
        </div>

            <div class="export-tab tab-content">
            <div style="display:flex;flex-direction:column;">
                <legend>Columns</legend>
                <fieldset id="smack-easyInv-colbox">
                <!-- <label><input type="checkbox" id="checkbox1"> Include Option 1</label>
                <label><input type="checkbox" id="checkbox2"> Include Option 2</label>
                <label><input type="checkbox" id="checkbox3"> Include Option 3</label>
                <label><input type="checkbox" id="checkbox4"> Include Option 4</label> -->
                </fieldset>
                <fieldset style="display:flex;gap:1rem;">
                <div>
                    <legend for="select-box-1">Product type</legend>
                    <select id="select-box-1" class="export-select" style="margin-bottom:6px;width:12.5rem;">
                    <!-- <option value="option1">Option 1</option>
                    <option value="option2">Option 2</option>
                    <option value="option3">Option 3</option> -->
                    </select>
                </div>
                <div>
                    <legend for="select-box-2">Category</legend>
                    <select id="select-box-2" class="export-select" style="margin-bottom:6px;width:12.5rem;">
                    <!-- <option value="optionA">Option A</option>
                    <option value="optionB">Option B</option>
                    <option value="optionC">Option C</option> -->
                    </select>
                </div>
                </fieldset>
                <div class="action-buttons" style="margin-top:1rem;">
                <button id="smack-easyinv-exportall-btn" class="button button-primary" style="width:fit-content;">Export All</button>
                </div>
            </div>    
            </div>
        </div>
        </div>
    </div>
    <button id="export-options-button" class="button show-settings" type="button">EISM Import | Export</button>
        <?php
    }
}
    }



 
}
?>
