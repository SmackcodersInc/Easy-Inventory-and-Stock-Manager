
const $ = jQuery;
document.addEventListener("DOMContentLoaded", function () {
    var fieldsWithPopover = {
        "regular_price": { label: "Regular Price", type: "number" },
        "sale_price": { label: "Sale Price", type: "number", secondary: "date2" },
        "stock": { label: "Stock", type: "number" },
        "sold_individually": { label: "Sold Individually", type: "text" },
        "low_stock_amount": { label: "Low Stock Amount (₹, $, £)", type: "number" },
        "weight": { label: "Weight (kg, g)", type: "number" },
        "height": { label: "Height (m, cm, mm)", type: "number" },
        "width": { label: "Width (m, cm, mm)", type: "number" },
        "length": { label: "Length", type: "number" },
    };

    function addColEditIcons(headersToUpdate) {
        for (var key in headersToUpdate) {
            if (headersToUpdate.hasOwnProperty(key)) {
                var thElement = document.querySelector("th#" + key);
                if (thElement) {
                    var existingIcon = thElement.querySelector('.smack-easyinv-edit-column');
                    if (existingIcon) {
                        if (getComputedStyle(existingIcon).display === 'none') {
                            existingIcon.style.display = 'flex';
                        }
                    } else {
                        var iconSpan = document.createElement('span');
                        iconSpan.className = 'dashicons dashicons-edit smack-easyinv-edit-column';
                        thElement.appendChild(iconSpan);
                    }
                }
            }
        }
    }
    function showPopover(cell, colClass) {
        var productId = cell.parentElement.id.replace('post-', '');
        colClass = colClass || Array.from(cell.classList).find(function (cls) {
            return fieldsWithPopover[cls];
        });
        var config = fieldsWithPopover[colClass];

        var popover = document.createElement("div");
        popover.id = "smack-easyinv-popover";

        // Get the current values
        var primaryValue = cell.textContent.trim();
        if (config.type === "number") {
            primaryValue = isNaN(parseFloat(primaryValue)) ? "" : parseFloat(primaryValue);
        }
        var secondaryValue = cell.getAttribute("data-secondary") || "";
        var secondaryFromValue = cell.getAttribute("data-dateFrom") || "";
        var secondaryToValue = cell.getAttribute("data-dateTo") || "";

        // Create form HTML
        var formHTML = `
            <form id="smack-easyinv-popover-form" style="display: flex; flex-direction: column;margin:0;gap:4px;" data-productId="${productId}">
            ${colClass === "regular_price"
                ? `<input type="number" id="smack-easyinv-popover-primary"  
                    value="${primaryValue}" min="0" 
                    style="padding: 4px 8px; font-size: 14px;height: 32px;" 
                    oninput="this.value = this.value.replace(/[^0-9.]/g, '');" />`
                : colClass === "sold_individually"
                    ? `<select id="smack-easyinv-popover-primary" style="padding: 4px 8px; font-size: 14px;height: 32px;">
                        <option value="yes" ${primaryValue === "yes" ? "selected" : ""}>Yes</option>
                        <option value="no" ${primaryValue === "no" ? "selected" : ""}>No</option>
                       </select>`
                    : `<input type="${config.type}" id="smack-easyinv-popover-primary"  
                        value="${primaryValue}" min="0" 
                        style="padding: 4px 8px; font-size: 14px;height: 32px;" />`}
                ${config.secondary === "date2"
                ? ` <div style="display:flex;flex-direction:column;">
                            <label>From</label>
                            <input type="date" id="smack-easyinv-popover-secondary-from" value="${secondaryFromValue}" style="padding: 4px 8px; font-size: 14px;height: 32px;" />
                            <label>To</label>
                            <input type="date" id="smack-easyinv-popover-secondary-to" value="${secondaryToValue}" style="padding: 4px 8px; font-size: 14px;height: 32px;" />
                        </div>`
                : config.secondary
                    ? `     
                        <input type="${config.secondary}" value="${secondaryValue}" min="0" id="smack-easyinv-popover-secondary" style="padding: 4px 8px; font-size: 14px;height: 32px;" />
                    `: ''}
                <div style="display:flex; justify-content: space-between;padding-top:4px;">
                    <small id="smack-easyinv-popover-rollback"><span class="dashicons dashicons-image-rotate" style="color:#666;scale:0.7;"></span></small>
                    <div>
                        <small id="smack-easyinv-popover-cancel" style="color: red;padding: 2px 4px;">Cancel</small>
                        <small id="smack-easyinv-popover-set" style="color:#2271b1;padding: 2px 6px;">Set</small>
                    </div>
                </div>
            </form>`;

        popover.innerHTML = formHTML;

        if (!cell.querySelector("#" + popover.id)) {
            cell.appendChild(popover);
            popover.style.display = "flex";

            const formElement = popover.querySelector("#smack-easyinv-popover-form");
            const productId = formElement?.getAttribute("data-productId");
            const primaryInput = popover.querySelector("#smack-easyinv-popover-primary");
            const secondaryInput = popover.querySelector("#smack-easyinv-popover-secondary");
            const secondaryFromInput = popover.querySelector("#smack-easyinv-popover-secondary-from");
            const secondaryToInput = popover.querySelector("#smack-easyinv-popover-secondary-to");

            // Set Button
            const setButton = popover.querySelector("#smack-easyinv-popover-set");
            setButton.addEventListener("click", async function () {
                setButton.innerHTML = '<span class="spinner is-active"></span>';
                setButton.disabled = true;

                const requestData = {
                    productId: productId,
                    ...(colClass ? { colClass: colClass } : {}),
                    primaryValue: primaryInput?.value,
                    secondaryValue: secondaryInput?.value || null,
                    secondaryFromValue: secondaryFromInput?.value || null,
                    secondaryToValue: secondaryToInput?.value || null,
                };

                try {
                    const response = await updatePostData("updatepost", requestData);
                    if (response.success) {
                        if (response.data.primaryValue) {
                            cell.textContent = response.data.primaryValue;

                        }
                        setTimeout(() => {
                            if (popover.parentNode) {
                                popover.parentNode.removeChild(popover);
                            }
                        }, 300);
                    }
                } catch (error) {
                    console.error("Error processing cell:", error);
                } finally {
                    setButton.innerHTML = 'Set';
                    setButton.disabled = false;
                }
            });

            // Cancel Button
            const cancelButton = popover.querySelector("#smack-easyinv-popover-cancel");
            cancelButton.addEventListener("click", function (event) {
                event.stopPropagation();
                setTimeout(() => {
                    if (popover.parentNode) {
                        popover.parentNode.removeChild(popover);
                    }
                }, 300);
            });

            // Rollback Button
            const rollbackButton = popover.querySelector("#smack-easyinv-popover-rollback");
            rollbackButton.addEventListener("click", async function (event) {
                event.stopPropagation();
                const dashicons = rollbackButton.querySelector('.dashicons');
                dashicons.style.display = 'none';

                const spinner = document.createElement("span");
                spinner.className = "spinner is-active";
                rollbackButton.appendChild(spinner);

                const requestData = {
                    productId: productId,
                    colClass: colClass,
                };

                try {
                    const response = await updatePostData("rollback", requestData);
                    if (response.success) {
                        if (primaryInput && response.data.primaryValue) {
                            primaryInput.value = response.data.primaryValue;
                        }
                        if (secondaryInput && response.data.secondaryValue) {
                            secondaryInput.value = response.data.secondaryValue;
                        }
                        if (secondaryFromInput && response.data.secondaryFromValue) {
                            secondaryFromInput.value = response.data.secondaryFromValue;
                        }
                        if (secondaryToInput && response.data.secondaryToValue) {
                            secondaryToInput.value = response.secondaryToValue;
                        }

                        const requestDataForUpdatePost = {
                            productId: productId,
                            primaryValue: primaryInput?.value,
                            secondaryValue: secondaryInput?.value || null,
                            secondaryFromValue: secondaryFromInput?.value || null,
                            secondaryToValue: secondaryToInput?.value || null,
                        };

                        try {
                            const updateResponse = await updatePostData("updatepost", requestDataForUpdatePost);
                            console.log("Processed response after rollback:", updateResponse);
                        } catch (updateError) {
                            console.error("Error during update post:", updateError);
                        } finally {
                            spinner.remove();
                            dashicons.style.display = "flex";
                        }
                    }
                } catch (error) {
                    console.error("Error during rollback:", error);
                } finally {
                    spinner.remove();
                    dashicons.style.display = "flex";
                }
            });
        }
    }


    function closeAllPopovers() {
        var popovers = document.querySelectorAll("#smack-easyinv-popover");
        if (popovers) {
            popovers.forEach(function (popover) {
                popover.remove();
            });
        }
        var saveCancelAllBtns = document.querySelectorAll('.save-cancel-buttons');
        if (saveCancelAllBtns) {
            saveCancelAllBtns.forEach(function (button) {
                button.remove();
            });
        }
        addColEditIcons(fieldsWithPopover);
    }



    addColEditIcons(fieldsWithPopover);

    document.querySelectorAll(".table-view-list.posts td").forEach(function (cell) {
        cell.style.cursor = "pointer";
        cell.addEventListener("click", function (event) {
            var colClass = Array.from(cell.classList).find(function (cls) {
                return fieldsWithPopover[cls];
            });
            if (colClass && fieldsWithPopover[colClass]) {
                event.stopPropagation();
                showPopover(cell, colClass);
            }
        });
    });

    document.addEventListener("click", async function (event) {
        var target = event.target;

        if (
            !target.closest("#smack-easyinv-popover") &&
            target.id !== "smack-easyinv-popover-set" &&
            target.id !== "smack-easyinv-popover-cancel" &&
            !target.classList.contains("smack-easyinv-saveall-btn") &&
            !target.classList.contains("smack-easyinv-cancelall-btn") &&
            !target.classList.contains("easyinv-spinner-overlay")
        ) {
            closeAllPopovers();
        }

        if (target.classList.contains('smack-easyinv-edit-column')) {
            var columnHead = target.closest('th');
            if (columnHead) {
                var columnId = columnHead.id;
                if (fieldsWithPopover.hasOwnProperty(columnId)) {
                    var columnClass = "column-" + columnId;
                    var matchingCells = document.querySelectorAll("td." + columnClass);
                    matchingCells.forEach(function (cell) {
                        showPopover(cell, columnId);
                    });
                }

                document.querySelectorAll('.save-cancel-buttons').forEach(function (button) {
                    button.remove();
                });

                var saveCancelDiv = document.createElement('div');
                saveCancelDiv.className = 'save-cancel-buttons';
                saveCancelDiv.innerHTML =
                    '<small class="smack-easyinv-cancelall-btn" style="cursor:pointer;padding:2px 6px;color:red;">Cancel All</small>' +
                    '<small class="smack-easyinv-saveall-btn" style="cursor:pointer;padding:2px 6px;color: #0073aa;">Save All</small>';

                columnHead.appendChild(saveCancelDiv);
                var editIcon = columnHead.querySelector('.dashicons-edit');
                if (editIcon) {
                    editIcon.style.display = 'none';
                }
            }
        }

        if (target.classList.contains("smack-easyinv-saveall-btn")) {
            const overlay = document.createElement("div");
            overlay.className = "easyinv-spinner-overlay";
            overlay.innerHTML = `
                <div style="display:flex;align-items:center; background-color:#fff;padding:1rem;border-radius:4px;box-shadow:0px 2px 24px #ddd;">
                    <span class='spinner is-active easyinv-spinner' style='float:left;margin:0;'></span> &nbsp; Wait few seconds...
                    <small class='smack-easyinv-cancelall-btn button' style='margin-left:2rem;'>Cancel Update</small>
                </div>`;

            document.body.appendChild(overlay);

            const columnSelected = target.closest("th");
            const columnId = columnSelected.id;
            const columnClass = "column-" + columnId;
            const matchingCells = document.querySelectorAll(`td.${columnClass}`);

            var saveCancelAllBtns = columnSelected.querySelector('.save-cancel-buttons');
            var editAllBtn = columnSelected.querySelector('.smack-easyinv-edit-column');

            for (const cell of matchingCells) {
                const popover = cell.querySelector("#smack-easyinv-popover");
                if (popover) {
                    const primaryInput = popover.querySelector("#smack-easyinv-popover-primary");
                    const productId = popover.querySelector("#smack-easyinv-popover-form")?.getAttribute("data-productId");
                    const secondaryInput = popover.querySelector("#smack-easyinv-popover-secondary");
                    const secondaryFromInput = popover.querySelector("#smack-easyinv-popover-secondary-from");
                    const secondaryToInput = popover.querySelector("#smack-easyinv-popover-secondary-to");

                    const setButton = popover.querySelector("#smack-easyinv-popover-set");
                    setButton.innerHTML = '<span class="spinner is-active"></span>';
                    setButton.disabled = true;

                    const requestData = {
                        productId: productId,
                        colClass: columnId,
                        primaryValue: primaryInput?.value,
                        secondaryValue: secondaryInput?.value || null,
                        secondaryFromValue: secondaryFromInput?.value || null,
                        secondaryToValue: secondaryToInput?.value || null,
                    };

                    try {
                        const formData = new FormData();
                        formData.append('action', 'updatepost');
                        formData.append('nonce', smackcoders_eism_admin_ajax.nonce);
                        formData.append('data', JSON.stringify(requestData));
                     //   console.log("formData", formData);
                        $.ajax({
                            url: smackcoders_eism_admin_ajax.ajax_url,
                            type: 'POST',
                            processData: false,
                            contentType: false,
                            data: formData,
                            success: function (response) {

                               if (response.success && response.data.primaryValue && popover && popover.parentNode) {
                                   popover.parentNode.removeChild(popover);
                                    cell.textContent = response.data.primaryValue;
                                }
                                else if(response.success && response.data.primaryValue ){
                                    cell.textContent = response.data.primaryValue;
                                }

                            },
                            error: function (xhr, status, error) {
                                console.error(`Error occurred while bulk updatepost: ${error}`);
                            }
                        });

                    } catch (error) {
                        console.error("Error processing cell:", error);
                    } finally {
                        setTimeout(() => {
                            popover.parentNode.removeChild(popover);
                            setButton.innerHTML = 'Set';
                            setButton.disabled = false;
                        }, 500);
                    }
                }
                await new Promise(resolve => setTimeout(resolve, 1500));
            }
            if (saveCancelAllBtns && editAllBtn) {
                saveCancelAllBtns.remove();
                editAllBtn.style.display = 'flex';
                document.body.removeChild(overlay);
            }
        }

        if (target.classList.contains("smack-easyinv-cancelall-btn")) {

            const columnSelected = target.closest("th");
            const columnId = columnSelected.id;
            const columnClass = "column-" + columnId;
            const matchingCells = document.querySelectorAll(`td.${columnClass}`);
            for (const cell of matchingCells) {
                const popover = cell.querySelector("#smack-easyinv-popover");
                if (popover) {
                    popover.parentNode.removeChild(popover);
                }
            }
            const overlay = document.querySelector(".easyinv-spinner-overlay");
            if (overlay) document.removeChild(overlay);

            var saveCancelAllBtns = columnSelected.querySelector('.save-cancel-buttons');
            var editAllBtn = columnSelected.querySelector('.smack-easyinv-edit-column');

            if (saveCancelAllBtns && editAllBtn) {
                saveCancelAllBtns.remove();
                editAllBtn.style.display = 'flex';
            }
        }
    });


    const tableContainer = document.querySelector('.wp-list-table');
    const columns = document.querySelectorAll('.column-is_in_stock');

    function checkStickyPosition() {
        const scrollLeft = tableContainer.scrollLeft;
        columns.forEach(column => {
            scrollLeft >= 206
                ? column.classList.add('sticky-left')
                : column.classList.remove('sticky-left');
        });
    }

    tableContainer.addEventListener('scroll', checkStickyPosition);
});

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
                if (response) {
                    resolve(response);
                } else {
                    resolve({ success: false, message: `Error occurred while ${action} response failed` });
                }
            },
            error: function (xhr, status, error) {
                resolve({ success: false, message: `Error occurred while ${action}: ${error}` });
            }
        });
    });
}