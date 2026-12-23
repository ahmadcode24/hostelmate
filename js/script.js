/**
 * HostelMate - Client-Side Interactivity (Vanilla ES6 JavaScript)
 *
 * Features:
 *   1. Live table search filtering (instant, zero page reload)
 *   2. Status filter pills (works together with live search)
 *   3. Client-side form validation with inline feedback
 *   4. Delete / destructive action confirmation
 *   5. Auto-fill hostel fee when picking a student in Mess & Fees
 *   6. Dismissible flash alert banners
 */

document.addEventListener('DOMContentLoaded', () => {
    initTableSearchAndFilters();
    initFormValidation();
    initConfirmDialogs();
    initFeeAutoFill();
    initAlerts();
});

/**
 * 1 & 2. Live Table Search + Optional Status Filter Pills
 *
 * Usage in HTML:
 *   <input class="search-input" data-search-target="#roomsTable">
 *   <button class="filter-pill" data-filter-target="#complaintsTable" data-filter-value="Pending">
 *   <tr data-status="Pending">...</tr>
 */
function initTableSearchAndFilters() {
    const searchInputs = document.querySelectorAll('[data-search-target]');
    const filterPills = document.querySelectorAll('[data-filter-target]');

    // Keep track of the active status filter per table selector
    const activeFilters = {};

    function applyTableFilters(tableSelector) {
        const table = document.querySelector(tableSelector);
        if (!table || !table.tBodies.length) return;

        const tbody = table.tBodies[0];
        const rows = Array.from(tbody.querySelectorAll('tr:not(.no-results-row)'));
        const searchInput = document.querySelector(`[data-search-target="${tableSelector}"]`);
        const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
        const statusFilter = (activeFilters[tableSelector] || 'all').toLowerCase();

        let visibleCount = 0;

        rows.forEach((row) => {
            // Skip server-rendered empty-state row if present
            if (row.classList.contains('server-empty-row')) return;

            const rowText = row.textContent.toLowerCase();
            const rowStatus = (row.getAttribute('data-status') || '').toLowerCase();

            const matchesSearch = !query || rowText.includes(query);
            const matchesStatus = statusFilter === 'all' || rowStatus === statusFilter;

            if (matchesSearch && matchesStatus) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        // Show or hide a dynamic "No matching records" row
        let noResultsRow = tbody.querySelector('.no-results-row');
        const hasDataRows = rows.some((r) => !r.classList.contains('server-empty-row'));

        if (hasDataRows && visibleCount === 0) {
            if (!noResultsRow) {
                const colCount = table.tHead ? table.tHead.rows[0].cells.length : 1;
                noResultsRow = document.createElement('tr');
                noResultsRow.className = 'no-results-row';
                noResultsRow.innerHTML = `<td colspan="${colCount}" class="empty-state">No matching records found.</td>`;
                tbody.appendChild(noResultsRow);
            }
            noResultsRow.style.display = '';
        } else if (noResultsRow) {
            noResultsRow.style.display = 'none';
        }
    }

    searchInputs.forEach((input) => {
        const target = input.getAttribute('data-search-target');
        input.addEventListener('input', () => applyTableFilters(target));
    });

    filterPills.forEach((pill) => {
        pill.addEventListener('click', () => {
            const target = pill.getAttribute('data-filter-target');
            const value = pill.getAttribute('data-filter-value') || 'all';

            // Update active button state within the same pill group
            document
                .querySelectorAll(`[data-filter-target="${target}"]`)
                .forEach((btn) => btn.classList.remove('active'));
            pill.classList.add('active');

            activeFilters[target] = value;
            applyTableFilters(target);
        });
    });
}

/**
 * 3. Client-Side Form Validation
 *
 * Add `data-validate="true"` to any <form> to check required fields,
 * email format, and positive numbers before submitting.
 */
function initFormValidation() {
    const forms = document.querySelectorAll('form[data-validate="true"]');

    forms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            let isValid = true;

            // Remove previous error messages
            form.querySelectorAll('.field-error').forEach((el) => el.remove());
            form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));

            const fields = form.querySelectorAll('input, select, textarea');

            fields.forEach((field) => {
                if (field.disabled || field.type === 'hidden') return;

                const value = field.value.trim();
                let errorMessage = '';

                if (field.hasAttribute('required') && value === '') {
                    errorMessage = 'This field is required.';
                } else if (field.type === 'email' && value !== '') {
                    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailPattern.test(value)) {
                        errorMessage = 'Please enter a valid email address.';
                    }
                } else if (field.type === 'number' && value !== '') {
                    const num = parseFloat(value);
                    const min = field.hasAttribute('min') ? parseFloat(field.getAttribute('min')) : null;
                    if (Number.isNaN(num) || (min !== null && num < min)) {
                        errorMessage = min !== null
                            ? `Value must be at least ${min}.`
                            : 'Please enter a valid number.';
                    }
                }

                if (errorMessage) {
                    isValid = false;
                    field.classList.add('is-invalid');
                    const errSpan = document.createElement('span');
                    errSpan.className = 'field-error';
                    errSpan.textContent = errorMessage;
                    field.insertAdjacentElement('afterend', errSpan);
                }
            });

            if (!isValid) {
                event.preventDefault();
                const firstInvalid = form.querySelector('.is-invalid');
                if (firstInvalid) firstInvalid.focus();
            }
        });
    });
}

/**
 * 4. Delete Confirmation Prompts
 *
 * Add `data-confirm="Are you sure?"` to any form or link.
 */
function initConfirmDialogs() {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const msg = form.getAttribute('data-confirm') || 'Are you sure you want to delete this record?';
            if (!window.confirm(msg)) {
                event.preventDefault();
            }
        });
    });
}

/**
 * 5. Auto-fill Hostel Fee when selecting a student on mess.php
 *
 * Reads `data-rent` from the chosen <option> and updates the hostel fee input
 * (only when creating a new fee record, so editing an existing fee is not overwritten).
 */
function initFeeAutoFill() {
    const studentSelect = document.getElementById('feeStudentSelect');
    const hostelFeeInput = document.getElementById('hostelFeeInput');
    const messFeeInput = document.getElementById('messFeeInput');
    const totalPreview = document.getElementById('feeTotalPreview');

    if (!hostelFeeInput || !messFeeInput) return;

    function updateTotalPreview() {
        if (!totalPreview) return;
        const h = parseFloat(hostelFeeInput.value) || 0;
        const m = parseFloat(messFeeInput.value) || 0;
        totalPreview.textContent = (h + m).toFixed(2);
    }

    if (studentSelect && studentSelect.getAttribute('data-autofill') === 'true') {
        studentSelect.addEventListener('change', () => {
            const selected = studentSelect.options[studentSelect.selectedIndex];
            const rent = selected ? selected.getAttribute('data-rent') : '';
            if (rent !== null && rent !== '') {
                hostelFeeInput.value = parseFloat(rent).toFixed(2);
                updateTotalPreview();
            }
        });
    }

    hostelFeeInput.addEventListener('input', updateTotalPreview);
    messFeeInput.addEventListener('input', updateTotalPreview);
    updateTotalPreview();
}

/**
 * 6. Dismissible Flash Alerts
 */
function initAlerts() {
    document.querySelectorAll('.alert').forEach((alert) => {
        const closeBtn = alert.querySelector('.alert-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => alert.remove());
        }

        const delay = parseInt(alert.getAttribute('data-auto-dismiss'), 10);
        if (delay > 0) {
            setTimeout(() => {
                if (alert.parentNode) alert.remove();
            }, delay);
        }
    });
}
