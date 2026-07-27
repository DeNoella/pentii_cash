/**
 * Pentti Business Management System — JS Utilities
 */

document.addEventListener('DOMContentLoaded', function () {

    // ----- Sidebar Toggle -----
    const sidebar = document.getElementById('sidebar');
    const mainContent = document.getElementById('main-content');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarClose = document.getElementById('sidebarClose');

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function () {
            if (window.innerWidth < 992) {
                sidebar.classList.toggle('show');
                toggleOverlay();
            } else {
                sidebar.classList.toggle('collapsed');
                mainContent.classList.toggle('expanded');
            }
        });
    }

    if (sidebarClose) {
        sidebarClose.addEventListener('click', function () {
            sidebar.classList.remove('show');
            removeOverlay();
        });
    }

    function toggleOverlay() {
        let overlay = document.querySelector('.sidebar-overlay');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.className = 'sidebar-overlay';
            document.body.appendChild(overlay);
            overlay.addEventListener('click', function () {
                sidebar.classList.remove('show');
                removeOverlay();
            });
        }
        overlay.classList.toggle('show');
    }

    function removeOverlay() {
        const overlay = document.querySelector('.sidebar-overlay');
        if (overlay) overlay.classList.remove('show');
    }

    // ----- Submenu Toggles -----
    document.querySelectorAll('.submenu-toggle').forEach(function (toggle) {
        toggle.addEventListener('click', function (e) {
            e.preventDefault();
            const parent = this.parentElement;
            const submenu = parent.querySelector('.submenu');
            parent.classList.toggle('open');
            submenu.classList.toggle('show');
        });
    });

    // ----- Delete Confirmations -----
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(this.dataset.confirm || 'Are you sure you want to delete this item?')) {
                e.preventDefault();
            }
        });
    });

    // ----- Auto-dismiss alerts -----
    document.querySelectorAll('.alert-dismissible').forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            bsAlert.close();
        }, 4000);
    });

    // ----- Dynamic Line Items -----
    window.addLineItem = function (tableId) {
        const tbody = document.querySelector('#' + tableId + ' tbody');
        if (!tbody) return;
        const rowCount = tbody.querySelectorAll('tr').length;
        const idx = rowCount;
        const tr = document.createElement('tr');

        const descCell = createCell('input', { type: 'text', name: 'items[' + idx + '][description]', className: 'form-control', required: true });
        const qtyCell = createCell('input', { type: 'number', name: 'items[' + idx + '][qty]', className: 'form-control item-qty', value: '1', min: '0.01', step: '0.01', required: true });
        const unitCell = createCell('input', { type: 'text', name: 'items[' + idx + '][unit]', className: 'form-control', value: 'piece' });
        const priceCell = createCell('input', { type: 'number', name: 'items[' + idx + '][unit_price]', className: 'form-control item-price', value: '0', min: '0', step: '1', required: true });
        const totalCell = createCell('input', { type: 'number', name: 'items[' + idx + '][total]', className: 'form-control item-total', value: '0', readOnly: true });

        var removeCell = document.createElement('td');
        var removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'btn btn-sm btn-outline-danger remove-row';
        removeBtn.addEventListener('click', function() { removeLineItem(this); });
        var removeIcon = document.createElement('i');
        removeIcon.className = 'bi bi-trash';
        removeBtn.appendChild(removeIcon);
        removeCell.appendChild(removeBtn);

        tr.appendChild(descCell);
        tr.appendChild(qtyCell);
        tr.appendChild(unitCell);
        tr.appendChild(priceCell);
        tr.appendChild(totalCell);
        tr.appendChild(removeCell);

        tbody.appendChild(tr);
        bindLineCalc(tr);
    };

    function createCell(tag, attrs) {
        var td = document.createElement('td');
        var el = document.createElement(tag);
        for (var key in attrs) {
            if (key === 'className') el.className = attrs[key];
            else if (key === 'required') el.required = attrs[key];
            else if (key === 'readOnly') el.readOnly = attrs[key];
            else el.setAttribute(key, attrs[key]);
        }
        td.appendChild(el);
        return td;
    }

    window.removeLineItem = function (btn) {
        const tr = btn.closest('tr');
        const tbody = tr.parentElement;
        if (tbody.querySelectorAll('tr').length > 1) {
            tr.remove();
            recalcTotals();
        }
    };

    // Bind line item calculations
    function bindLineCalc(tr) {
        const qtyInput = tr.querySelector('.item-qty');
        const priceInput = tr.querySelector('.item-price');
        if (qtyInput) qtyInput.addEventListener('input', function () { calcLineTotal(tr); });
        if (priceInput) priceInput.addEventListener('input', function () { calcLineTotal(tr); });
    }

    function calcLineTotal(tr) {
        const qty = parseFloat(tr.querySelector('.item-qty')?.value) || 0;
        const price = parseFloat(tr.querySelector('.item-price')?.value) || 0;
        const totalField = tr.querySelector('.item-total');
        if (totalField) totalField.value = Math.round(qty * price);
        recalcTotals();
    }

    function recalcTotals() {
        let subtotal = 0;
        document.querySelectorAll('.item-total').forEach(function (el) {
            subtotal += parseFloat(el.value) || 0;
        });

        const subtotalField = document.getElementById('subtotal');
        const taxRateField = document.getElementById('tax_rate');
        const taxAmountField = document.getElementById('tax_amount');
        const discountField = document.getElementById('discount');
        const totalField = document.getElementById('grand_total');

        if (subtotalField) subtotalField.value = Math.round(subtotal);

        const taxRate = parseFloat(taxRateField?.value) || 0;
        const taxAmount = Math.round(subtotal * taxRate / 100);
        if (taxAmountField) taxAmountField.value = taxAmount;

        const discount = parseFloat(discountField?.value) || 0;
        const grandTotal = subtotal + taxAmount - discount;
        if (totalField) totalField.value = Math.round(grandTotal);
    }

    // Bind existing line items
    document.querySelectorAll('.line-items-table tbody tr').forEach(function (tr) {
        bindLineCalc(tr);
    });

    // Tax rate change
    const taxRateField = document.getElementById('tax_rate');
    if (taxRateField) {
        taxRateField.addEventListener('input', recalcTotals);
    }

    // VAT toggle
    const vatToggle = document.getElementById('vat_toggle');
    if (vatToggle) {
        vatToggle.addEventListener('change', function () {
            const taxField = document.getElementById('tax_rate');
            if (taxField) {
                taxField.value = this.checked ? '18' : '0';
                recalcTotals();
            }
        });
    }

    // Discount change
    const discountField = document.getElementById('discount');
    if (discountField) {
        discountField.addEventListener('input', recalcTotals);
    }

    // ----- Print Trigger -----
    if (new URLSearchParams(window.location.search).get('auto_print') === '1') {
        setTimeout(function () { window.print(); }, 500);
    }

    // ----- Search Filter -----
    const searchInput = document.getElementById('tableSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const term = this.value.toLowerCase();
            const tbody = document.querySelector('.data-table tbody');
            if (!tbody) return;
            tbody.querySelectorAll('tr').forEach(function (tr) {
                const text = tr.textContent.toLowerCase();
                tr.style.display = text.includes(term) ? '' : 'none';
            });
        });
    }

    // ----- Format RWF display -----
    window.formatRWF = function (amount) {
        return 'RWF ' + Math.round(amount).toLocaleString('en-US');
    };

    // Initial calculation
    recalcTotals();
});
