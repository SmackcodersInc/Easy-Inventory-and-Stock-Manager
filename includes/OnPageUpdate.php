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

class EISM_OnPageUpload
{
    public function __construct()
    {

        if (!function_exists('is_plugin_active')) {
			include_once ABSPATH . 'wp-admin/includes/plugin.php';
			include_once( ABSPATH . 'wp-includes/pluggable.php' );
		}
        
        if (!is_plugin_active('easy-inventory-and-stock-manager/easy-inventory-and-stock-manager.php')) {
        add_filter('manage_edit-product_columns', [
            $this,
            'eism_custom_product_columns',
        ]);
        add_filter('manage_edit-product_sortable_columns', [
            $this,
            'eism_custom_product_filter_columns',
        ]);
        add_action('manage_product_posts_custom_column', [
            $this,
            'eism_custom_product_filter_column_data'], 10, 2);
        }
    }
    function myFilterScreenOption($keep, $option, $value)
    {
        if ($option === 'myitem_per_page') {
            if ($value < 0) {
                $value = 0;
            } elseif ($value > 100) {
                $value = 100;
            }
        }
        return $value;
    }

    public function eism_custom_product_columns($columns)
    {
     //   $columns['regular_price'] = 'Regular Price';
     //   $columns['sale_price'] = 'Sale Price';
        $columns['stock'] = 'Stock Count';
        $columns['sold_individually'] = 'Sold Individuality';
        $columns['low_stock_amount'] = 'Low Stock Threshold';
        $columns['weight'] = 'Weight';

        $columns['height'] = 'Height';
        $columns['length'] = 'Length';
        $columns['width'] = 'Width';

        ?>
        <?php
        // Add more columns as needed

        return $columns;
    }

    public function eism_custom_product_filter_columns($columns)
    {
  //      $columns['regular_price'] = 'Regular Price';
   //     $columns['sale_price'] = 'Sale Price';
        $columns['stock'] = 'Stock Count';
        $columns['sold_individually'] = 'Sold Individuality';
        $columns['low_stock_amount'] = 'Low Stock Threshold';
        $columns['weight'] = 'Weight';
        $columns['height'] = 'Height';
        $columns['length'] = 'Length';
        $columns['width'] = 'Width';
        $columns['shipping_class'] = 'Shipping Class';
        $columns['backorders'] = 'Back Orders';

        // Add more columns as needed

        return $columns;
    }

    public function eism_custom_product_filter_column_data($column)
    {
        global $post;

        switch ($column) {
            case 'regular_price':
                // Retrieve and display SKU
                $sku = get_post_meta($post->ID, '_regular_price', true);
                
                echo floatval($sku);
                break;

            case 'sale_price':
                $salesPrice = get_post_meta($post->ID, '_sale_price', true);
                echo floatval($salesPrice);
                break;

            case 'stock':
                $stock = get_post_meta($post->ID, '_stock', true);
                echo intval($stock);
                break;

            case 'sold_individually':
                $soldIndividually = get_post_meta(
                    $post->ID,
                    '_sold_individually',
                    true
                );
                echo esc_html($soldIndividually);
                break;

            case 'low_stock_amount':
                $lowStockAmount = get_post_meta(
                    $post->ID,
                    '_low_stock_amount',
                    true
                );
                echo intval($lowStockAmount);
                break;
            case 'weight':
                $weight = get_post_meta($post->ID, '_weight', true);
                echo intval($weight);
                break;
            case 'height':
                $height = get_post_meta($post->ID, '_height', true);
                echo intval($height);
                break;
            case 'length':
                $length = get_post_meta($post->ID, '_length', true);
                echo intval($length);
                break;
            case 'width':
                $sales_price = get_post_meta($post->ID, '_width', true);
                echo intval($sales_price);
                break;
            case 'shipping_class':
                $shippingClass = get_post_meta(
                    $post->ID,
                    '_shipping_class',
                    true
                );
                echo esc_html($shippingClass);
                break;

            case 'backorders':
                $backOrders = get_post_meta($post->ID, '_backorders', true);
                echo intval($backOrders);
                break;

            // Add more cases for additional columns

            default:
                break;
        }
    }
}
?>