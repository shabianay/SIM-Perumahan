import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

const COLORS = { tersedia: '#2e8b57', dipesan: '#d39a14', terjual: '#98a19b' };

/** F-15: peta lokasi perumahan & unit. */
document.querySelectorAll('[data-map]').forEach((el) => {
    const center = JSON.parse(el.dataset.center);
    const units = JSON.parse(el.dataset.units || '[]');
    const zoom = Number(el.dataset.zoom || 17);

    const map = L.map(el, { scrollWheelZoom: false }).setView(center, zoom);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; kontributor OpenStreetMap',
    }).addTo(map);

    if (el.dataset.estateLabel) {
        L.circle(center, { radius: 160, color: '#1f4d3a', weight: 2, fillOpacity: 0.05 })
            .addTo(map)
            .bindTooltip(el.dataset.estateLabel, { permanent: units.length === 0, direction: 'top' });
    }

    units.forEach((u) => {
        L.circleMarker([u.latitude, u.longitude], {
            radius: u.highlight ? 10 : 6,
            color: u.highlight ? '#c8643b' : '#ffffff',
            weight: u.highlight ? 3 : 1.5,
            fillColor: COLORS[u.sales_status] || '#888',
            fillOpacity: 0.95,
        })
            .addTo(map)
            .bindPopup(
                `<strong>${u.code}</strong><br>${u.label || ''}<br><a href="${u.url}">Lihat detail</a>`,
            );
    });
});
