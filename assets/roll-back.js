jQuery(document).ready(function($) {
    // Add custom button to the product list view
    var rollbackButton = '<button type="button" class="button rollback-sale-prices">Rollback Sale Prices</button>';
    $('.alignleft.actions').append(rollbackButton);

    // Handle button click
    $('.rollback-sale-prices').on('click', function() {
        var postIds = [];
        $('input[name="post[]"]:checked').each(function() {
            postIds.push($(this).val());
        });

        if (postIds.length > 0) {
            // Confirm action
            if (confirm('Are you sure you want to rollback sale prices for selected products?')) {
                // Perform Ajax request
                $.ajax({
                    url: rollback_script_vars.ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'rollback_sale_prices',
                        security: rollback_script_vars.nonce,
                        post_ids: postIds
                    },
                    success: function(response) {
                        alert(response.data);
                        location.reload();
                    },
                    error: function(error) {
                        alert('Error: ' + error.responseText);
                    }
                });
            }
        } else {
            alert('Please select products to rollback sale prices.');
        }
    });
});
