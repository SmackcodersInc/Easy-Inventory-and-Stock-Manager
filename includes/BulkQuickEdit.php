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

class BulkQuickEdit
{
    public function __construct()
    {
        add_action("admin_menu", [$this, "bulk_quick_edit_submenu_page"]);
        add_action("admin_footer-edit.php", [
            $this,
            "custom_bulk_quick_edit_scripts",
        ]);
        add_action("admin_post_process_bulk_quick_edit", [
            $this,
            "process_bulk_quick_edit",
        ]);
    }

    public function custom_bulk_quick_edit_scripts()
    {
        global $post_type;

        if ("product" == $post_type) { ?>
            <script type="text/javascript">
                jQuery(document).ready(function($) {
                    // Add custom options to bulk edit form
                    $('body').on('click', '#doaction, #doaction2', function() {
                        var bulkAction = $('select[name="action"], select[name="action2"]').val();
    
                       // if (bulkAction === 'bulk_edit') {
                            var selectedProducts = $('input[name="post[]"]:checked');
                            var productIds = [];
    
                            selectedProducts.each(function() {
                                productIds.push($(this).val());
                            });
    
                            if (productIds.length > 0) {
                                // Open a new window for bulk quick edit
                                var quickEditUrl = '<?php echo esc_url(admin_url(
                                    "edit.php?post_type=product&page=bulk-quick-edit&post_ids="
                                )); ?>' + productIds.join(',');
                                window.open(quickEditUrl, '_blank');
                            } else {
                                alert('Please select products to edit.');
                            }
    
                            return false; // Prevent default action
                     //   }
                    });
                });
            </script>
            <?php }
    }

    public function bulk_quick_edit_submenu_page()
    {
        add_submenu_page(
            "edit.php?post_type=product",
            "Bulk Quick Edit",
            "Bulk Quick Edit",
            "manage_options",
            "bulk-quick-edit",
            [$this, "bulk_quick_edit_page"]
        );
    }

    public function bulk_quick_edit_page()
    {
        ?>
        <div class="wrap">
            <h2>Bulk Quick Edit</h2>
            <p>Enter the new values for stock status and stock quantity:</p>
            <form method="post" action="<?php echo esc_url(admin_url(
                "admin-post.php"
            )); ?>">
                <input type="hidden" name="action" value="process_bulk_quick_edit">
                <?php wp_nonce_field(
                    "bulk-quick-edit-nonce",
                    "bulk_quick_edit_nonce"
                ); ?>
    
                <label for="stock_status">Stock Status:</label>
                <select name="stock_status" id="stock_status">
                    <option value="instock">In Stock</option>
                    <option value="outofstock">Out of Stock</option>
                </select>
    
                <label for="stock_quantity">Stock Quantity:</label>
                <input type="text" name="stock_quantity" id="stock_quantity">
    
                <input type="submit" class="button-primary" value="Save Changes">
            </form>
        </div>
        <?php
    }

    public function process_bulk_quick_edit()
    {
        // Check security
        check_admin_referer("bulk-quick-edit-nonce", "bulk_quick_edit_nonce");

        // Get selected product IDs
        $post_ids = isset($_GET["post_ids"])
            ? explode(",", $_GET["post_ids"])
            : [];

        // Get the new values from the form submission
        $stock_status = sanitize_text_field($_POST["stock_status"]);
        $stock_quantity = intval($_POST["stock_quantity"]);

        // Perform bulk quick edit
        foreach ($post_ids as $post_id) {
            // Update stock status
            update_post_meta($post_id, "_stock_status", $stock_status);

            // Update stock quantity
            update_post_meta($post_id, "_stock", $stock_quantity);
        }

        // Redirect back to the product list view
        $redirect_url = admin_url("edit.php?post_type=product");
        wp_redirect($redirect_url);
        exit();
    }
}
