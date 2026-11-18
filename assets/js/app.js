/**
 * Project: HR & Payroll Management Portal (PeopleHub)
 * Client-Side JavaScript Engine (ES6+ Vanilla JS)
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Auto dismiss alerts after 6 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        const closeBtn = alert.querySelector('.alert-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                alert.style.display = 'none';
            });
        }
        setTimeout(() => {
            alert.style.transition = 'opacity 0.4s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.style.display = 'none', 400);
        }, 6000);
    });

    // 2. Modal Handler Setup
    document.querySelectorAll('[data-modal-target]').forEach(trigger => {
        trigger.addEventListener('click', (e) => {
            e.preventDefault();
            const targetId = trigger.getAttribute('data-modal-target');
            openModal(targetId);
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach(button => {
        button.addEventListener('click', (e) => {
            e.preventDefault();
            const modal = button.closest('.modal-overlay');
            if (modal) {
                closeModal(modal.id);
            }
        });
    });

    // Close modal on background click
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                closeModal(overlay.id);
            }
        });
    });

    // Close modal on ESC key
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay.active').forEach(modal => {
                closeModal(modal.id);
            });
        }
    });

    // 3. Live Digital Clock (if present)
    const clockEl = document.getElementById('liveDigitalClock');
    if (clockEl) {
        const updateClock = () => {
            const now = new Date();
            const timeStr = now.toLocaleTimeString('en-US', { hour12: true });
            clockEl.textContent = timeStr;
        };
        updateClock();
        setInterval(updateClock, 1000);
    }

    // 4. Client-side Instant Table Search & Filter
    initTableFilters();
});

/**
 * Open Modal by ID
 */
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    }
}

/**
 * Close Modal by ID
 */
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }
}

/**
 * Setup table search and filters
 */
function initTableFilters() {
    const searchInputs = document.querySelectorAll('.table-search-input');
    searchInputs.forEach(input => {
        const tableId = input.getAttribute('data-table');
        const table = document.getElementById(tableId);
        if (!table) return;

        input.addEventListener('input', () => {
            filterTableRows(table, input.value.toLowerCase().trim());
        });
    });

    // Select Dropdown Filters
    const selectFilters = document.querySelectorAll('.table-select-filter');
    selectFilters.forEach(select => {
        const tableId = select.getAttribute('data-table');
        const colIndex = parseInt(select.getAttribute('data-col-index'), 10);
        const table = document.getElementById(tableId);
        if (!table || isNaN(colIndex)) return;

        select.addEventListener('change', () => {
            const val = select.value.toLowerCase().trim();
            const tbody = table.querySelector('tbody');
            if (!tbody) return;

            const rows = tbody.querySelectorAll('tr');
            rows.forEach(row => {
                if (row.classList.contains('data-table-empty')) return;
                const cell = row.children[colIndex];
                if (!cell) return;

                const text = cell.textContent.toLowerCase().trim();
                if (val === '' || text.includes(val)) {
                    row.dataset.filterHidden = 'false';
                } else {
                    row.dataset.filterHidden = 'true';
                }
                updateRowVisibility(row);
            });
        });
    });
}

function filterTableRows(table, query) {
    const tbody = table.querySelector('tbody');
    if (!tbody) return;

    const rows = tbody.querySelectorAll('tr');
    let visibleCount = 0;

    rows.forEach(row => {
        if (row.classList.contains('data-table-empty')) return;
        const text = row.textContent.toLowerCase();
        if (text.includes(query)) {
            row.dataset.searchHidden = 'false';
            visibleCount++;
        } else {
            row.dataset.searchHidden = 'true';
        }
        updateRowVisibility(row);
    });

    let emptyRow = tbody.querySelector('.data-table-empty');
    if (visibleCount === 0) {
        if (!emptyRow) {
            emptyRow = document.createElement('tr');
            emptyRow.className = 'data-table-empty';
            emptyRow.innerHTML = `<td colspan="100%" class="text-center py-4 text-muted">No matching records found.</td>`;
            tbody.appendChild(emptyRow);
        }
        emptyRow.style.display = '';
    } else if (emptyRow) {
        emptyRow.style.display = 'none';
    }
}

function updateRowVisibility(row) {
    const isSearchHidden = row.dataset.searchHidden === 'true';
    const isFilterHidden = row.dataset.filterHidden === 'true';
    if (isSearchHidden || isFilterHidden) {
        row.style.display = 'none';
    } else {
        row.style.display = '';
    }
}

/**
 * Confirmation dialog helper
 */
function confirmAction(message) {
    return confirm(message || 'Are you sure you want to proceed with this action?');
}

/**
 * Print Current Page / Payslip
 */
function printDocument() {
    window.print();
}

/**
 * Pre-populate Employee Edit Modal
 */
function populateEditEmployeeModal(emp) {
    document.getElementById('edit_emp_id').value = emp.EmpID;
    document.getElementById('edit_fullname').value = emp.FullName;
    document.getElementById('edit_email').value = emp.Email;
    document.getElementById('edit_phone').value = emp.Phone || '';
    document.getElementById('edit_dept_id').value = emp.DeptID;
    document.getElementById('edit_job_title').value = emp.JobTitle;
    document.getElementById('edit_base_salary').value = emp.BaseSalary;
    document.getElementById('edit_leave_balance').value = emp.LeaveBalance;
    document.getElementById('edit_status').value = emp.Status;

    openModal('editEmployeeModal');
}
