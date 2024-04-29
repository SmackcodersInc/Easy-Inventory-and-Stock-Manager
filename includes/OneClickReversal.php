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
        add_action("admin_enqueue_scripts", [$this, "enqueueRollbackScript"]);
        add_action("wp_ajax_rollback_sale_prices", [
            $this,
            "rollbackSalePricesCallback",
        ]);
    }

    public function rollbackSalePricesCallback()
    {
        check_ajax_referer('custom_admin_ajax', 'nonce');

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

    public function enqueueRollbackScript()
    {
        global $pagenow;

        if (
            $pagenow == "edit.php" &&
            isset($_GET["post_type"]) &&
            $_GET["post_type"] == "product"
        ) {
            wp_enqueue_script(
                "custom-admin-scripts",
                plugins_url("../assets/roll-back.js", __FILE__),
                ["jquery"],
                "1.0",
                true
            );

            // Pass nonce and admin-ajax URL to script
            wp_localize_script("rollback-script", "rollback_script_vars", [
                "nonce" => wp_create_nonce("rollback_sale_price_nonce"),
                "ajaxurl" => admin_url("admin-ajax.php"),
            ]);

            wp_localize_script("custom-admin-scripts", "custom_admin_ajax", [
                "nonce" => wp_create_nonce("custom_admin_ajax"),
                "ajax_url" => admin_url("admin-ajax.php"),
            ]);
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
