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

class VisualIndicator
{
    public function __construct()
    {
        do_action("display_stock_indicator", $product_id);
        add_action("admin_init", [$this, "display_stock_indicator"]);
    }

    public function get_product_stock_status($product_id)
    {
        $stock_status = wp_rand(0, 2);

        return $stock_status;
    }

    public function get_stock_class($status)
    {
        switch ($status) {
            case "in":
                return "in-stock";
            case "low":
                return "low-stock";
            case "out":
                return "out-of-stock";
            default:
                return "";
        }
    }

    // Function to get the stock status message based on the stock status
    public function get_stock_message($status)
    {
        switch ($status) {
            case "in":
                return "In Stock";
            case "low":
                return "Low Stock";
            case "out":
                return "Out of Stock";
            default:
                return "";
        }
    }

    public function display_stock_indicator()
    {
        global $post;
        $stockStatus = "low"; // Sample status, replace with your logic

        // Get the appropriate CSS class and stock message
        $stockClass = $this->get_stock_class($stockStatus);
        $stockMessage = $this->get_stock_message($stockStatus);

        // Display the stock indicator
        // echo '<div class="stock-indicator ' .
        //     esc_attr($stockClass) .
        //     '">' .
        //     esc_html($stockMessage) .
        //     "</div>";
    }
    // Hook to add visual indicators based on stock status
    public function display_stock_status_indicator($product_id)
    {
        $stock_status = $this->get_product_stock_status(135);

        switch ($stock_status) {
            case 0:
                // Out of Stock
                echo '<span class="out-of-stock">Out of Stock</span>';
                break;
            case 1:
                // Low Stock
                echo '<span class="low-stock">Low Stock</span>';
                break;
            case 2:
            default:
                // In Stock
                echo '<span class="in-stock">In Stock</span>';
                break;
        }
    }
}
