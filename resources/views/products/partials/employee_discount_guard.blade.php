<script>
(function () {
    window.employeeDiscountApprovalReady = false;

    function numeric(value) {
        const parsed = parseFloat(String(value || '').replace(/,/g, ''));
        return Number.isFinite(parsed) ? parsed : 0;
    }

    function discountAmount(value, mode, base) {
        const raw = String(value || '').trim();
        const amount = numeric(raw.replace('%', ''));
        if (raw.includes('%') || ['percent', 'percentage', '%'].includes(String(mode || '').toLowerCase())) {
            return base * amount / 100;
        }
        return amount;
    }

    window.employeeDiscountAmount = discountAmount;

    function actualDiscountRate() {
        const vatField = document.getElementById('employee_discount_vat_rate');
        const vat = numeric(vatField && vatField.value);
        let gross = 0;
        let discount = 0;
        let maxLineRate = 0;

        document.querySelectorAll('#productsTableBody tr').forEach(function (row) {
            const price = numeric(row.querySelector('.product-price')?.value);
            const quantity = numeric(row.querySelector('.product-quentity')?.value);
            const base = Math.max(0, price * quantity);
            const field = row.querySelector('.product-discound');
            const modeField = row.querySelector('[name*="discount_type"], .discount-type');
            const lineDiscount = discountAmount(field?.value, modeField?.value, base);
            gross += base;
            discount += lineDiscount;
            if (base > 0) maxLineRate = Math.max(maxLineRate, lineDiscount / base * 100);
            else if (lineDiscount > 0) maxLineRate = 100;
        });

        const invoiceField = document.getElementById('discound_on_invoice');
        const invoiceType = document.getElementById('invoice_discount_type')?.value;
        const invoiceRaw = String(invoiceField?.value || '').trim();
        const invoiceIsPercent = invoiceRaw.includes('%') || ['percent', 'percentage', '%'].includes(String(invoiceType || '').toLowerCase());
        let invoiceDiscount = discountAmount(invoiceRaw, invoiceType, gross);
        if (!invoiceIsPercent) invoiceDiscount /= (1 + Math.max(0, vat));
        discount += invoiceDiscount;

        return gross > 0 ? Math.max(maxLineRate, discount / gross * 100) : (discount > 0 ? 100 : 0);
    }

    window.clearEmployeeDiscountApprovalFields = function (form) {
        form.querySelector('[name="manager_approval_email"]').value = '';
        form.querySelector('[name="manager_approval_password"]').value = '';
    };

    window.requestEmployeeDiscountApprovalCredentials = function () {
        return Swal.fire({
            icon: 'warning',
            title: 'موافقة المدير مطلوبة',
            html: '<div class="text-right"><label for="discount-manager-email">بريد المدير</label><input id="discount-manager-email" class="swal2-input" type="email" autocomplete="username"><label for="discount-manager-password">كلمة مرور المدير</label><input id="discount-manager-password" class="swal2-input" type="password" autocomplete="current-password"></div>',
            showCancelButton: true,
            confirmButtonText: 'اعتماد ومتابعة',
            cancelButtonText: 'إلغاء',
            preConfirm: function () {
                const email = document.getElementById('discount-manager-email').value.trim();
                const password = document.getElementById('discount-manager-password').value;
                if (!email || !password) {
                    Swal.showValidationMessage('أدخل بريد المدير وكلمة المرور لإتمام الاعتماد.');
                    return false;
                }
                return { email: email, password: password };
            }
        }).then(function (result) {
            return result.isConfirmed ? result.value : null;
        });
    };

    window.guardEmployeeDiscountSubmission = function (form) {
        if (window.employeeDiscountApprovalReady) {
            window.employeeDiscountApprovalReady = false;
            return true;
        }

        const rate = actualDiscountRate();
        const maxRate = numeric(document.getElementById('employee_discount_limit')?.value);
        const thresholdInput = document.getElementById('employee_discount_approval_threshold')?.value;
        const threshold = thresholdInput === '' ? null : numeric(thresholdInput);

        if (rate > maxRate + 0.0001) {
            Swal.fire({
                icon: 'error',
                title: 'تجاوز حد الخصم المسموح',
                text: `نسبة الخصم الفعلية ${rate.toFixed(2)}%، والحد الأقصى لك ${maxRate.toFixed(2)}%.`,
                confirmButtonText: 'موافق'
            });
            return false;
        }

        if (threshold !== null && rate > threshold + 0.0001) {
            window.requestEmployeeDiscountApprovalCredentials().then(function (credentials) {
                if (!credentials) return;
                form.querySelector('[name="manager_approval_email"]').value = credentials.email;
                form.querySelector('[name="manager_approval_password"]').value = credentials.password;
                window.employeeDiscountApprovalReady = true;
                $(form).trigger('submit');
            });
            return false;
        }

        return true;
    };
})();
</script>
