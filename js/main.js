/**
 * ApexCare HMS shared client-side helpers.
 */

function showAlert(message, type = 'info') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.innerHTML = `<i class="fas fa-${getAlertIcon(type)}"></i> ${message}`;

    const container = document.querySelector('.page-content, .login-box');
    if (container) {
        container.insertBefore(alertDiv, container.firstChild);
        setTimeout(() => alertDiv.remove(), 5000);
    }
}

function getAlertIcon(type) {
    const icons = {
        success: 'check-circle',
        danger: 'exclamation-circle',
        warning: 'triangle-exclamation',
        info: 'circle-info'
    };

    return icons[type] || 'circle-info';
}

function confirmDelete(message = 'Are you sure you want to delete this item?') {
    return window.confirm(message);
}

function formatDate(dateString) {
    if (!dateString) return '-';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-GB', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

function formatTime(timeString) {
    if (!timeString) return '-';
    const [hours = '00', minutes = '00'] = timeString.split(':');
    const date = new Date();
    date.setHours(Number(hours), Number(minutes));
    return date.toLocaleTimeString('en-US', {
        hour: 'numeric',
        minute: '2-digit'
    });
}

function formatCurrency(amount) {
    return `₹${parseFloat(amount || 0).toFixed(2)}`;
}

function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function isValidPhone(phone) {
    return /^[\d\s()+-]{10,}$/.test(phone);
}

function validateField(field, rules) {
    const value = field.value.trim();
    let error = '';

    if (rules.required && !value) {
        error = 'This field is required.';
    } else if (rules.email && value && !isValidEmail(value)) {
        error = 'Enter a valid email address.';
    } else if (rules.phone && value && !isValidPhone(value)) {
        error = 'Enter a valid phone number.';
    } else if (rules.minLength && value.length < rules.minLength) {
        error = `Minimum ${rules.minLength} characters required.`;
    }

    const errorElement = field.parentElement.querySelector('.error-message');
    field.classList.toggle('error', Boolean(error));

    if (error) {
        if (errorElement) {
            errorElement.textContent = error;
        } else {
            const span = document.createElement('span');
            span.className = 'error-message';
            span.textContent = error;
            field.parentElement.appendChild(span);
        }
    } else if (errorElement) {
        errorElement.remove();
    }

    return !error;
}

function calculateBillTotal() {
    const fields = ['doctor_fee', 'medicine_cost', 'lab_cost', 'other_charges'];
    const total = fields.reduce((sum, fieldId) => {
        const value = parseFloat(document.getElementById(fieldId)?.value || 0);
        return sum + value;
    }, 0);

    const totalInput = document.getElementById('total_amount');
    const totalDisplay = document.getElementById('totalAmount');

    if (totalInput) {
        totalInput.value = total.toFixed(2);
    }

    if (totalDisplay) {
        totalDisplay.textContent = formatCurrency(total);
    }

    return total;
}

function filterSelectOptions(selectId, filterValue, optionAttr = 'data-patient') {
    const select = document.getElementById(selectId);
    if (!select) return;

    Array.from(select.options).forEach((option, index) => {
        if (index === 0) {
            option.hidden = false;
            return;
        }

        option.hidden = filterValue && option.getAttribute(optionAttr) !== String(filterValue);
    });

    if (select.selectedOptions[0]?.hidden) {
        select.value = '';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.delete-btn').forEach((button) => {
        button.addEventListener('click', (event) => {
            const message = button.getAttribute('data-message') || 'Are you sure you want to delete this item?';
            if (!confirmDelete(message)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('form').forEach((form) => {
        form.addEventListener('submit', () => {
            const submitButton = form.querySelector('button[type="submit"]');
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.dataset.originalLabel = submitButton.innerHTML;
                submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing';
            }
        });
    });

    document.querySelectorAll('.alert').forEach((alert) => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.25s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 250);
        }, 5000);
    });

    ['doctor_fee', 'medicine_cost', 'lab_cost', 'other_charges'].forEach((fieldId) => {
        const input = document.getElementById(fieldId);
        if (input) {
            input.addEventListener('input', calculateBillTotal);
        }
    });

    const patientSelect = document.getElementById('patient_id');
    const appointmentSelect = document.getElementById('appointment_id');

    if (patientSelect && appointmentSelect && appointmentSelect.hasAttribute('data-filter-by-patient')) {
        patientSelect.addEventListener('change', () => {
            filterSelectOptions('appointment_id', patientSelect.value);
        });
    }

    const doctorSelect = document.getElementById('doctor_id');
    if (doctorSelect && doctorSelect.hasAttribute('data-sync-fee')) {
        doctorSelect.addEventListener('change', () => {
            const selected = doctorSelect.selectedOptions[0];
            const fee = parseFloat(selected?.dataset.fee || 0);
            const feeInput = document.getElementById('doctor_fee');
            if (feeInput && !Number.isNaN(fee)) {
                feeInput.value = fee.toFixed(2);
                calculateBillTotal();
            }
        });
    }

    if (appointmentSelect && appointmentSelect.hasAttribute('data-sync-fee')) {
        appointmentSelect.addEventListener('change', () => {
            const selected = appointmentSelect.selectedOptions[0];
            const fee = parseFloat(selected?.dataset.fee || 0);
            const feeInput = document.getElementById('doctor_fee');
            const patientId = selected?.dataset.patient || '';

            if (patientSelect && patientId) {
                patientSelect.value = patientId;
            }

            if (feeInput && !Number.isNaN(fee)) {
                feeInput.value = fee.toFixed(2);
            }

            calculateBillTotal();
        });
    }
});

window.HMS = {
    showAlert,
    confirmDelete,
    formatDate,
    formatTime,
    formatCurrency,
    validateField,
    calculateBillTotal,
    filterSelectOptions
};
