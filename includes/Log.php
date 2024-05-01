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

class Log
{
    public function __construct()
    {
        add_action("admin_menu", [$this, "inventory_logs_menu"]);
    }

    public function inventory_logs_menu()
    {
        add_submenu_page(
            "edit.php?post_type=product",
            "Inventory Logs",
            "Inventory Logs",
            "manage_options",
            "inventory-logs",
            [$this, "inventory_logs_page"]
        );
    }

    public function inventory_logs_page()
    {
        ?>
        <div class="wrap">
            <h2>Inventory Logs</h2>
    
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th scope="col">Log ID</th>
                        <th scope="col">Timestamp</th>
                        <th scope="col">Reserved Stock</th>
                        <th scope="col">Lost</th>
                        <th scope="col">Returns</th>
                        <th scope="col">Inbound Stock</th>
                        <th scope="col">Damages</th>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($i = 1; $i <= 20; $i++) {
                        $log = [
                            "log_id" => $i,
                            "timestamp" => current_time("mysql"),
                            "reserved_stock" => wp_wp_rand(1, 100),
                            "lost" => wp_rand(1, 10),
                            "returns" => wp_rand(1, 5),
                            "inbound_stock" => wp_rand(1, 20),
                            "damages" => wp_rand(1, 3),
                        ]; ?>
                        <tr>
                            <td><?php echo intval($log["log_id"]); ?></td>
                            <td><?php echo intval($log["timestamp"]); ?></td>
                            <td><?php echo intval($log["reserved_stock"]); ?></td>
                            <td><?php echo intval($log["lost"]); ?></td>
                            <td><?php echo intval($log["returns"]); ?></td>
                            <td><?php echo intval($log["inbound_stock"]); ?></td>
                            <td><?php echo intval($log["damages"]); ?></td>
                        </tr>
                    <?php
                    } ?>
                </tbody>
            </table>
        </div>
        <?php
    }
}
