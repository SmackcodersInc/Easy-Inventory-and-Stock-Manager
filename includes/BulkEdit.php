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
        // Add custom bulk edit options to product list view
        add_action("admin_footer-edit.php", [
            $this,
            "custom_bulk_admin_footer",
        ]);
        add_action("load-edit.php", [$this, "custom_bulk_admin_actions"]);
        add_action("admin_menu", [
            $this,
            "bulk_edit_inventory_data_submenu_page",
        ]);
        add_action("admin_post_process_bulk_edit_inventory_data", [
            $this,
            "process_bulk_edit_inventory_data",
        ]);
    }

    // Process the custom bulk edit action
    public function custom_bulk_admin_actions()
    {
        global $typenow;

        if (
            $typenow == "product" &&
            isset($_GET["action"]) &&
            ($_GET["action"] == "bulk_edit_prices" ||
                $_GET["action"] == "bulk_edit_regular_prices" ||
                $_GET["action"] == "bulk_edit_inventory_data")
        ) {
            // Check security
            check_admin_referer("bulk-posts");

            // Get selected product IDs
            $post_ids = isset($_GET["post"]) ? $_GET["post"] : [];

            // Get the new price from the hidden field
            if (!empty($_GET["bulk_edit_price"])) {
                $new_sale_price = isset($_GET["bulk_edit_price"])
                    ? $_GET["bulk_edit_price"]
                    : "";
            }

            if (!empty($_GET["bulk_edit_regular_price"])) {
                $new_regular_price = isset($_GET["bulk_edit_regular_price"])
                    ? $_GET["bulk_edit_regular_price"]
                    : "";
            }

            // Perform bulk edit
            foreach ($post_ids as $post_id) {
                // Update regular price
                if (!empty($new_regular_price)) {
                    update_post_meta(
                        $post_id,
                        "_regular_price",
                        $new_regular_price
                    );
                } elseif (!empty($new_sale_price)) {
                    $previous_sale_price = get_post_meta(
                        $post_id,
                        "_sale_price",
                        true
                    );
                    if (!empty($previous_sale_price)) {
                        // Save the current sale price as the previous sale price
                        update_post_meta(
                            $post_id,
                            "_previous_sale_price",
                            $previous_sale_price
                        );
                    }
                    update_post_meta($post_id, "_sale_price", $new_sale_price);
                    update_post_meta($post_id, "_price", $new_sale_price);
                }
            }
        }
    }

    public function bulk_edit_inventory_data_page()
    {
        ?>
        <div class="wrap">
            <h2>Bulk Edit Inventory Data</h2>
            <br></br>

            <h2>Enter the new inventory data for the selected products:</p><h2>
            <br></br>

            <form method="post" action="<?php echo admin_url(
                "admin-post.php"
            ); ?>">
                <input type="hidden" name="action" value="process_bulk_edit_inventory_data">
                <?php wp_nonce_field(
                    "bulk-edit-inventory-data-nonce",
                    "bulk_edit_inventory_data_nonce"
                ); ?>
                
                <!-- Add your input fields for inventory data here -->
                <label for="stock_status">Stock Status:</label>
                <select name="stock_status" id="stock_status">
                    <option value="instock">In Stock</option>
                    <option value="outofstock">Out of Stock</option>
                </select>
    
                <label for="stock_quantity">Stock Quantity:</label>
                <input type="text" name="stock_quantity" id="stock_quantity">
    
                <label for="height">Height:</label>
                <input type="text" name="height" id="height">
    
                <label for="weight">Weight:</label>
                <input type="text" name="weight" id="weight">

                <label for="width">Width:</label>
                <input type="text" name="weight" id="width">


    <br></br>
                <input type="submit" class="button-primary" value="Save Changes">
            </form>
        </div>
        <?php
    }

    // Process the detailed view form submission
    public function process_bulk_edit_inventory_data()
    {
        $post_ids = isset($_POST["_wp_http_referer"])
            ? explode("post_ids=", $_POST["_wp_http_referer"])
            : [];

        $post_ids = isset($post_ids[1]) ? explode("%2C", $post_ids[1]) : [];

        // Get the new inventory data from the form submission
        $stock_status = sanitize_text_field($_POST["stock_status"]);
        $stock_quantity = intval($_POST["stock_quantity"]);
        $height = sanitize_text_field($_POST["height"]);
        $weight = sanitize_text_field($_POST["weight"]);
        $width = sanitize_text_field($_POST["width"]);

        // Perform bulk edit
        foreach ($post_ids as $post_id) {
            // Update inventory data

            update_post_meta($post_id, "_stock_status", $stock_status);
            update_post_meta($post_id, "_stock", $stock_quantity);
            update_post_meta($post_id, "_height", $height);
            update_post_meta($post_id, "_weight", $weight);
            update_post_meta($post_id, "_width", $weight);
        }

        // Redirect back to the product list view
        $redirect_url = admin_url("edit.php?post_type=product");
        wp_redirect($redirect_url);
        exit();
    }

    public function custom_bulk_admin_footer()
    {
        global $post_type;

        if ("product" == $post_type) { ?>
            <script type="text/javascript">
                jQuery(document).ready(function($) {
                    $('<option>').val('bulk_edit_prices').text('<?php _e(
                        "Bulk Edit Sale Prices",
                        "your-text-domain"
                    ); ?>').appendTo("select[name='action'], select[name='action2']");
                });
    
                jQuery(document).ready(function($) {
                    $('<option>').val('bulk_edit_regular_prices').text('<?php _e(
                        "Bulk Edit Regular Prices",
                        "your-text-domain"
                    ); ?>').appendTo("select[name='action'], select[name='action3']");
                });

                
                // Handle bulk edit submission
                jQuery('#doaction, #doaction2').on('click', function() {
                
                    var action = jQuery(this).val();
                
                var selectedValue = jQuery("select[name='action'], select[name='action2']").val();



                    if (selectedValue == 'bulk_edit_prices') {
                        // Prompt user for the new price
                        var newPrice = prompt('Enter new sales price for selected products:', '');
    
                        if (newPrice !== null) {
                          
                            // Set the new price in a hidden field
                            jQuery('<input>').attr({
                                type: 'hidden',
                                id: 'bulk_edit_price',
                                name: 'bulk_edit_price',
                                value: newPrice
                            }).appendTo('form#posts-filter');
                        } else {
                   
                            // If the user cancels, prevent the form submission
                            return false;
                        }
                    }
                });
                jQuery('#doaction, #doaction3').on('click', function() {
                
                    var action = jQuery(this).val();

                    var selectedValue = jQuery("select[name='action'], select[name='action3']").val();


                    if (selectedValue == 'bulk_edit_regular_prices') {
                        // Prompt user for the new price
                        var newPrices = prompt('Enter the new regular price for selected products:', '');
    
                        if (newPrices !== null) {
                         
                            // Set the new price in a hidden field
                            jQuery('<input>').attr({
                                type: 'hidden',
                                id: 'bulk_edit_regular_price',
                                name: 'bulk_edit_regular_price',
                                value: newPrices
                            }).appendTo('form#posts-filter');
                        } else {
                            
                            // If the user cancels, prevent the form submission
                            return false;
                        }
                    }
                });
            </script>
            <?php }

        if ("product" == $post_type) { ?>
        <script type="text/javascript">
            jQuery(document).ready(function($) {
             
                $('<option>').val('bulk_edit_inventory_data').text('<?php _e(
                    "Bulk Edit Inventory Data",
                    "your-text-domain"
                ); ?>').appendTo("select[name='action'], select[name='action4']");
            });

            // Handle bulk edit submission
            jQuery('#doaction, #doaction4').on('click', function() {
                var action = jQuery(this).val();

                var selectedValue = jQuery("select[name='action'], select[name='action4']").val();

               if (selectedValue == 'bulk_edit_inventory_data') {
                    // Get selected product IDs
                    var postIds = [];
                    jQuery('input[name="post[]"]:checked').each(function() {
                    
                        postIds.push(jQuery(this).val());
                    });

                    if (postIds.length === 0) {
                        alert('Please select products to edit.');
                        return false;
                    }

                    // Open a new window to display detailed view
                    var editUrl = '<?php echo admin_url(
                        "edit.php?post_type=product&page=bulk-edit-inventory&post_ids="
                    ); ?>' + postIds.join(',');
                  
                    window.open(editUrl, '_blank');
                }
            });
        </script>
        <?php }
    }

    public function bulk_edit_inventory_data_submenu_page()
    {
        add_submenu_page(
            "edit.php?post_type=product",
            "Bulk Edit Inventory Data",
            "Bulk Edit Inventory Data",
            "manage_options",
            "bulk-edit-inventory",
            [$this, "bulk_edit_inventory_data_page"]
        );
    }
}
