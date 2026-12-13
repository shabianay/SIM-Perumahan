import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Komponen kecil yang dipakai di banyak halaman
Alpine.data('confirmSubmit', (message) => ({
    submit(event) {
        if (!window.confirm(message)) event.preventDefault();
    },
}));

// Pengganti atribut onchange/onclick (diblokir Content-Security-Policy):
// <select data-autosubmit> mengirim formnya, <tr data-href> membuka tautan.
document.addEventListener('change', (e) => {
    if (e.target.matches?.('[data-autosubmit]')) e.target.form?.requestSubmit();
});
document.addEventListener('click', (e) => {
    const row = e.target.closest?.('[data-href]');
    if (row && !e.target.closest('a, button, input, select, textarea, label')) window.location = row.dataset.href;
});

// mulai setelah semua modul halaman (siteplan, unit-live) terdaftar
document.addEventListener('DOMContentLoaded', () => Alpine.start());

// PWA untuk warga & petugas
if ('serviceWorker' in navigator && window.location.protocol !== 'file:') {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}
