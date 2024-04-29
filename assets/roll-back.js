jQuery(document).ready(function($) {
    $('#csv-upload-form').submit(function(e) {
        
        e.preventDefault();
        
        var formData = new FormData($(this)[0]);
        alert(formData);
        $.ajax({
            url: custom_admin_ajax.ajax_url,
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            success: function(response) {
                $('#import-status').html(response);
            },
            error: function(xhr, status, error) {
                console.error(error);
            }
        });
    });
});

jQuery(document).ready(function($) {
    $('#custom-download-button').on('click', function() {
        $.ajax({
            url: custom_admin_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'download_products_csv',
                nonce: custom_admin_ajax.nonce
            },
            success: function(response) {
                if (response.success) {
                var downloadLink = document.createElement('a');
                downloadLink.href = 'data:text/csv;charset=utf-8,' + encodeURI(response.data);
                downloadLink.download = 'stock.csv';
                downloadLink.style.display = 'none';
                document.body.appendChild(downloadLink);
                downloadLink.click();                  
                } else {
                    console.log('Error occurred while downloading CSV');
                }
            },
            error: function(xhr, status, error) {
                console.log('Error occurred while downloading CSV');
            }
        });
    });
});


jQuery(document).ready(function($) {
    $('#custom-upload-button').on('click', function() {
        
        var file_data = $('#csv-upload').prop('files')[0];
        var form_data = new FormData();
        form_data.append('file', file_data);
        $.ajax({
            url: custom_admin_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'process_csv_data',
                nonce: custom_admin_ajax.nonce
            },
            success: function(response) {
               
                if (response.success) {
                    alert('CSV uploaded and processed successfully.');
                    location.reload();
                } else {
                    alert('Error occurred while processing CSV.');
                }
            },
            error: function(xhr, status, error) {
                
                console.log('Error occurred while uploading CSV.');
            }
        });
    });
});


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



