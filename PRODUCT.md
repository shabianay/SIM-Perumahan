# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

Web responsif yang dipasang sebagai PWA di ponsel warga dan petugas. Tidak ada aplikasi native.

## Users

Pemilik produk adalah **developer perumahan**. Satu instalasi melayani satu perumahan, dengan pilot 100 unit.

- **Pencari rumah** (publik, tanpa login): membandingkan unit yang masih tersedia, harga, luas, dan progres pembangunan sebelum menghubungi tim pemasaran. Mereka tidak boleh melihat data penghuni.
- **Warga** (pemilik dan penyewa; satu unit bisa punya keduanya): membayar IPL bulanan, melapor keluhan lingkungan, membaca pengumuman, melihat laporan kas, dan meminjam fasilitas. Banyak warga berusia lanjut.
- **Pengelola/pengurus**: mengelola data unit, warga, dan kendaraan, menugaskan dan menutup pengaduan, menulis pengumuman, dan memantau dashboard.
- **Bendahara**: membuat tagihan IPL, mencatat pembayaran tunai, dan mencatat kas masuk/keluar beserta buktinya.
- **Petugas keamanan / lapangan**: mencari penghuni atau kendaraan dan mengerjakan tiket yang ditugaskan. Mereka bekerja dari ponsel sambil berdiri atau berjalan, sering di luar ruangan.
- **Tim pemasaran**: menindaklanjuti peminat unit yang masuk dari portal.
- **Super admin**: mengelola pengguna, pengaturan, data penjualan unit (harga, status), dan log audit.

## Product Purpose

Satu sistem untuk dua pekerjaan developer perumahan:

1. **Menjual unit.** Portal publik menampilkan status setiap kavling (tersedia, dipesan, terjual) langsung dari data yang dipegang pengelola, jadi calon pembeli tidak perlu menunggu balasan chat.
2. **Mengelola lingkungan setelah serah terima.** Tagihan IPL otomatis, pembayaran QRIS/VA/tunai dengan kuitansi, pengaduan dengan SLA, pengumuman per blok, kas transparan, dan reservasi fasilitas.

Sistem dianggap berhasil kalau tercapai target yang dipantau di dashboard:

- lunas sebelum jatuh tempo ≥ 85%;
- tiket selesai sesuai SLA ≥ 90%;
- rumah dengan akun aktif ≥ 70%;
- perubahan status unit terlihat di portal dalam ≤ 5 detik.

## Positioning

Portal penjualan dan aplikasi warga berbagi satu sumber data. Begitu admin mengubah status, harga, atau progres sebuah unit, site plan publik langsung ikut berubah. Pembayaran IPL juga langsung tercatat di kas yang bisa dilihat warga.

## Operating Context

- **Bahasa:** seluruh antarmuka berbahasa Indonesia. Format: Rupiah (`Rp160.000.000`), tanggal Indonesia, zona waktu Asia/Jakarta.
- **Login:** nomor HP + OTP lewat WhatsApp/SMS. Tidak ada kata sandi.
- **Pembayaran:** QRIS atau virtual account lewat payment gateway (Midtrans; ada simulator untuk pengembangan), plus tunai yang dicatat bendahara. Pembayaran maksimal 3 langkah.
- **Ritme bulanan:** tagihan IPL dibuat otomatis tiap bulan, pengingat dikirim sebelum dan sesudah jatuh tempo, dan laporan kas dibuat per bulan dalam PDF.
- **Penggunaan di lapangan:** satpam mengecek penghuni/kendaraan di pos atau gerbang. Pengurus dan bendahara bekerja di laptop maupun ponsel.

## Capabilities and Constraints

- **Stack:** Laravel 12 + Blade, Tailwind CSS 4, Alpine.js, MySQL/MariaDB, Laravel Reverb untuk realtime (dengan polling setiap 3 detik sebagai cadangan), DomPDF, PhpSpreadsheet, Leaflet + OpenStreetMap.
- **Modul (PRD):**
  - F-01 login OTP dengan menu per peran;
  - F-02 unit/warga/kendaraan dengan impor Excel;
  - F-03 tagihan IPL tanpa duplikat;
  - F-04 pembayaran dan kuitansi;
  - F-05 pengingat;
  - F-06 pengaduan;
  - F-07 pengumuman;
  - F-09 kas;
  - F-10 dashboard;
  - F-11 fasilitas;
  - F-13 katalog;
  - F-14 site plan realtime;
  - F-15 peta dan progres;
  - F-16 formulir minat.
