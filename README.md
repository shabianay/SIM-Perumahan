# SIM Perumahan

Sistem Informasi Manajemen Perumahan sesuai PRD: portal pencari rumah (katalog, site plan realtime, lokasi & progres)
dan aplikasi pengelola/warga (unit & warga, tagihan IPL, pembayaran QRIS/VA/tunai, pengaduan, pengumuman, kas, dashboard, fasilitas).

**Teknologi:** Laravel 12, Tailwind CSS 4, Alpine.js, MySQL/MariaDB, Laravel Reverb (realtime), DomPDF (kuitansi), PhpSpreadsheet (impor Excel), Leaflet (peta), PWA.

## Menjalankan (lokal, XAMPP)

```bash
composer install
npm install
cp .env.example .env        # lalu sesuaikan DB_*; buat database "sim_perumahan"
php artisan key:generate
php artisan migrate --seed  # data uji coba: 100 unit (blok A–E)
php artisan storage:link
npm run build

php artisan serve           # http://127.0.0.1:8000
php artisan reverb:start    # realtime site plan (opsional; tanpa ini portal otomatis polling tiap 3 detik)
php artisan schedule:work   # tagihan bulanan, pengingat, kedaluwarsa kode bayar, backup harian
```

## Akun demo (login nomor HP + OTP)

Selama `SIM_DEMO=true` dan `OTP_DRIVER=log`, kode OTP ditampilkan di layar verifikasi dan daftar akun di bawah muncul di halaman masuk.

> **Sebelum dipakai perumahan sungguhan:** set `SIM_DEMO=false`. Dalam mode demo siapa pun bisa masuk ke akun mana pun, karena kode OTP tampil di layar. Isi juga `MIDTRANS_SERVER_KEY` bila `PAYMENT_GATEWAY=midtrans`; tanpa key itu semua notifikasi pembayaran ditolak.

| Peran | Nomor HP |
|---|---|
| Super admin | 0811 0000 0001 |
| Pengelola / pengurus | 0811 0000 0002 |
| Bendahara | 0811 0000 0003 |
| Petugas keamanan | 0811 0000 0004 |
| Tim pemasaran | 0811 0000 0005 |
| Petugas lapangan (keamanan) | 0811 0000 0006 |
| Warga (unit A-01) | 0812 0000 0001 |

## Cakupan PRD

| ID | Modul | Lokasi utama |
|---|---|---|
| F-01 | Login HP + OTP, menu per peran | `OtpLoginController`, `OtpService`, `config/sim.php` (abilities), `Support/Menu` |
| F-02 | Unit, warga, kendaraan, impor Excel | `Admin/UnitController`, `ResidentController`, `ResidentImporter` |
| F-03 | Tagihan IPL otomatis, tanpa ganda | `BillingService`, `php artisan ipl:generate`, unique index `(unit_id, period)` |
| F-04 | QRIS / VA / tunai, lunas otomatis, kuitansi PDF | `PaymentService`, `Payments/*Gateway`, `ReceiptController`, webhook `POST /webhooks/pembayaran` |
| F-05 | Pengingat sebelum/sesudah jatuh tempo (jadwal diatur admin) | `ReminderService`, `php artisan ipl:remind`, Pengaturan |
| F-06 | Pengaduan: nomor, petugas, status, SLA, konfirmasi warga | `TicketService` |
| F-07 | Pengumuman semua warga / per blok | `Admin/AnnouncementController` |
| F-09 | Kas lingkungan + bukti, laporan bulanan untuk warga | `Admin/CashController`, `CashReportController` |
| F-10 | Dashboard (filter bulan & blok) | `Admin/DashboardController` |
| F-11 | Reservasi fasilitas, jadwal bentrok ditolak | `Resident/FacilityController` |
| F-13 | Katalog dengan filter gabungan | `Portal/PortalController@catalog` |
| F-14 | Site plan interaktif realtime | `portal/siteplan.blade.php`, `resources/js/siteplan.js`, `UnitStatusUpdated` (Reverb) |
| F-15 | Peta lokasi & progres (persen, foto, tanggal) | `UnitService::addProgress`, `portal/location.blade.php` |
| F-16 | Minat unit + persetujuan data, lanjut WhatsApp | `Portal/LeadController`, `Admin/LeadController` |

