
//Inventory Logs
document.addEventListener("DOMContentLoaded", function () {
    const queryParams = new URLSearchParams(window.location.search);
    const autoBackupToggle = document.getElementById('autoBackupToggle');
    const backupFrequency = document.getElementById('backupFrequency');
    const backupSaveButton = document.getElementById('backupSaveButton');

    async function fetchBackupLogs() {
        const overlay = document.createElement("div");
        overlay.className = "easyinv-spinner-overlay";
        overlay.innerHTML = "<span class='spinner is-active easyinv-spinner'></span> Wait few seconds..."
        document.body.appendChild(overlay);

        try {
            const response = await updatePostData("fetch_backup_logs", {});

            console.log("fetch backup logs", response);
            // const response = {
            //     success: true,
            //     data: {
            //         data: [
            //             { log_id: 1, timestamp: "2025-01-01 10:00:00", size: 15, file_name: "backup_01012025.zip" },
            //             { log_id: 2, timestamp: "2025-01-02 11:30:00", size: 20, file_name: "backup_02012025.zip" },
            //             { log_id: 3, timestamp: "2025-01-03 09:45:00", size: 18, file_name: "backup_03012025.zip" },
            //             { log_id: 4, timestamp: "2025-01-04 14:20:00", size: 25, file_name: "backup_04012025.zip" },
            //             { log_id: 1, timestamp: "2025-01-01 10:00:00", size: 15, file_name: "backup_01012025.zip" },
            //             { log_id: 2, timestamp: "2025-01-02 11:30:00", size: 20, file_name: "backup_02012025.zip" },
            //             { log_id: 3, timestamp: "2025-01-03 09:45:00", size: 18, file_name: "backup_03012025.zip" },
            //             { log_id: 4, timestamp: "2025-01-04 14:20:00", size: 25, file_name: "backup_04012025.zip" },
            //         ],
            //         backupInfo :{
            //             id: "autoBackupToggle",
            //             status: true,
            //             frequency: "onChange"
            //         }
            //     }
            // };
            if (response.success && response.data) {
                const backupInfo = response.data.backupInfo;
                console.log('bck', response.data);
                if (backupInfo) {
                    autoBackupToggle.checked = backupInfo.status;
                    // autoBackupToggle.disabled = !backupInfo.status;
                    backupFrequency.value = backupInfo.frequency;
                    backupFrequency.disabled = !backupInfo.status;
                    backupSaveButton.disabled = !backupInfo.status;
                }
                const logs = response.data.data;
                const tbody = document.querySelector("#backupRestoreTable tbody");
                tbody.innerHTML = ""; // Clear existing rows

                logs.forEach((log) => {
                    const row = `
                        <tr class="logRow">
                              
                            <td style="width:25%;text-align:center;">${log.file_name}</td>
                              <td style="width:20%;text-align:center;">${log.timestamp}</td>
                              <td style="width:10%;text-align:center;">${log.size} MB</td>
                          
                            <td class="actions" style="width:200px;position:relative;">
                                <span class="dashicons dashicons-image-rotate" data-action="rollback"></span>
                                 <span class="dashicons dashicons-trash" data-action="delete"></span>
                            </td>
                        </tr>
                    `;
                    tbody.insertAdjacentHTML("beforeend", row);
                });


                $('#backupRestoreTable').DataTable({
                    scrollY: '100vh',
                    scrollCollapse: true,
                    paging: true,
                    lengthMenu: [10, 25, 40],
                    order: [[1, 'asc']],
                    autoWidth: false,
                    columnDefs: [
                        {
                            targets: 0,
                            orderable: false,
                            className: 'select-checkbox'
                        }
                    ],
                    select: {
                        style: 'multi',
                        selector: 'td:first-child input[type="checkbox"]'
                    },
                    language: {
                        paginate: {
                            previous: "‹",
                            next: "›",
                        },
                        info: "Showing _START_ to _END_ of _TOTAL_ backup records",
                        lengthMenu: "Show _MENU_ backup records",
                        zeroRecords: "No backup records found",
                        infoEmpty: "",
                        infoFiltered: "(filtered from _MAX_ total backup records)"
                    }
                });

                $('#backupRestoreTable').css('width', '100%');

                $(window).on('resize', function () {
                    $('#backupRestoreTable').DataTable().columns.adjust().draw();
                });

            } else {
                console.error("Failed to fetch logs:", response.message);
            }
        } catch (error) {
            console.error("Error fetching backup logs:", error);
        } finally {
            setTimeout(() => {
                document.body.removeChild(overlay);
            }, 500);
        }
    }
    if (queryParams.get('page') === 'smackcoders_eism_backup_restore') fetchBackupLogs();

    async function fetchInventoryLogs() {
        const overlay = document.createElement("div");
        overlay.className = "easyinv-spinner-overlay";
        overlay.innerHTML = "<span class='spinner is-active easyinv-spinner'></span> Wait few seconds..."
        document.body.appendChild(overlay);

        try {
            const response = await updatePostData("fetch_inventory_logs", {});
            if (response.success && response.data) {
                const logs = response.data.data;
                const tbody = document.querySelector("#inventoryLogTable tbody");
                tbody.innerHTML = "";

                logs.forEach((log) => {
                    const row = `
                        <tr class="logRow">
                            <td style="width:10%;text-align:center;">${log.product_id}</td>
                            <td style="width:10%;text-align:center;">${log.stock_quantity}</td>
                            <td style="width:10%;text-align:center;">${log.stock_status}</td>
                            <td style="width:10%;text-align:center;">${log.reserved_stock}</td>
                            <td style="width:10%;text-align:center;">${log.returns}</td>
                            <td style="width:10%;text-align:center;">${log.incoming_shipments}</td>
                            <td style="width:10%;text-align:center;">${log.damages}</td>
                        </tr>
                    `;
                    tbody.insertAdjacentHTML("beforeend", row);
                });


                $('#inventoryLogTable').DataTable({
                    scrollY: '100vh',
                    scrollCollapse: true,
                    paging: true,
                    lengthMenu: [10, 25, 40],
                    order: [[1, 'asc']],
                    language: {
                        paginate: {
                            previous: "‹",
                            next: "›",
                        },
                        info: "Showing _START_ to _END_ of _TOTAL_ inventories",
                        lengthMenu: "Show _MENU_  inventories",
                        zeroRecords: "No inventories found",
                        infoEmpty: "No inventories available",
                        infoFiltered: "(filtered from _MAX_ total inventories)"
                    },
                    columnDefs: [
                        {
                            targets: [0, 1, 2, 3, 4, 5, 6],
                            render: function (data, type, row, meta) {
                                return data ? data : '';
                            }
                        }
                    ]
                });
            } else {
                console.error("Failed to fetch logs:", response.message);
            }
        } catch (error) {
            console.error("Error fetching inventory logs:", error);
        } finally {
            setTimeout(() => {
                document.body.removeChild(overlay);

            }, 200);
        }
    }
    if (queryParams.get('page') === 'smackcoders_eism_inventory_logs') fetchInventoryLogs();

    document.addEventListener("click", async function (event) {
        var target = event.target;

        function backupActionPopover(icon, selectedAction) {
            const existingPopover = document.querySelector('.smack-easyinv-backup-popover');
            if (existingPopover) {
                existingPopover.remove();
            }
            if (selectedAction === 'download') {
                return;
            }
            const row = icon.closest('tr');
            const cells = row?.querySelectorAll('td');
            const cell = icon.closest('td');

            const fileName = cells && cells[0].textContent ? cells[0].textContent.trim() : cells[0].textContent;
            const action = icon.getAttribute('data-action')
            const popover = document.createElement('div');
            popover.className = `smack-easyinv-backup-popover ${action}`;

            popover.innerHTML = `
                <div class="popover-content" style="text-align:left;">
                    <p><strong style="text-transform:uppercase;">${action}</strong></p>
                    <p>Are you sure you want to ${action} for this?</p>
                    <strong>File Name: ${fileName}</strong><hr>
                    <button id="smack-easyinv-backup-popoverAccept" class="button button-primary">Accept</button>
                    <button id="smack-easyinv-backup-popoverDecline" class="button button-secondary">Decline</button>
                </div>
            `;

            cell.appendChild(popover);

            const popoverAccept = popover.querySelector('#smack-easyinv-backup-popoverAccept');
            const popoverDecline = popover.querySelector('#smack-easyinv-backup-popoverDecline');

            popoverAccept.addEventListener('click', async function () {
                popoverAccept.innerHTML = '<span class="spinner is-active"></span>';
                popoverAccept.disabled = true;

                const requestAction = selectedAction + 'backup';
                const requestData = {
                    action: action,
                    fileName: fileName,
                };
                try {
                    const response = await updatePostData(requestAction, requestData);
                    if (response.data) {
                        console.log('%c%s', 'color: #ff0000', response);
                        const msg = response.data.message;
                        popover.innerHTML = `<b style="color:green;"><span>&#10003;</span>  ${response.data?.message || 'Action completed successfully.'}</b>`;
                        if(selectedAction === 'delete') row.remove();
                    }
                } catch (error) {
                    console.error(`Error processing ${selectedAction}:`, error);
                    popover.innerHTML = `<b style="color:red;"><span>&#9888;</span>  Error processing ${selectedAction}: ${error.message}</b>`;
                } finally {
                    setTimeout(() => {
                        popover.remove();
                    }, 2500);
                    popoverAccept.innerHTML = 'Accept';
                    popoverAccept.disabled = false;
                }
            });
            popoverDecline.addEventListener('click', function () {
                popover.remove();
            });
        }

        if (target.id === 'selectAll') {
            const logCheckboxes = document.querySelectorAll('.logCheckbox');
            const isChecked = target.checked;
            logCheckboxes.forEach((checkbox) => {
                checkbox.checked = isChecked;
            });
        }

        if (target.classList.contains('dashicons')) {
            const selectedAction = target.dataset.action;
            backupActionPopover(target, selectedAction);
        }
    });

    autoBackupToggle?.addEventListener('change', async function () {
        if (autoBackupToggle.checked) {
            backupFrequency.disabled = false;
            backupSaveButton.disabled = true;
        } else {
            backupFrequency.disabled = true;
            backupSaveButton.disabled = true;
            backupFrequency.value = "";
            const requestAction = 'backup';
            const requestData = {
                id: autoBackupToggle.id,
                status: false,
                frequency: backupFrequency.value,
            };

            console.log(requestData);

            try {
                const response = await updatePostData(requestAction, requestData);
                console.log(`Processed response for backup`, response);
            } catch (error) {
                console.error(`Error processing backup:`, error);
            } finally {
                spinner.remove();
                backupSaveButton.disabled = false;
            }
        }
    });

    backupFrequency?.addEventListener('change', function () {
        if (autoBackupToggle.checked && backupFrequency.value) {
            backupSaveButton.disabled = false;
        }
    });

    backupSaveButton?.addEventListener('click', async function (event) {
        backupSaveButton.disabled = true;
        const spinner = document.createElement("span");
        spinner.className = "spinner is-active";
        backupSaveButton.appendChild(spinner);

        const switchStatus = autoBackupToggle.checked;
        const frequencyValue = backupFrequency.value;

        const requestAction = 'backup';
        const requestData = {
            id: autoBackupToggle.id,
            status: switchStatus,
            frequency: frequencyValue,
        };

        console.log(requestData);

        try {
            const response = await updatePostData(requestAction, requestData);
            console.log(`Processed response for backup`, response);
        } catch (error) {
            console.error(`Error processing backup:`, error);
        } finally {
            spinner.remove();
            backupSaveButton.disabled = false;
        }
    });

    // jQuery(document).ready(function ($) {

    //     $('#autoBackupToggle').on('change', function () {
    //         let isChecked = $(this).is(':checked') ? 1 : 0;

    //         // Enable or disable the dropdown and save button
    //         $('#backupFrequency, #backupSaveButton').prop('disabled', !isChecked);

    //         // AJAX Call
    //         $.ajax({
    //             url: ajaxurl, // WordPress AJAX URL
    //             type: 'POST',
    //             data: {
    //                 action: 'backup',
    //                 nonce: smackcoders_eism_admin_ajax.nonce,
    //                 data:""
    //             },
    //             beforeSend: function () {
    //                 console.log('Sending request...');
    //             },
    //             success: function (response) {
    //                 console.log('Response:', response);
    //             },
    //             error: function (xhr, status, error) {
    //                 console.error('AJAX Error:', error);
    //             }
    //         });
    //     });
    // });


    async function updatePostData(action, data) {
        return new Promise((resolve, reject) => {
            const formData = new FormData();
            formData.append('action', action);
            formData.append('nonce', smackcoders_eism_admin_ajax.nonce);
            formData.append('data', JSON.stringify(data));
            console.log("formData", formData);
            $.ajax({
                url: smackcoders_eism_admin_ajax.ajax_url,
                type: 'POST',
                processData: false,
                contentType: false,
                data: formData,
                success: function (response) {

                    console.log('heee', 'color: #aa00ff',);
                    console.log("response", response, typeof (response));
                    if (response) {
                        resolve(response);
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

});