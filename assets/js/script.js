// Custom JavaScript for Manajemen Aset Dishub

// Initialize DataTables with Indonesian language
function initDataTable(tableId, options = {}) {
    const defaultOptions = {
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.11.5/i18n/id.json'
        },
        responsive: true,
        pageLength: 25,
        dom: 'Bfrtip',
        buttons: [
            'copy', 'csv', 'excel', 'pdf', 'print'
        ]
    };
    
    const finalOptions = Object.assign({}, defaultOptions, options);
    return $(tableId).DataTable(finalOptions);
}

// Format currency
function formatCurrency(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(amount);
}

// Format number
function formatNumber(number) {
    return new Intl.NumberFormat('id-ID').format(number);
}

// Show loading button
function showLoading(buttonId, text = 'Loading...') {
    const button = document.getElementById(buttonId);
    if (button) {
        button.disabled = true;
        button.innerHTML = `<span class="loading"></span> ${text}`;
    }
}

// Hide loading button
function hideLoading(buttonId, originalText) {
    const button = document.getElementById(buttonId);
    if (button) {
        button.disabled = false;
        button.innerHTML = originalText;
    }
}

// Show alert message
function showAlert(message, type = 'info', duration = 5000) {
    const alertHtml = `
        <div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    // Insert at top of container
    const container = document.querySelector('.container-fluid');
    if (container) {
        container.insertAdjacentHTML('afterbegin', alertHtml);
        
        // Auto remove after duration
        setTimeout(() => {
            const alert = container.querySelector('.alert');
            if (alert) {
                alert.remove();
            }
        }, duration);
    }
}

// Confirm delete
function confirmDelete(itemName, callback) {
    if (confirm(`Apakah Anda yakin ingin menghapus ${itemName}?`)) {
        callback();
    }
}

// Auto-refresh function for real-time pages
function startAutoRefresh(interval = 30000) {
    setInterval(function() {
        location.reload();
    }, interval);
}

// Format date
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Calculate duration
function calculateDuration(startDate, endDate = null) {
    const start = new Date(startDate);
    const end = endDate ? new Date(endDate) : new Date();
    const diff = end - start;
    
    const days = Math.floor(diff / (1000 * 60 * 60 * 24));
    const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    
    return `${days} hari ${hours} jam`;
}

// Validate form
function validateForm(formId, rules) {
    const form = document.getElementById(formId);
    let isValid = true;
    let errors = [];
    
    for (const [fieldName, fieldRules] of Object.entries(rules)) {
        const field = form.querySelector(`[name="${fieldName}"]`);
        if (!field) continue;
        
        const value = field.value.trim();
        
        // Required validation
        if (fieldRules.required && !value) {
            errors.push(`${fieldRules.label || fieldName} wajib diisi`);
            field.classList.add('is-invalid');
            isValid = false;
        } else {
            field.classList.remove('is-invalid');
        }
        
        // Min length validation
        if (fieldRules.minLength && value.length < fieldRules.minLength) {
            errors.push(`${fieldRules.label || fieldName} minimal ${fieldRules.minLength} karakter`);
            field.classList.add('is-invalid');
            isValid = false;
        }
        
        // Email validation
        if (fieldRules.email && value && !isValidEmail(value)) {
            errors.push(`${fieldRules.label || fieldName} harus berupa email yang valid`);
            field.classList.add('is-invalid');
            isValid = false;
        }
        
        // Number validation
        if (fieldRules.number && value && isNaN(value)) {
            errors.push(`${fieldRules.label || fieldName} harus berupa angka`);
            field.classList.add('is-invalid');
            isValid = false;
        }
    }
    
    if (!isValid) {
        showAlert(errors.join('<br>'), 'danger');
    }
    
    return isValid;
}

// Email validation
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

// Phone number validation
function isValidPhone(phone) {
    const phoneRegex = /^(\+62|62|0)[2-9]\d{7,11}$/;
    return phoneRegex.test(phone);
}

// Export data functions
function exportToExcel(tableId, filename = 'data') {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    const wb = XLSX.utils.table_to_book(table);
    XLSX.writeFile(wb, `${filename}.xlsx`);
}

function exportToPDF(elementId, filename = 'document') {
    const element = document.getElementById(elementId);
    if (!element) return;
    
    const opt = {
        margin: 1,
        filename: `${filename}.pdf`,
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2 },
        jsPDF: { unit: 'in', format: 'letter', orientation: 'portrait' }
    };
    
    html2pdf().set(opt).from(element).save();
}

// Print function
function printElement(elementId) {
    const element = document.getElementById(elementId);
    if (!element) return;
    
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Print</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
            <style>
                @media print {
                    .no-print { display: none !important; }
                    body { font-size: 12px; }
                }
            </style>
        </head>
        <body>
            ${element.outerHTML}
        </body>
        </html>
    `);
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
    printWindow.close();
}

// Initialize tooltips
function initTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

// Initialize when document is ready
document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    initTooltips();
    
    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
        alerts.forEach(function(alert) {
            if (alert.classList.contains('show')) {
                alert.classList.remove('show');
                setTimeout(() => alert.remove(), 150);
            }
        });
    }, 5000);
    
    // Add confirmation to delete buttons
    const deleteButtons = document.querySelectorAll('.btn-delete, .delete-btn');
    deleteButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const itemName = this.getAttribute('data-name') || 'item ini';
            if (confirm(`Apakah Anda yakin ingin menghapus ${itemName}?`)) {
                // Continue with deletion
                if (this.tagName === 'A') {
                    window.location = this.href;
                } else if (this.form) {
                    this.form.submit();
                }
            }
        });
    });
});

// Global error handler
window.addEventListener('error', function(e) {
    console.error('JavaScript Error:', e.error);
    // Optionally show user-friendly error message
    // showAlert('Terjadi kesalahan. Silakan refresh halaman.', 'danger');
});

// Utility functions for specific features
const AssetManager = {
    // Calculate asset depreciation
    calculateDepreciation: function(initialValue, years, depreciationRate = 0.1) {
        return initialValue * Math.pow((1 - depreciationRate), years);
    },
    
    // Get asset status color
    getStatusColor: function(status) {
        const colors = {
            'tersedia': 'success',
            'dipinjam': 'warning',
            'maintenance': 'danger',
            'baik': 'success',
            'rusak ringan': 'warning',
            'rusak berat': 'danger'
        };
        return colors[status] || 'secondary';
    },
    
    // Format asset code
    formatAssetCode: function(type, number) {
        const prefixes = {
            'kendaraan': 'KND',
            'kib_a': 'KIBA',
            'kib_c': 'KIBC',
            'kib_d': 'KIBD'
        };
        const prefix = prefixes[type] || 'AST';
        return `${prefix}${number.toString().padStart(3, '0')}`;
    }
};
