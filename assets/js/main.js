/* ============================================================
   Grand Horizon Hotel – Main JavaScript
   ============================================================ */

'use strict';

// ---- Date picker minimum enforcement ----
document.addEventListener('DOMContentLoaded', function () {
    const today = new Date().toISOString().split('T')[0];

    const checkinEl  = document.getElementById('check_in');
    const checkoutEl = document.getElementById('check_out');

    if (checkinEl) {
        checkinEl.min = today;
        checkinEl.value = checkinEl.value || today;
        checkinEl.addEventListener('change', function () {
            if (checkoutEl) {
                const nextDay = new Date(this.value);
                nextDay.setDate(nextDay.getDate() + 1);
                checkoutEl.min = nextDay.toISOString().split('T')[0];
                if (checkoutEl.value && checkoutEl.value <= this.value) {
                    checkoutEl.value = nextDay.toISOString().split('T')[0];
                }
                updateNightCount();
            }
        });
    }

    if (checkoutEl) {
        checkoutEl.addEventListener('change', updateNightCount);
    }

    function updateNightCount() {
        if (!checkinEl || !checkoutEl) return;
        const d1 = new Date(checkinEl.value);
        const d2 = new Date(checkoutEl.value);
        if (d2 > d1) {
            const nights = Math.round((d2 - d1) / (1000 * 60 * 60 * 24));
            const el = document.getElementById('nights-display');
            if (el) el.textContent = nights + (nights === 1 ? ' Night' : ' Nights');

            // Update total if price is known
            const priceEl = document.getElementById('price-per-night');
            const totalEl = document.getElementById('booking-total');
            if (priceEl && totalEl) {
                const price   = parseFloat(priceEl.dataset.price);
                const tax     = parseFloat(priceEl.dataset.tax || 0.12);
                const sub     = price * nights;
                const taxAmt  = sub * tax;
                const total   = sub + taxAmt;

                document.getElementById('sub-total')  && (document.getElementById('sub-total').textContent  = '$' + sub.toFixed(2));
                document.getElementById('tax-amount') && (document.getElementById('tax-amount').textContent = '$' + taxAmt.toFixed(2));
                totalEl.textContent = '$' + total.toFixed(2);
            }
        }
    }

    // ---- Animate elements on scroll ----
    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in-up');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });

    document.querySelectorAll('.animate-on-scroll').forEach(function (el) {
        observer.observe(el);
    });

    // ---- Form validation ----
    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // ---- Confirm dialogs ----
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(this.dataset.confirm)) e.preventDefault();
        });
    });

    // ---- Auto-dismiss alerts ----
    setTimeout(function () {
        document.querySelectorAll('.alert:not(.alert-permanent)').forEach(function (alert) {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            bsAlert.close();
        });
    }, 5000);
});

// ---- AJAX helper ----
async function apiPost(url, data) {
    const response = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data),
    });
    return response.json();
}
