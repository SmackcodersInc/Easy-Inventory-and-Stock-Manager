document.addEventListener('DOMContentLoaded', function () {
    
    const exportOptionsWrap = document.querySelector('#export-options-wrap');
    const screenOptionsWrap = document.querySelector('#screen-options-wrap');
    const exportSettingsbtn = document.querySelector('#export-options-button');
    const screenMeta = document.querySelector('#screen-meta');
    const screenOptionsLinkWrap = document.querySelector('#screen-options-link-wrap');

    if (screenOptionsWrap && exportOptionsWrap) {
        screenOptionsWrap.insertAdjacentElement('afterend', exportOptionsWrap);
    }

    if (screenOptionsLinkWrap && exportSettingsbtn) {
        screenOptionsLinkWrap.prepend(exportSettingsbtn);
    }


    document.addEventListener('click', async function (e) {
        const target = e.target;

        if (exportSettingsbtn && target === exportSettingsbtn) {
            e.stopPropagation();
    
            exportOptionsWrap.classList.contains('hidden')
                ? exportOptionsWrap.classList.remove('hidden')
                : exportOptionsWrap.classList.add('hidden');
    
            screenMeta.style.display = exportOptionsWrap.classList.contains('hidden')
                ? 'none'
                : 'block';
        }
        
        if (
            exportOptionsWrap &&
            exportSettingsbtn &&
            !exportOptionsWrap.contains(target) &&
            !exportSettingsbtn.contains(target)
        ) {
            exportOptionsWrap.classList.add('hidden');
        }

        if (target.id === 'smack-easyinv-import-btn') {
            const progressBar = document.getElementById('progress-bar');
            const message = document.getElementById('message');
            const fileInput = $('#import-file')[0];
            const file = fileInput.files[0];
            
            if (!file) {
                console.error('No file selected.');
                message.style.color = '#F00';
                message.textContent = 'No file selected.';
                setTimeout(() => {
                    message.style.color = '';
                    message.textContent = '';
                }, 1000);
                return;
            }
            
            target.innerHTML = 'Importing... <span class="spinner is-active"></span>';
            target.disabled = true;
        
            // Create a new FormData object
            const formData = new FormData();
            formData.append('action', 'import');
            formData.append('nonce', smackcoders_eism_admin_ajax.nonce); 
            formData.append('file', file);
            // try {
            //     let response;
            //     do {
            //         if (response?.next_start_line !== undefined) {
            //             formData.set('next_start_line', response.next_start_line);
            //         }
                    
            //         // Send AJAX request
            //         response = await $.ajax({
            //             url: smackcoders_eism_admin_ajax.ajax_url,
            //             type: 'POST',
            //             processData: false,
            //             contentType: false,
            //             data: formData,
            //         });
            //         response = response.data;       
            //         if (response.success) {
            //             // progressBar.style.backgroundColor = '#28a745';
            //             message.textContent = response.message;
            //             await new Promise(resolve => setTimeout(resolve, 1000));
            //         }
        
            //     } while (response.more_records);
            //     if(!response.more_records){
            //         progressBar.style.backgroundColor = '#28a745';
            //         message.style.color = '#0F0';
            //         message.innerHTML = '&#10003;  Imported Successfully';
            //     }
        
            try {
                let response;
                do {
                    if (response?.next_start_line !== undefined) {
                        formData.set('next_start_line', response.next_start_line);
                    }
            
                    // Send AJAX request
                    response = await $.ajax({
                        url: smackcoders_eism_admin_ajax.ajax_url,
                        type: 'POST',
                        processData: false,
                        contentType: false,
                        data: formData,
                    });
                    response = response.data;
            
                    if (response.success) {
                        message.textContent = response.message;
                        await new Promise(resolve => setTimeout(resolve, 1000));
                    }
            
                } while (response.more_records); // Check condition before looping
                setTimeout(()=>{
                    progressBar.style.backgroundColor = '#28a745';
                    message.style.color = '#0F0';
                    message.innerHTML = '&#10003; Imported Successfully';
                },900);
            } catch (error) {
                console.error('Error importing file:', error);
                progressBar.style.backgroundColor = '#F00';
                message.style.color = '#F00';
                message.innerHTML = '&#9888; Oops!, Failed to Import';
            } finally {
                setTimeout(() => {
                    resetProgressBar();
                }, 1000);
                setTimeout(()=>{
                    message.innerHTML = '';
                    target.innerHTML = 'Import';
                    target.disabled = false;
                }, 1000)
            }
        }
        
        if (target.id === 'smack-easyinv-exportall-btn') {
            target.innerHTML = 'Exporting...<span class="spinner is-active"></span>';
            target.disabled = true;
            const existingDownloadBtn = document.getElementById('smack-easyinv-download-btn');
            if (existingDownloadBtn) {
                existingDownloadBtn.remove();
            }
            const exportCols = Array.from(document.querySelectorAll('.export-tab input[type="checkbox"]'));
            const checkedBoxes = exportCols.map(checkbox => {
                return {
                    label: checkbox.closest('label')?.textContent.trim() || '',
                    name: checkbox.id,
                    state: checkbox.checked
                };
            });

            var requestData = {
                checkbox: checkedBoxes,
            };
            document.querySelectorAll('.export-tab select').forEach(select => {
                const selectedOption = select.options[select.selectedIndex];
                requestData[select.id] = { 
                    value: select.value, 
                    label: selectedOption ? selectedOption.textContent : ''
                };
            });
            console.log(requestData);            
            try {
                let response;
                do {
                    try {
                        response = await updatePostData("saveexport", requestData);
                        response = response?.data;
                        if (response?.next_offset !== response?.total_count) {
                            requestData.total_count = response.total_count;
                            requestData.next_offset = response.next_offset;
                            target.innerHTML = `Exporting... ${response.next_offset} / ${response.total_count} <span class="spinner is-active"></span>`;
                            await new Promise(resolve => setTimeout(resolve, 1000));
                        }
                    } catch (error) {
                        console.warn("Error in whileloop saveexport",error)
                    }
                } while (response && response.next_offset !== response.total_count); 

                if (response && response.file_path && response.next_offset === response.total_count) {
                    const downloadBtn = document.createElement('button');
                    downloadBtn.id = 'smack-easyinv-download-btn';
                    downloadBtn.innerHTML = 'Download CSV';
                    downloadBtn.classList.add('button', 'button-secondary');
                    downloadBtn.style.marginRight = '1rem';
                    target.parentNode.appendChild(downloadBtn);
                    downloadBtn.onclick = () => {
                        const fileName = 'stock.csv';
                        const link = document.createElement('a');
                        link.href = response.file_path;
                        link.download = fileName; 
                        link.click(); 
                    };
                    //update export section
                    setTimeout(() => { getExportOptions(); }, 5000);
                }
                
            } catch (error) {
                console.error('An error occurred during export. Please try again.');
            } finally {
                target.innerHTML = 'Export All';
                target.disabled = false;
            }
        }
    });

    // Tab functionality
    const tabWrap = document.querySelector('#smack-easyinv-tabs-wrap');
    if (tabWrap) {
        const tabs = tabWrap.querySelectorAll('.tab');
        const tabContents = tabWrap.querySelectorAll('.tab-content');

        tabs.forEach(tab => {
            tab.addEventListener('click', function () {
                tabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');

                tabContents.forEach(content => content.classList.remove('active'));
                const tabId = tab.id.replace('-tab', '');
                const tabContent = document.querySelector(`.${tabId}-tab`);
                if (tabContent) {
                    tabContent.classList.add('active');
                }
            });
        });
    }

    async function updatePostData(action, data, file) {
        return new Promise((resolve, reject) => {
            const formData = new FormData();
            formData.append('action', action);
            formData.append('nonce', smackcoders_eism_admin_ajax.nonce);
            if (data) {
                formData.append('data', JSON.stringify(data));
            }
            if (file) {
                formData.append('file', file);
            }

            $.ajax({
                url: smackcoders_eism_admin_ajax.ajax_url,
                type: 'POST',
                processData: false,
                contentType: false,
                data: formData,
                success: function (response) {
                    if (response.success) {
                        resolve(response); // Resolve if successful
                    } else {
                        resolve({ success: false, message: `Error occurred while ${action} response failed` }); // Resolve with failure message instead of rejecting
                    }
                },
                error: function (xhr, status, error) {
                    resolve({ success: false, message: `Error occurred while ${action}: ${error}` }); // Resolve with error message instead of rejecting
                }
            });
        });
    } 
    
    async function getExportOptions() {
        try {
            const formData = new FormData();
            var response = await updatePostData('get_export_data', formData);
            
            // response = {
            //     "success": true,
            //     "data": {
            //       "productTypeOptions": {
            //         "simple": "Simple",
            //         "variable": "Variable",
            //         "external": "External"
            //       },
            //       "productCatOptions": {
            //         "cat1": "Cat1",
            //         "cat2": "Cat2",
            //         "cat3": "Cat3"
            //       },
            //       "columns": [
            //         {
            //           "label": "SKU",
            //           "name": "sku",
            //           "state": true
            //         },
            //         {
            //           "label": "Price",
            //           "name": "price",
            //           "state": true
            //         },
            //         {
            //           "label": "Sale Price",
            //           "name": "sale_price",
            //           "state": true
            //         },
            //         {
            //           "label": "Regular Price",
            //           "name": "regular_price",
            //           "state": true
            //         },
            //         {
            //           "label": "Stock Count",
            //           "name": "stock",
            //           "state": true
            //         },
            //         {
            //           "label": "Weight",
            //           "name": "weight",
            //           "state": true
            //         },
            //         {
            //           "label": "Height",
            //           "name": "height",
            //           "state": true
            //         },
            //         {
            //           "label": "Width",
            //           "name": "width",
            //           "state": true
            //         },
            //         {
            //           "label": "Length",
            //           "name": "length",
            //           "state": true
            //         },
            //         {
            //           "label": "Low Stock Threshold",
            //           "name": "low_stock_amount",
            //           "state": true
            //         }
            //       ],
            //       "success": true
            //     }
            //   };

            if (response && response.success) {
                const data = response.data;

                // Update checkboxes for columns
                const columnsContainer = document.getElementById('smack-easyInv-colbox');
                const columns = data.columns;
    
                if (columnsContainer) {
                    columnsContainer.innerHTML = ''; // Clear existing checkboxes
                    columns.forEach((column, index) => {
                        const labelElement = document.createElement('label');
                        const checkboxElement = document.createElement('input');
            
                        checkboxElement.type = 'checkbox';
                        checkboxElement.id = `${column.name}`;
                        checkboxElement.checked = column.state; // Set checked state based on `state`
            
                        labelElement.appendChild(checkboxElement);
                        labelElement.appendChild(document.createTextNode(` ${column.label}`)); // Use the label property for display
            
                        columnsContainer.appendChild(labelElement);
                    });
                }
    
                // Update productTypeOptions
                const selectBox1 = document.getElementById('select-box-1');
                if (selectBox1) {
                    selectBox1.innerHTML = ''; // Clear existing options
                    Object.keys(data.productTypeOptions).forEach(optionKey => {
                        const optionElement = document.createElement('option');
                        optionElement.value = optionKey;
                        optionElement.textContent = data.productTypeOptions[optionKey];
                        selectBox1.appendChild(optionElement);
                    });
                }
    
                // Update productCatOptions
                const selectBox2 = document.getElementById('select-box-2');
                if (selectBox2) {
                    selectBox2.innerHTML = ''; // Clear existing options
                    Object.keys(data.productCatOptions).forEach(optionKey => {
                        const optionElement = document.createElement('option');
                        optionElement.value = optionKey;
                        optionElement.textContent = data.productCatOptions[optionKey];
                        selectBox2.appendChild(optionElement);
                    });
                }
    
                console.log('Export options loaded successfully.');
            } else {
                console.error('Failed to get export options:', response.message);
            }
        } catch (error) {
            console.error('Error getting export options:', error);
        }
    }

    getExportOptions();

    const fileInput = document.getElementById('import-file');
    const progressBar = document.getElementById('progress-bar');
    const message = document.getElementById('message');

    fileInput.addEventListener('change', (event) => {
        const file = event.target.files[0];
        if (file) {
            if (file.type !== 'text/csv' && !file.name.endsWith('.csv')) {
                event.target.value = ''; 
                message.textContent = 'Invalid format. Please upload a CSV file.';
                message.style.color = '#d9534f';
                progressBar.style.width = '0%';
                return;
            }
            let progress = 0;
            progressBar.style.width = '0%';
            const interval = setInterval(() => {
                if (progress >= 100) {
                    clearInterval(interval);
                    progressBar.backgroundColor = '#28a745';
                    message.style.color = '#28a745';
                    message.innerHTML = '&#10003; Successfully uploaded';
                } else {
                    progress += 5;
                    progressBar.style.width = `${progress}%`;
                }
            }, 50);
        } else {
            progressBar.style.width = '0%';
            message.textContent = 'Please upload a CSV file.';
            message.style.color = '#d9534f';
        }
    });
    
    function resetProgressBar(){
        progressBar.style.width = '0%';
        progressBar.style.backgroundColor = '#2271b1'
        message.textContent = '';
        fileInput.value = '';
    }


    
});
