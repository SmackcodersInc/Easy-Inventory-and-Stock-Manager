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

class BulkEdit
{
    public function __construct()
    {
        add_action(
            "manage_product_posts_custom_column",
            [$this, "custom_product_list_sale_price_row"],
            10,
            2
        );

        add_action("wp_ajax_save_sale_price_changes", [
            $this,
            "save_sale_price_changes_ajax",
        ]);

        add_filter("manage_edit-product_columns", [
            $this,
            "add_edit_icon_to_columns",
        ]);

        add_action("manage_posts_extra_tablenav", [
            $this,
            "custom_product_list_title",
        ]);
    }

    public function custom_product_list_title()
    {
        $screen = get_current_screen();

        // Check if the current screen is the product list screen
        if (is_admin() && $screen->id === "edit-product") { ?>
            <div class="custom-product-list-title">
                <br></br>
                <h2>Easy Inventory and Stock Manager</h2>
            </div>
            <?php }
    }

    public function add_edit_icon_to_columns($columns)
    {
        $columns["sku"] = 'SKU  <span class="dashicons dashicons-edit"></span>';
        $columns["price"] =
            'Price  <span class="dashicons dashicons-edit"></span>';
        $columns["sale_price"] =
            'Sale Price  <span class="dashicons dashicons-edit"></span>';
        $columns["regular_price"] =
            'Regular Price <span class="dashicons dashicons-edit"></span>';
        $columns["stock"] =
            'Stock Count   <span class="dashicons dashicons-edit"></span>';
        $columns["weight"] =
            'Weight  <span class="dashicons dashicons-edit"></span>';
        $columns["height"] =
            'Height  <span class="dashicons dashicons-edit"></span>';
        $columns["width"] =
            'Width  <span class="dashicons dashicons-edit"></span>';
        $columns["length"] =
            'Length  <span class="dashicons dashicons-edit"></span>';
        $columns["low_stock_amount"] =
            'Low Stock Threshold <span class="dashicons dashicons-edit"></span>';

        return $columns;
    }

    public function custom_product_list_sale_price_row($column, $post_id)
    {
        error_reporting(0);
        global $pagenow;
        if (
            $pagenow == "edit.php" &&
            isset($_GET["post_type"]) &&
            $_GET["post_type"] == "product" &&
            $column == "sku" && (isset($_GET["orderby"]) &&
            $_GET["orderby"] == "sku")
        ) {
            $sale_price = get_post_meta($post_id, "_sku", true);
            echo '<div class="sku-edit-container">
                    <input type="text" class="sku-edit" data-post-id="' .
                $post_id .
                '" value="' .
                $sale_price .
                '" />
                  </div>';
        } elseif (
            $pagenow == "edit.php" &&
            isset($_GET["post_type"]) &&
            $_GET["post_type"] == "product" &&
            $column == "price" && (isset($_GET["orderby"]) &&
            $_GET["orderby"] == "price")
        ) {
            $sale_price = get_post_meta($post_id, "_price", true);
            echo '<div class="price-edit-container">
                    <input type="number" class="price-edit" data-post-id="' .
                $post_id .
                '" value="' .
                $sale_price .
                '" />
                  </div>';
        } elseif (
            $pagenow == "edit.php" &&
            isset($_GET["post_type"]) &&
            $_GET["post_type"] == "product" &&
            $column == "regular_price" && (isset($_GET["orderby"]) &&
            $_GET["orderby"] == "Regular Price")
        ) {
            $sale_price = get_post_meta($post_id, "_regular_price", true);
            echo '<div class="regular-price-edit-container">
                    <input type="number" class="regular-price-edit" data-post-id="' .
                $post_id .
                '" value="' .
                $sale_price .
                '" />
                  </div>';
        } elseif (
            $pagenow == "edit.php" &&
            isset($_GET["post_type"]) &&
            $_GET["post_type"] == "product" &&
            $column == "sale_price" && (isset($_GET["orderby"]) &&
            $_GET["orderby"] == "Sale Price")
        ) {
            $sale_price = get_post_meta($post_id, "_sale_price", true);
            echo '<div class="sale-price-edit-container">
                    <input type="number" class="sale-price-edit" data-post-id="' .
                $post_id .
                '" value="' .
                $sale_price .
                '" />
                  </div>';
        } elseif (
            $pagenow == "edit.php" &&
            isset($_GET["post_type"]) &&
            $_GET["post_type"] == "product" &&
            $column == "stock" && (isset($_GET["orderby"]) &&
            $_GET["orderby"] == "Stock Count" )
        ) {
            $sale_price = get_post_meta($post_id, "_stock", true);
            echo '<div class="stock-edit-container">
                    <input type="number" class="stock-edit" data-post-id="' .
                $post_id .
                '" value="' .
                $sale_price .
                '" />
                  </div>';
        } elseif (
            $pagenow == "edit.php" &&
            isset($_GET["post_type"]) &&
            $_GET["post_type"] == "product" &&
            $column == "weight" && (isset($_GET["orderby"]) &&
            $_GET["orderby"] == "Weight")
        ) {
            $sale_price = get_post_meta($post_id, "_weight", true);
            echo '<div class="weight-edit-container">
                    <input type="text" class="weight-edit" data-post-id="' .
                $post_id .
                '" value="' .
                $sale_price .
                '" />
                  </div>';
        } elseif (
            $pagenow == "edit.php" &&
            isset($_GET["post_type"]) &&
            $_GET["post_type"] == "product" &&
            $column == "height" && (isset($_GET["orderby"]) &&
            $_GET["orderby"] == "Height")
        ) {
            $sale_price = get_post_meta($post_id, "_height", true);
            echo '<div class="height-edit-container">
                    <input type="text" class="height-edit" data-post-id="' .
                $post_id .
                '" value="' .
                $sale_price .
                '" />
                  </div>';
        } elseif (
            $pagenow == "edit.php" &&
            isset($_GET["post_type"]) &&
            $_GET["post_type"] == "product" &&
            $column == "width" && (isset($_GET["orderby"]) &&
            $_GET["orderby"] == "Width" )
        ) {
            $sale_price = get_post_meta($post_id, "_width", true);
            echo '<div class="width-edit-container">
                    <input type="number" class="width-edit" data-post-id="' .
                $post_id .
                '" value="' .
                $sale_price .
                '" />
                  </div>';
        } elseif (
            $pagenow == "edit.php" &&
            isset($_GET["post_type"]) &&
            $_GET["post_type"] == "product" &&
            $column == "length" && (isset($_GET["orderby"]) &&
            $_GET["orderby"] == "Length")
        ) {
            $sale_price = get_post_meta($post_id, "_length", true);
            echo '<div class="length-edit-container">
                    <input type="number" class="length-edit" data-post-id="' .
                $post_id .
                '" value="' .
                $sale_price .
                '" />
                  </div>';
        } elseif (
            $pagenow == "edit.php" &&
            isset($_GET["post_type"]) &&
            $_GET["post_type"] == "product" &&
            $column == "low_stock_amount" && (isset($_GET["orderby"]) &&
            $_GET["orderby"] == "Low Stock Threshold")
        ) {
            $sale_price = get_post_meta($post_id, "_low_stock_amount", true);
            echo '<div class="threshold-edit-container">
                    <input type="number" class="threshold-edit" data-post-id="' .
                $post_id .
                '" value="' .
                $sale_price .
                '" />
                  </div>';
        }
    }

