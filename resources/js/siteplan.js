import { subscribeUnits } from './realtime';

const COLORS = {
    tersedia: { fill: 'var(--color-avail)', soft: 'var(--color-avail-soft)' },
    dipesan: { fill: 'var(--color-booked)', soft: 'var(--color-booked-soft)' },
    terjual: { fill: 'var(--color-sold)', soft: 'var(--color-sold-soft)' },
};

/** F-14: site plan interaktif — klik kavling membuka detail; status berubah tanpa muat ulang. */
window.siteplan = (initial, statusUrl) => ({
    units: initial,
    selected: null,
    filter: 'semua',
    mode: 'menyambungkan',
    lastChange: null,

    init() {
        subscribeUnits({
            statusUrl,
            onMode: (m) => (this.mode = m),
            onUnit: (u) => this.apply(u),
            onSnapshot: (codes) => Object.keys(this.units).filter((c) => !codes.has(c)).forEach((c) => this.hide(c)),
        });
        const fromHash = decodeURIComponent(window.location.hash.replace('#', ''));
        if (fromHash && this.units[fromHash]) this.select(fromHash);
    },

    apply(u) {
        if (u.hidden) return this.hide(u.code);
        const prev = this.units[u.code];
        const changed = !prev || prev.sales_status !== u.sales_status || prev.price !== u.price || prev.progress !== u.progress;
        this.units[u.code] = u;
        if (prev && changed) {
            this.lastChange = { code: u.code, label: u.sales_label, at: new Date() };
            const el = document.querySelector(`[data-lot="${u.code}"]`);
            if (el) {
                el.classList.remove('just-changed');
                void el.getBoundingClientRect();
                el.classList.add('just-changed');
            }
        }
    },

    /** Unit disembunyikan dari portal oleh pengelola: hilangkan dari denah yang sedang terbuka. */
    hide(code) {
        if (!this.units[code]) return;
        delete this.units[code];
        if (this.selected === code) this.selected = null;
        const key = CSS.escape(code);
        document.querySelectorAll(`[data-lot="${key}"], [data-lot-label="${key}"]`).forEach((el) => el.remove());
    },

    fill(code) {
        const u = this.units[code];
        if (!u) return '#ccc';
        if (this.filter !== 'semua' && this.filter !== u.sales_status) return COLORS[u.sales_status].soft;
        return COLORS[u.sales_status].fill;
    },

    select(code) {
        this.selected = code;
        history.replaceState(null, '', '#' + encodeURIComponent(code));
    },

    get current() {
        return this.selected ? this.units[this.selected] : null;
    },

    count(status) {
        return Object.values(this.units).filter((u) => u.sales_status === status).length;
    },
});