- **Batasan:**
  - satu perumahan per instalasi;
  - HTTPS wajib;
  - NIK disimpan terenkripsi;
  - RBAC per peran;
  - log audit untuk transaksi;
  - backup harian disimpan 30 hari;
  - halaman dimuat ≤ 3 detik.
- **Di luar cakupan:** transaksi pemesanan/penjualan unit, KPR, manajemen proyek konstruksi, akuntansi penuh, integrasi perangkat, dan denda keterlambatan.
- **Istilah tetap:** IPL, kavling, unit, blok, tipe (mis. "Tipe 36/72"), tersedia / dipesan / terjual, ready stock / indent, tiket/pengaduan, SLA, kuitansi, kas lingkungan.
- **Belum diputuskan:**
  - biaya payment gateway dan siapa yang menanggungnya;
  - penyedia WhatsApp/OTP produksi (Fonnte disiapkan);
  - nama, alamat, dan identitas perumahan sebenarnya.

## Brand Commitments

- **Identitas:** belum ada. "Griya Asri Sejahtera", alamatnya, koordinat peta, nomor WhatsApp pemasaran, dan tagline "Hunian tenang, terkelola rapi." semuanya **data contoh**. Semua itu diatur dari menu Pengaturan dan akan diganti dengan identitas perumahan asli. Jangan memperlakukannya sebagai merek yang mengikat.
- **Harga:** harga unit Rp160 juta bersifat publik dan bisa diubah admin.
- **Suara:** bahasa Indonesia sehari-hari yang sopan dan lugas. Tombol menyebut aksinya, dan pesan galat menyebut masalah serta cara memperbaikinya.

## Evidence on Hand

- **PRD:** `PRD Sistem Informasi Manajemen Perumahan.pdf` di root proyek.
- **Data demo:** `database/seeders/DatabaseSeeder.php` berisi 100 unit di blok A–E (60 terjual, 10 dipesan, 30 tersedia), 3 tipe rumah, tagihan 3 bulan, kas, tiket, pengumuman, dan peminat. Semuanya fiktif.
- **Belum ada:** foto unit, foto progres asli, testimoni, logo, maupun materi pemasaran asli. Jangan mengarang testimoni, angka penjualan, atau klaim pihak ketiga.

## Product Principles

1. **Satu sumber kebenaran.** Yang dilihat pencari rumah dan warga adalah data yang sama dengan yang dipegang pengelola. Jangan tampilkan angka atau status yang tidak berasal dari data.
2. **Selesai dari ponsel.** Setiap tugas warga dan petugas (bayar, lapor, cek penghuni) harus tuntas di layar ponsel dengan sedikit langkah.
3. **Privasi warga di atas segalanya.** Portal publik tidak pernah menampilkan data penghuni. Data pribadi mengikuti UU PDP No. 27/2022, dan persetujuan dicatat.
4. **Transparan untuk warga.** Kas, status tagihan, dan status pengaduan bisa dilihat dan ditelusuri oleh warga yang berhak.
5. **Peran menentukan layar.** Setiap peran hanya melihat menu dan data untuk pekerjaannya.

## Accessibility & Inclusion

- **Baseline:** WCAG 2.2 AA (kontras, fokus keyboard, label, target sentuh).
- **Warga lanjut usia:** teks utama yang cukup besar, kontras tinggi, langkah sesedikit mungkin, label yang jelas tanpa bergantung pada ikon saja, dan tanpa interaksi yang butuh ketepatan tinggi.
- **HP Android kelas bawah dan sinyal lemah:**
  - halaman harus ringan dan hemat data;
  - tetap berfungsi kalau realtime gagal (ada polling sebagai cadangan);
  - PWA menyediakan halaman offline.
- **Petugas di lapangan:** ponsel dipakai dengan satu tangan di luar ruangan. Target sentuh besar, kontras yang terbaca di bawah sinar matahari, dan aksi utama mudah dijangkau.
