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

class OnPageUpload
{
    public function __construct()
    {
        add_filter("manage_edit-product_columns", [
            $this,
            "custom_product_columns",
        ]);
        add_filter("manage_edit-product_sortable_columns", [
            $this,
            "custom_product_filter_columns",
        ]);
        add_action("manage_product_posts_custom_column", [
            $this,
            "custom_product_filter_column_data",
        ]);
    }

    public function custom_product_columns($columns)
    {
        $columns["regular_price"] = "Regular Price";
        $columns["sale_price"] = "Sale Price";
        $columns["stock"] = "Stock Count";
        $columns["sold_individually"] = "Sold Individuality";
        $columns["low_stock_amount"] = "Low Stock Threshold";
        $columns["sold_individually"] = "Customer Returns";
        $columns["sold_individually"] = "Gross Profit";
        $columns["weight"] = "Weight";

        $columns["height"] = "Height";
        $columns["length"] = "Length";
        $columns["width"] = "Width";
        $columns["shipping_class"] = "Shipping Class";
        $columns["backorders"] = "Back Orders";
        ?>
      <style>
      table.fixed{
        table-layout: auto;
      }
      </style>
      <?php // Add more columns as needed

        return $columns;
    }

    public function custom_product_filter_columns($columns)
    {
        $columns["regular_price"] = "Regular Price";
        $columns["sale_price"] = "Sale Price";
        $columns["stock"] = "Stock Count";
        $columns["sold_individually"] = "Sold Individuality";
        $columns["low_stock_amount"] = "Low Stock Threshold";
        $columns["sold_individually"] = "Customer Returns";
        $columns["sold_individually"] = "Gross Profit";
        $columns["weight"] = "Weight";
        $columns["height"] = "Height";
        $columns["length"] = "Length";
        $columns["width"] = "Width";
        $columns["shipping_class"] = "Shipping Class";
        $columns["backorders"] = "Back Orders";

        // Add more columns as needed

        return $columns;
    }

    function custom_product_filter_column_data($column)
    {
        global $post;

        switch ($column) {
            case "regular_price":
                // Retrieve and display SKU
                $sku = get_post_meta($post->ID, "_regular_price", true);
                echo esc_html($sku);
                break;

            case "sale_price":
                // Retrieve and display sales price
                $salesPrice = get_post_meta($post->ID, "_sale_price", true);
                echo floatval($salesPrice);
                break;

            case "stock":
                // Retrieve and display sales price
                $stock = get_post_meta($post->ID, "_stock", true);
                echo intval($stock);
                break;

            case "sold_individually":
                // Retrieve and display sales price
                $soldIndividually = get_post_meta(
                    $post->ID,
                    "_sold_individually",
                    true
                );
                echo esc_html($soldIndividually);
                break;

            case "low_stock_amount":
                // Retrieve and display sales price
                $lowStockAmount = get_post_meta(
                    $post->ID,
                    "_low_stock_amount",
                    true
                );
                echo intval($lowStockAmount);
                break;
            case "weight":
                // Retrieve and display sales price
                $weight = get_post_meta($post->ID, "_weight", true);
                echo intval($weight);
                break;
            case "height":
                // Retrieve and display sales price
                $height = get_post_meta($post->ID, "_height", true);
                echo intval($height);
                break;
            case "length":
                // Retrieve and display sales price
                $length = get_post_meta($post->ID, "_length", true);
                echo intval($length);
                break;
            case "width":
                // Retrieve and display sales price
                $sales_price = get_post_meta($post->ID, "_width", true);
                echo intval($sales_price);
                break;
            case "shipping_class":
                // Retrieve and display sales price
                $shippingClass = get_post_meta(
                    $post->ID,
                    "_shipping_class",
                    true
                );
                echo esc_html($shippingClass);
                break;

            case "backorders":
                // Retrieve and display sales price
                $backOrders = get_post_meta($post->ID, "_backorders", true);
                echo intval($backOrders);
                break;

            // Add more cases for additional columns

            default:
                break;
        }
    }
}
