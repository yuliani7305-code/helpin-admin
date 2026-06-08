/**
 * HELP-IN Admin Dashboard - Global JavaScript
 */

import axios from 'axios';

// Set CSRF token for all axios requests
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
const token = document.head.querySelector('meta[name="csrf-token"]');
if (token) {
    axios.defaults.headers.common['X-CSRF-TOKEN'] = token.content;
}

window.axios = axios;

/**
 * Format number to Indonesian Rupiah
 */
window.formatRupiah = (amount) => {
    return 'Rp ' + Number(amount).toLocaleString('id-ID');
};

/**
 * Format date to Indonesian locale
 */
window.formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: '2-digit', month: 'short', year: 'numeric'
    });
};

/**
 * Debounce utility
 */
window.debounce = (fn, delay = 400) => {
    let timer;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), delay);
    };
};

/**
 * Copy text to clipboard with toast
 */
window.copyToClipboard = async (text) => {
    try {
        await navigator.clipboard.writeText(text);
        showToast('Disalin ke clipboard!', 'success');
    } catch {
        showToast('Gagal menyalin.', 'error');
    }
};

/**
 * Export table to CSV (client-side fallback)
 */
window.exportTableToCSV = (tableId, filename = 'export.csv') => {
    const table = document.getElementById(tableId);
    if (!table) return;

    const rows = Array.from(table.querySelectorAll('tr'));
    const csv  = rows.map(row => {
        return Array.from(row.querySelectorAll('th, td'))
            .map(cell => `"${cell.textContent.trim().replace(/"/g, '""')}"`)
            .join(',');
    }).join('\n');

    const blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href   = URL.createObjectURL(blob);
    link.download = filename;
    link.click();
};

/**
 * Confirm delete with custom message
 */
window.confirmDelete = (message, callback) => {
    if (window.confirm(message || 'Yakin ingin menghapus data ini? Aksi tidak bisa dibatalkan.')) {
        callback();
    }
};

/**
 * Auto-dismiss alerts after 5 seconds
 */
document.addEventListener('DOMContentLoaded', () => {
    // Highlight active nav item based on URL
    const path = window.location.pathname;
    document.querySelectorAll('.nav-item[href]').forEach(link => {
        if (path.startsWith(link.getAttribute('href')) && link.getAttribute('href') !== '/') {
            link.classList.add('active');
        }
    });

    // Initialize row selection
    document.addEventListener('click', (e) => {
        if (e.target.classList.contains('row-check')) {
            e.target.closest('tr').classList.toggle('selected', e.target.checked);
        }
    });

    // Tooltip initialization (simple title-based)
    document.querySelectorAll('[data-tooltip]').forEach(el => {
        el.title = el.dataset.tooltip;
    });

    console.log('%c HELP-IN Admin Dashboard ', 'background:#2563EB;color:white;padding:4px 8px;border-radius:4px;font-weight:bold;');
    console.log('%c Laravel 11 + Chart.js + Vanilla JS ', 'color:#64748B;');
});
