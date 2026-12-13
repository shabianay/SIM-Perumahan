import { subscribeUnits } from './realtime';

/** Detail unit: status, harga & progres ikut berubah tanpa muat ulang. */
window.unitLive = (initial, statusUrl) => ({
    unit: initial,
    flash: false,
    init() {
        subscribeUnits({
            statusUrl,
            onUnit: (u) => {
                if (u.code !== this.unit.code || u.hidden) return;
                const changed = u.sales_status !== this.unit.sales_status || u.price !== this.unit.price || u.progress !== this.unit.progress;
                this.unit = u;
                if (changed) {
                    this.flash = true;
                    setTimeout(() => (this.flash = false), 4000);
                }
            },
        });
    },
});