    // Handle AJAX request to save Sale Price changes
    public function save_sale_price_changes_ajax()
    {
        check_ajax_referer('custom_admin_ajax', 'nonce');

        if (isset($_POST["post_id"]) && isset($_POST["sku"])) {
            $post_id = intval($_POST["post_id"]);
            $sale_price = sanitize_text_field($_POST["sku"]);
            update_post_meta($post_id, "_sku", $sale_price);
        } elseif (isset($_POST["post_id"]) && isset($_POST["price"])) {
            $post_id = intval($_POST["post_id"]);
            $sale_price = floatval($_POST["price"]);
            update_post_meta($post_id, "_price", $sale_price);
        } elseif (isset($_POST["post_id"]) && isset($_POST["regular_price"])) {
            $post_id = intval($_POST["post_id"]);
            $sale_price = floatval($_POST["regular_price"]);
            update_post_meta($post_id, "_regular_price", $sale_price);
        } elseif (isset($_POST["post_id"]) && isset($_POST["sale_price"])) {
            $post_id = intval($_POST["post_id"]);
            $sale_price = floatval($_POST["sale_price"]);
            update_post_meta($post_id, "_sale_price", $sale_price);
        } elseif (isset($_POST["post_id"]) && isset($_POST["stock"])) {
            $post_id = intval($_POST["post_id"]);
            $sale_price = intval($_POST["stock"]);
            update_post_meta($post_id, "_stock", $sale_price);
        } elseif (isset($_POST["post_id"]) && isset($_POST["weight"])) {
            $post_id = intval($_POST["post_id"]);
            $sale_price = intval($_POST["weight"]);
            update_post_meta($post_id, "_weight", $sale_price);
        } elseif (isset($_POST["post_id"]) && isset($_POST["height"])) {
            $post_id = intval($_POST["post_id"]);
            $sale_price = intval($_POST["height"]);
            update_post_meta($post_id, "_height", $sale_price);
        } elseif (isset($_POST["post_id"]) && isset($_POST["length"])) {
            $post_id = intval($_POST["post_id"]);
            $sale_price = intval($_POST["length"]);
            update_post_meta($post_id, "_length", $sale_price);
        } elseif (isset($_POST["post_id"]) && isset($_POST["width"])) {
            $post_id = intval($_POST["post_id"]);
            $sale_price = intval($_POST["width"]);
            update_post_meta($post_id, "_width", $sale_price);
        } elseif (
            isset($_POST["post_id"]) &&
            isset($_POST["low_stock_amount"])
        ) {
            $post_id = intval($_POST["post_id"]);
            $sale_price = intval($_POST["low_stock_amount"]);
            update_post_meta($post_id, "_low_stock_amount", $sale_price);
        }

        wp_die();
    }
}
?>