jQuery(document).ready(function($) {
    // Save Sale Price changes using AJAX
    $('.sku-edit').on('change', function() {
     
        var post_id = $(this).data('post-id');
        var sku = $(this).val();

        // Send data to the server using AJAX
        $.ajax({
            type: 'POST',
            url: custom_admin_ajax.ajax_url,
           
            data: {
                action: 'save_sale_price_changes',
                nonce: custom_admin_ajax.nonce,
                post_id: post_id,
                sku: sku
            },
            success: function(response) {
                 toastr.success('saved successful!', 'Success');
            },
            error: function(error) {
                console.error(error.responseText);
            }
        });
    });


    $('.price-edit').on('change', function() {
        
         var post_id = $(this).data('post-id');
         var price = $(this).val();
 
         // Send data to the server using AJAX
         $.ajax({
             type: 'POST',
             url: custom_admin_ajax.ajax_url,
            
             data: {
                 action: 'save_sale_price_changes',
                 nonce: custom_admin_ajax.nonce,
                 post_id: post_id,
                 price: price
             },
             success: function(response) {
                toastr.success('saved successful!', 'Success');
             },
             error: function(error) {
                 console.error(error.responseText);
             }
         });
     });

     $('.regular-price-edit').on('change', function() {
        
         var post_id = $(this).data('post-id');
         var regular_price = $(this).val();
 
         // Send data to the server using AJAX
         $.ajax({
             type: 'POST',
             url: custom_admin_ajax.ajax_url,
            
             data: {
                 action: 'save_sale_price_changes',
                 nonce: custom_admin_ajax.nonce,
                 post_id: post_id,
                 regular_price: regular_price
             },
             success: function(response) {
                toastr.success('saved successful!', 'Success');
             },
             error: function(error) {
                 console.error(error.responseText);
             }
         });
     });

     $('.sale-price-edit').on('change', function() {
        
         var post_id = $(this).data('post-id');
         var sale_price = $(this).val();
 
         // Send data to the server using AJAX
         $.ajax({
             type: 'POST',
             url: custom_admin_ajax.ajax_url,
            
             data: {
                 action: 'save_sale_price_changes',
                 nonce: custom_admin_ajax.nonce,
                 post_id: post_id,
                 sale_price: sale_price
             },
             success: function(response) {
                toastr.success('saved successful!', 'Success');
             },
             error: function(error) {
                 console.error(error.responseText);
             }
         });
     });

     $('.stock-edit').on('change', function() {
        
         var post_id = $(this).data('post-id');
         var stock = $(this).val();
 
         // Send data to the server using AJAX
         $.ajax({
             type: 'POST',
             url: custom_admin_ajax.ajax_url,
            
             data: {
                 action: 'save_sale_price_changes',
                 nonce: custom_admin_ajax.nonce,
                 post_id: post_id,
                 stock: stock
             },
             success: function(response) {
                toastr.success('saved successful!', 'Success');
             },
             error: function(error) {
                 console.error(error.responseText);
             }
         });
     });

     $('.weight-edit').on('change', function() {
        
         var post_id = $(this).data('post-id');
         var weight = $(this).val();
 
         // Send data to the server using AJAX
         $.ajax({
             type: 'POST',
             url: custom_admin_ajax.ajax_url,
            
             data: {
                 action: 'save_sale_price_changes',
                 nonce: custom_admin_ajax.nonce,
                 post_id: post_id,
                 weight: weight
             },
             success: function(response) {
                toastr.success('saved successful!', 'Success');
             },
             error: function(error) {
                 console.error(error.responseText);
             }
         });
     });

     $('.height-edit').on('change', function() {
         var post_id = $(this).data('post-id');
         var height = $(this).val();
 
         // Send data to the server using AJAX
         $.ajax({
             type: 'POST',
             url: custom_admin_ajax.ajax_url,
            
             data: {
                 action: 'save_sale_price_changes',
                 nonce: custom_admin_ajax.nonce,
                 post_id: post_id,
                 height: height
             },
             success: function(response) {
                toastr.success('saved successful!', 'Success');
             },
             error: function(error) {
                 console.error(error.responseText);
             }
         });
     });

     $('.width-edit').on('change', function() {
        
         var post_id = $(this).data('post-id');
         var width = $(this).val();
 
         // Send data to the server using AJAX
         $.ajax({
             type: 'POST',
             url: custom_admin_ajax.ajax_url,
            
             data: {
                 action: 'save_sale_price_changes',
                 nonce: custom_admin_ajax.nonce,
                 post_id: post_id,
                 width: width
             },
             success: function(response) {
                toastr.success('saved successful!', 'Success');
             },
             error: function(error) {
                 console.error(error.responseText);
             }
         });
     });

     $('.length-edit').on('change', function() {
        
         var post_id = $(this).data('post-id');
         var length = $(this).val();
 
         // Send data to the server using AJAX
         $.ajax({
             type: 'POST',
             url: custom_admin_ajax.ajax_url,
            
             data: {
                 action: 'save_sale_price_changes',
                 nonce: custom_admin_ajax.nonce,
                 post_id: post_id,
                 length: length
             },
             success: function(response) {
                toastr.success('saved successful!', 'Success');
             },
             error: function(error) {
                 console.error(error.responseText);
             }
         });
     });

     $('.threshold-edit').on('change', function() {
         var post_id = $(this).data('post-id');
         var low_stock_amount = $(this).val();
 
         // Send data to the server using AJAX
         $.ajax({
             type: 'POST',
             url: custom_admin_ajax.ajax_url,
            
             data: {
                 action: 'save_sale_price_changes',
                 nonce: custom_admin_ajax.nonce,
                 post_id: post_id,
                 low_stock_amount: low_stock_amount
             },
             success: function(response) {
                toastr.success('saved successful!', 'Success');
             },
             error: function(error) {
                 console.error(error.responseText);
             }
         });
     });

     
});

