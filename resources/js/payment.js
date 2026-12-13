import QRCode from 'qrcode';

/** Halaman bayar: tampilkan QRIS & cek status otomatis (lunas → kembali ke tagihan). */
const canvas = document.querySelector('[data-qr]');
if (canvas) {
    QRCode.toCanvas(canvas, canvas.dataset.qr, { width: 260, margin: 1, color: { dark: '#1d2420', light: '#ffffff' } });
}

const box = document.querySelector('[data-payment-status]');
if (box) {
    const url = box.dataset.paymentStatus;
    const check = async () => {
        try {
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (data.status === 'paid') {
                window.location.href = data.redirect + '?lunas=1';
                return;
            }
            if (data.status === 'expired' || data.status === 'failed') {
                box.dispatchEvent(new CustomEvent('payment-ended', { detail: data.status, bubbles: true }));
                return;
            }
        } catch (_) {}
        setTimeout(check, 3000);
    };
    setTimeout(check, 3000);
}