Non-fungsional: NIK terenkripsi (`encrypted` cast), log audit transaksi & perubahan (`audit_logs`), riwayat perubahan unit,
HTTPS dipaksa di production, header keamanan, rate limit OTP, backup harian 30 hari (`php artisan backup:database`), PWA (`public/sw.js`).

## Payment gateway

- `PAYMENT_GATEWAY=simulator` (default): QR/VA tiruan + tombol "Simulasikan pembayaran berhasil" (non-production).
- `PAYMENT_GATEWAY=midtrans`: isi `MIDTRANS_SERVER_KEY`, arahkan *Payment Notification URL* Midtrans ke `https://domain-anda/webhooks/pembayaran`.

## WhatsApp (OTP & pengingat)

`OTP_DRIVER=fonnte` + `FONNTE_TOKEN` untuk mengirim lewat WhatsApp. Default `log`.

Pesan WhatsApp (pengumuman, pengingat) dikirim lewat antrean. Di server, set `QUEUE_CONNECTION=database` dan jalankan `php artisan queue:work` terus-menerus (Supervisor/systemd). Dengan begitu, pengumuman ke ratusan warga tidak membuat halaman admin menunggu. Notifikasi lonceng tetap tersimpan seketika.

## Berkas pribadi

Foto pengaduan dan bukti kas disimpan di `storage/app/private` dan hanya bisa dibuka lewat `/berkas/...` setelah hak akses diperiksa. Foto progres pembangunan tetap publik (tampil di portal).

## Test

```bash
php artisan test   # SQLite in-memory: kriteria penerimaan + regresi keamanan
```

## Deploy (GitHub Actions → VPS)

Setiap push ke `main` menjalankan test, lalu membangun paket rilis (vendor tanpa dev + aset Vite) dan mengirimnya ke server lewat SSH (`.github/workflows/deploy.yml` → `deploy/remote-deploy.sh`). Rilis disimpan di `releases/`, yang aktif ditunjuk symlink `current`, 5 rilis terakhir disimpan untuk rollback.

**Secret repository** (Settings → Secrets and variables → Actions):

| Secret | Isi |
|---|---|
| `SSH_PRIVATE_KEY` | private key khusus deploy (public key-nya di `~/.ssh/authorized_keys` user server) |
| `SSH_HOST` | IP server |
| `SSH_PORT` | port SSH (default 22) |
| `SSH_USER` | user server pemilik `DEPLOY_PATH` |
| `DEPLOY_PATH` | folder rilis di server (repo ini: `/home/shabian1/sim-perumahan`) |
| `SSH_KNOWN_HOSTS` | opsional, keluaran `ssh-keyscan -p 22 <ip>` (tanpa ini dipindai saat deploy) |

**Server saat ini: shared hosting DirectAdmin** (Apache, PHP 8.2/8.4, tanpa root), domain lewat Cloudflare (Proxied, SSL *Full (strict)*). Persiapan sekali saja:

1. `~/sim-perumahan/shared/.env` dari `deploy/env.production.example` (+ `APP_KEY` acak) dan `shared/database.sqlite`.
2. `~/domains/sim-perumahan.thesolutionid.my.id/public_html` → symlink ke `~/sim-perumahan/current/public` (`private_html` → `./public_html`).
3. Cron (DirectAdmin → Cron Jobs, atau `crontab -e`):
   ```
   * * * * * cd /home/shabian1/sim-perumahan/current && php artisan schedule:run >> /dev/null 2>&1 # sim-perumahan-schedule
   * * * * * cd /home/shabian1/sim-perumahan/current && php artisan queue:work --stop-when-empty --max-time=55 >> /dev/null 2>&1 # sim-perumahan-queue
   ```
4. Push ke `main`. Deploy pertama dengan `SIM_DEMO=true` otomatis mengisi data demo.

Reverb tidak berjalan di shared hosting; site plan otomatis memakai polling ber-ETag tiap 3 detik. Di VPS, Reverb bisa diaktifkan lagi (`BROADCAST_CONNECTION=reverb` + `REVERB_*` + proses `php artisan reverb:start` di belakang proxy `/app`).
