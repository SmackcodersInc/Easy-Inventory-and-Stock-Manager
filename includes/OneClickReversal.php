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

class OneClickReversal
{
    public function __construct()
    {
        add_action("wp_ajax_rollback_sale_prices", [
            $this,
            "rollbackSalePricesCallback",
        ]);
    }

    public function rollbackSalePricesCallback()
    {
        check_ajax_referer('custom_admin_ajax_nonce', 'nonce');

        $post_ids = isset($_POST["post_ids"])
            ? array_map("intval", $_POST["post_ids"])
            : [];

        if (!empty($post_ids)) {
            foreach ($post_ids as $post_id) {
                $this->rollbackSalePriceForProduct($post_id);
            }

            wp_send_json_success("Sale prices rolled back successfully.");
        } else {
            wp_send_json_error("No products selected.");
        }
    }

    public function rollbackSalePriceForProduct($product_id)
    {
        $previous_sale_price = get_post_meta(
            $product_id,
            "_previous_sale_price",
            true
        );

        if ($previous_sale_price !== "") {
            // Update product sale price
            update_post_meta($product_id, "_price", $previous_sale_price);
            update_post_meta(
                $product_id,
                "_regular_price",
                $previous_sale_price
            );
            update_post_meta($product_id, "_sale_price", "");

            // Remove the previous sale price record
            delete_post_meta($product_id, "_previous_sale_price");
        }
    }
}
