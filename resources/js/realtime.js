/**
 * Pembaruan status unit secara realtime.
 * Utama: Laravel Reverb (WebSocket). Cadangan: polling ringan ber-ETag tiap 3 detik
 * bila WebSocket tidak tersedia — tetap memenuhi target "tampil ≤ 5 detik".
 */
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

const POLL_MS = 3000;

/** Dari <meta name="reverb"> (diisi server dari .env); cadangan: nilai saat build. */
function reverbConfig() {
    try {
        const meta = document.querySelector('meta[name="reverb"]');
        if (meta) return JSON.parse(meta.content);
    } catch (_) {
        /* abaikan meta rusak */
    }
    return {
        key: import.meta.env.VITE_REVERB_APP_KEY,
        host: import.meta.env.VITE_REVERB_HOST,
        port: import.meta.env.VITE_REVERB_PORT ? Number(import.meta.env.VITE_REVERB_PORT) : undefined,
        scheme: import.meta.env.VITE_REVERB_SCHEME,
    };
}

export function subscribeUnits({ statusUrl, onUnit, onMode, onSnapshot }) {
    let pollTimer = null;
    let etag = null;
    let mode = null;

    const setMode = (m) => {
        if (m !== mode) {
            mode = m;
            onMode?.(m);
        }
    };

    const poll = async () => {
        try {
            const res = await fetch(statusUrl, {
                headers: { Accept: 'application/json', ...(etag ? { 'If-None-Match': etag } : {}) },
                cache: 'no-cache',
            });
            if (res.status === 200) {
                etag = res.headers.get('ETag');
                const data = await res.json();
                data.units.forEach((u) => onUnit(u, { silent: false }));
                onSnapshot?.(new Set(data.units.map((u) => u.code))); // unit yang hilang = disembunyikan
            }
        } catch (_) {
            /* jaringan putus sesaat: coba lagi di putaran berikutnya */
        }
    };

    const startPolling = () => {
        if (pollTimer) return;
        setMode('polling');
        poll();
        pollTimer = setInterval(() => {
            if (document.visibilityState === 'visible') poll();
        }, POLL_MS);
    };
    const stopPolling = () => {
        clearInterval(pollTimer);
        pollTimer = null;
    };

    const cfg = reverbConfig();
    const key = cfg.key;
    if (!key) {
        startPolling();
        return;
    }

    try {
        window.Pusher = Pusher;
        Pusher.logToConsole = false;
        const echo = new Echo({
            broadcaster: 'reverb',
            key,
            wsHost: cfg.host || window.location.hostname,
            wsPort: cfg.port ?? 80,
            wssPort: cfg.port ?? 443,
            forceTLS: (cfg.scheme ?? 'https') === 'https',
            enabledTransports: ['ws', 'wss'],
        });
        const connection = echo.connector.pusher.connection;
        connection.bind('state_change', ({ current }) => {
            if (current === 'connected') {
                stopPolling();
                setMode('realtime');
                poll(); // sinkronkan perubahan yang terlewat saat terputus
            } else if (['unavailable', 'failed', 'disconnected'].includes(current)) {
                startPolling();
            }
        });
        echo.channel('units').listen('.unit.updated', (e) => onUnit(e.unit, { silent: false }));
        // jika belum tersambung dalam 2,5 detik, mulai polling
        setTimeout(() => {
            if (connection.state !== 'connected') startPolling();
        }, 2500);
    } catch (_) {
        startPolling();
    }
}
