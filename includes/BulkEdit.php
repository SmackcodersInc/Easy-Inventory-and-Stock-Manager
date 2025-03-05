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

class EISM_BulkEdit
{
    public function __construct()
    {
        add_action('wp_ajax_updatepost', [
            $this,
            'eism_oneClickEdit',
        ]);

        add_action('wp_ajax_rollback', [
            $this,
            'eism_rollBackMeta',
        ]);

        add_filter('manage_edit-product_columns', [
            $this,
            'add_edit_icon_to_columns',
        ]);

        /*add_action('manage_posts_extra_tablenav', [
            $this,
            'custom_product_list_title',
        ]);*/
    }





    public function add_edit_icon_to_columns($columns)
    {
        $columns['sku'] = 'SKU';
        $columns['price'] = 'Price';
        $columns['sale_price'] = 'Sale Price';
        $columns['regular_price'] = 'Regular Price';
        $columns['stock'] = 'Stock Count';
        $columns['weight'] = 'Weight';
        $columns['height'] = 'Height';
        $columns['width'] = 'Width';
        $columns['length'] = 'Length';
        $columns['low_stock_amount'] = 'Low Stock Threshold';
        return $columns;
    }

    public function eism_rollBackMeta()
    {
        //  error_reporting(E_ALL); ini_set('display_errors', 1);


        check_ajax_referer('smackcoders_eism_admin_ajax_nonce', 'nonce');
        global $wpdb;
        // Check if nonce is valid
       

        if (isset($_POST['data'])) {
            // Step 1: Unslash raw input data
            $json_data = wp_unslash( sanitize_text_field( wp_unslash( $_POST['data'] ) ) );
        
            // Step 2: Decode JSON into an associative array
            $data = json_decode($json_data, true);
        
            // Step 3: Validate JSON structure and sanitize input
            if (!is_array($data) || !isset($data['productId']) || !isset($data['colClass'])) {
                wp_send_json_error(['message' => 'Invalid data format'], 400);
                return;
            }
        
            // Step 4: Sanitize extracted values
            $product_id = isset($data['productId']) ? intval($data['productId']) : 0;
            $meta_key = isset($data['colClass']) ? sanitize_text_field($data['colClass']) : '';
        
            // Now you can safely use $product_id and $meta_key
        }



        // Verify that the product exists
        if (get_post_type($product_id) !== 'product') {
            wp_send_json_error(['message' => 'Invalid product ID'], 404);
            return;
        }
        $table_name = $wpdb->prefix . "product_meta_rollback";
        /* phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared */
        $row = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT prev_meta FROM $table_name WHERE product_id = %d AND meta_key = %s ORDER BY updated_at DESC LIMIT 1",
                $product_id,
                $meta_key
            ),
            ARRAY_A
        );
/* phpcs:enable */
        //  return $row ? maybe_unserialize($row['prev_meta']) : null;

        //$updated = update_post_meta($product_id, $meta_key, $meta_value);
        $meta_value = $row['prev_meta'];
        //  if ($updated) {
        $response = [
            'successed' => true,
            'primaryValue' => $meta_value,
            'colClass' => $meta_key
        ];

        wp_send_json_success($response);
        // } else {
        //  wp_send_json_error(['message' => 'Failed to update post meta'], 500);
        // }
    }

    public function eism_oneClickEdit()
    {

        check_ajax_referer('smackcoders_eism_admin_ajax_nonce', 'nonce');
        global $wpdb;
        // Check if nonce is valid
       

        // Parse the incoming data
        if (isset($_POST['data'])) {
        $json_data = wp_unslash( sanitize_text_field( wp_unslash( $_POST['data'] ) ) );

        // Step 2: Decode JSON into an associative array
        $data = json_decode($json_data, true);

        if (!$data || !isset($data['productId']) || !isset($data['colClass']) || !isset($data['primaryValue'])) {
            wp_send_json_error(['message' => 'Invalid data format'], 400);
            return;
        }
    }

        $product_id = intval($data['productId']);
        $meta_key = sanitize_text_field($data['colClass']);
        $meta_value = sanitize_text_field($data['primaryValue']);
        $from_value = sanitize_text_field($data['secondaryFromValue']);
        $to_value   = sanitize_text_field($data['secondaryToValue']);


        $prev_meta = get_post_meta($product_id, '_' . $meta_key, true);
        if (!empty($from_value) &&  !empty($from_value)) {
            $from_value = \DateTime::createFromFormat('Y-m-d', $from_value)->getTimestamp();
            $to_value   = \DateTime::createFromFormat('Y-m-d', $to_value)->getTimestamp();
        }

        $prev_from = get_post_meta($product_id, '_sale_price_dates_from', true);
        $prev_to   = get_post_meta($product_id, '_sale_price_dates_to', true);


        if (
            (!empty($prev_meta) && $prev_meta !== $meta_value) ||
            (!empty($prev_from) && $prev_from !== $from_value) ||
            (!empty($prev_to) && $prev_to !== $to_value)
        ) {
            // Save previous value in rollback table
            $wpdb->insert(
                $wpdb->prefix . "product_meta_rollback",
                [
                    'product_id'  => $product_id,
                    'meta_key'    => $meta_key,
                    'prev_meta'   => $prev_meta,
                    'prev_from'   => $prev_from,
                    'prev_to'     => $prev_to,
                ],
                ['%d', '%s', '%s', '%s', '%s']
            );
        }
        // Verify that the product exists
        if (get_post_type($product_id) !== 'product') {
            wp_send_json_error(['message' => 'Invalid product ID'], 404);
            return;
        }

     

        $updated = update_post_meta($product_id, '_' . $meta_key, $meta_value);
        if ($meta_key === 'sale_price') {
            update_post_meta($product_id, '_price', $meta_value);
            update_post_meta($product_id, '_sale_price_dates_from', $from_value);
            update_post_meta($product_id, '_sale_price_dates_to', $to_value);
        }
        if ($updated) {
            $response = [
                'successed' => true,
                'primaryValue' => $meta_value,
                'secondaryFromValue' => $from_value,
                'secondaryToValue' => $to_value
            ];

            wp_send_json_success($response);
        } else {
            wp_send_json_error(['message' => 'Failed to update post meta'], 500);
        }
    }


}
?>
