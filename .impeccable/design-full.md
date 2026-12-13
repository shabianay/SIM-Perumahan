---
name: SIM Perumahan
description: Portal penjualan kavling dan aplikasi pengelolaan lingkungan perumahan, satu sumber data.
colors:
  paper: "#f5f2ea"
  paper-deep: "#ebe6da"
  ink: "#1d2420"
  ink-soft: "#4d5751"
  line: "#ddd7c9"
  surface: "#ffffff"
  forest-mist: "#eef4f0"
  forest-dew: "#d7e6dc"
  forest-sage: "#b0ccb9"
  forest-moss: "#7fa98e"
  forest-leaf: "#3d7a5c"
  forest-pine: "#2b6a50"
  forest: "#1f4d3a"
  forest-deep: "#173a2c"
  forest-night: "#10281f"
  clay-blush: "#fbefe8"
  clay-sand: "#f4d6c6"
  clay: "#c8643b"
  clay-fired: "#ad5230"
  clay-burnt: "#8c4126"
  lot-available: "#2e8b57"
  lot-available-soft: "#dcefe3"
  lot-booked: "#d39a14"
  lot-booked-soft: "#f8ecc9"
  lot-booked-text: "#8a6208"
  lot-sold: "#98a19b"
  lot-sold-soft: "#e7e9e6"
typography:
  display:
    fontFamily: "Plus Jakarta Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "3.75rem"
    fontWeight: 800
    lineHeight: 1.05
    letterSpacing: "-0.025em"
  headline:
    fontFamily: "Plus Jakarta Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.75rem"
    fontWeight: 800
    lineHeight: 1.2
    letterSpacing: "-0.025em"
  title:
    fontFamily: "Plus Jakarta Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.125rem"
    fontWeight: 700
    lineHeight: 1.4
    letterSpacing: "-0.025em"
  body:
    fontFamily: "Plus Jakarta Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400
    lineHeight: 1.6
  label:
    fontFamily: "Plus Jakarta Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 600
    lineHeight: 1.33
  figure:
    fontFamily: "Plus Jakarta Sans, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 800
    lineHeight: 1.2
    letterSpacing: "-0.025em"
    fontFeature: "tnum"
rounded:
  sm: "8px"
  md: "12px"
  lg: "16px"
  xl: "24px"
  full: "9999px"
spacing:
  xs: "4px"
  sm: "8px"
  md: "16px"
  lg: "24px"
  xl: "40px"
  section: "64px"
components:
  button-primary:
    backgroundColor: "{colors.forest}"
    textColor: "{colors.surface}"
    typography: "{typography.label}"
    rounded: "{rounded.md}"
    padding: "10px 16px"
  button-primary-hover:
    backgroundColor: "{colors.forest-deep}"
  button-secondary:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.md}"
    padding: "10px 16px"
  button-secondary-hover:
    backgroundColor: "{colors.forest-mist}"
  button-accent:
    backgroundColor: "{colors.clay}"
    textColor: "{colors.surface}"
    rounded: "{rounded.md}"
    padding: "10px 16px"
  input:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.md}"
    padding: "10px 14px"
  card:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.lg}"
    padding: "20px"
  chip-available:
    backgroundColor: "{colors.lot-available-soft}"
    textColor: "{colors.lot-available}"
    rounded: "{rounded.full}"
    padding: "2px 10px"
  chip-booked:
    backgroundColor: "{colors.lot-booked-soft}"
    textColor: "{colors.lot-booked-text}"
    rounded: "{rounded.full}"
    padding: "2px 10px"
  chip-sold:
    backgroundColor: "{colors.lot-sold-soft}"
    textColor: "{colors.ink-soft}"
    rounded: "{rounded.full}"
    padding: "2px 10px"
---

# Design System: SIM Perumahan

## Overview

**Creative North Star: "Papan Denah Kantor Pemasaran"**

Desain ini meniru papan denah di kantor pemasaran perumahan: kertas krem, garis yang tegas, dan kavling berwarna yang bisa dibaca dari kejauhan. Denah kavling adalah produknya. Di portal publik, denah tampil paling depan. Di aplikasi, angka-angka (tagihan, kas, tiket) diperlakukan dengan kejujuran yang sama: tercatat, terukur, dan tanpa hiasan yang tidak berasal dari data.

Tiga warna mengikat seluruh produk: **kertas** sebagai bidang kerja, **hijau hutan** sebagai warna utama dan aksi, dan **terakota** sebagai penanda (fokus, sorotan, progres yang belum selesai). Status kavling punya bahasa warnanya sendiri yang tidak boleh bergeser: hijau tersedia, kuning dipesan, abu terjual.

Portal publik (Persuade) boleh lebih lapang dan berani: judul besar dan denah sebagai panggung. Portal warga dan panel admin (Operate) memakai elemen yang sama dengan lebih padat dan tenang. Merek muncul di detail yang presisi, bukan di dekorasi.

**Key Characteristics:**
- Denah dan data sebagai materi visual utama; tidak ada foto stok atau ilustrasi pengganti.
- Bidang putih bergaris tipis di atas kertas krem; bayangan hanya untuk benda yang mengambang.
- Satu keluarga huruf (Plus Jakarta Sans) dengan bobot tebal untuk judul dan angka.
- Mobile first: tombol dan filter rata penuh di ponsel, lalu ringkas mulai 640px.
- Angka selalu tabular, Rupiah ditulis lengkap (`Rp160.000.000`) atau ringkas (`Rp160 juta`).

## Colors

Palet tanah dan tumbuhan: kertas hangat, hijau hutan yang dalam, dan terakota yang dipakai hemat.

### Primary
- **Hijau Hutan** (#1f4d3a): tombol utama, menu aktif, logo, `theme-color` PWA. Hover turun ke **Hutan Dalam** (#173a2c).
- **Hutan Malam** (#10281f) dan **Hutan Dalam** (#173a2c): footer portal dan pita penuh di beranda, dengan teks putih atau **Daun Sage** (#b0ccb9).
- **Kabut Hutan** (#eef4f0) dan **Embun Hutan** (#d7e6dc): latar hover baris daftar, badge hijau, dan latar avatar.

### Secondary
- **Terakota** (#c8643b): cincin fokus keyboard, garis kavling terpilih, isi progres yang belum 100%, atap logo. Dipakai sebagai penanda, bukan bidang luas.
- **Terakota Bakar** (#ad5230) dan (#8c4126): teks harga "mulai" dan peringatan lunak di atas latar **Terakota Pucat** (#fbefe8). Latar tagihan yang lewat jatuh tempo memakai #ad5230 dengan teks putih.

### Status kavling
- **Tersedia** (#2e8b57 di atas #dcefe3), **Dipesan** (#d39a14 untuk isi denah; teks #8a6208 di atas #f8ecc9), **Terjual** (#98a19b di atas #e7e9e6). Ketiganya dipakai di denah, chip, legenda, dan grafik status unit.

### Neutral
- **Kertas** (#f5f2ea): latar halaman. **Kertas Tua** (#ebe6da): latar tombol ghost saat hover, jalur progres, badge netral.
- **Tinta** (#1d2420): teks utama. **Tinta Lembut** (#4d5751): teks sekunder, label, keterangan.
- **Garis** (#ddd7c9): semua border, pemisah daftar, dan celah 1px di deret angka.
- **Putih** (#ffffff): permukaan kartu, tabel, input, dan panel.

### Named Rules
**The Three-Status Rule.** Hijau berarti tersedia, kuning berarti dipesan, abu berarti terjual, di setiap layar. Warna ini tidak dipakai untuk makna lain, dan status tidak pernah ditampilkan dengan warna lain.

**The Clay Is a Pointer Rule.** Terakota menandai sesuatu (fokus, pilihan, progres, harga): satu titik perhatian per area. Terakota tidak pernah jadi latar bidang besar, kecuali kartu tagihan lewat jatuh tempo.

**The Merah Hanya untuk Uang Bermasalah Rule.** Merah (`red-700`, oklch(50.5% 0.213 27.518)) khusus untuk tunggakan, galat, dan aksi hapus.

## Typography

**Display / Body Font:** Plus Jakarta Sans (fallback `ui-sans-serif, system-ui, sans-serif`), dimuat dari fonts.bunny.net dengan bobot 400–800. Bentuknya geometris dan ramah. Pada bobot 800 dengan spasi rapat, huruf ini cukup tegas untuk judul tanpa terasa korporat.

### Hierarchy
- **Display** (800, 2.25rem di ponsel naik ke 3.75rem mulai 1280px, line-height 1.05, tracking -0.025em, `text-wrap: balance`): hanya judul hero portal.
- **Headline** (800, 1.5–1.75rem; judul halaman portal 1.875–2.25rem): satu `h1` per halaman, lewat komponen `page-header` di aplikasi.
- **Title** (700, 1.125rem, tracking -0.025em): judul seksi (`.section-title`), nama kartu.
- **Body** (400, 0.875rem; teks pembuka portal 1–1.125rem, line-height relaxed): paragraf dibatasi sekitar 65ch.
- **Label** (600, 0.75rem): label stat, metadata, chip. Kepala tabel memakai 0.75rem huruf kapital dengan tracking lebar, satu-satunya tempat huruf kapital dipakai.
- **Figure** (800, 1.25rem di ponsel naik ke 1.5rem; harga unit 1.875rem): angka uang dan jumlah, selalu `tabular-nums`.

### Named Rules
**The Heading Speaks Alone Rule.** Tidak ada label kecil berhuruf kapital (kicker) di atas judul. Judul membawa bobotnya sendiri; tagline perumahan tinggal di footer.

**The Tabular Money Rule.** Setiap Rupiah, persentase, dan hitungan memakai `.tabular` agar kolom angka rata.

## Layout

- **Wadah portal** (`.shell`): lebar penuh di ponsel, maksimum 1440px (90rem), padding samping 16 / 24 / 40px pada <640 / ≥640 / ≥1024px.
- **Wadah aplikasi:** konten mengisi seluruh area di samping sidebar (sidebar 256px muncul mulai 1024px), maksimum 1760px, padding samping 16 / 24 / 32 / 48px. Form sempit (`max-w-xl`/`max-w-2xl`) rata kiri, tidak dipusatkan.
- **Navigasi ponsel:** bilah bawah lima slot (empat menu utama + "Lainnya" yang membuka laci dari bawah); konten diberi ruang bawah 112px.
- **Breakpoint:** 640px (`sm`) untuk mengembalikan tombol dan filter ke ukuran ringkas, 768px (`md`) untuk menu portal dan tabel pembanding, 1024px (`lg`) untuk sidebar dan kolom samping, 1280px (`xl`) dan 1536px (`2xl`) untuk grid yang lebih rapat.
- **Ritme:** skala 4px. Jarak dalam grup 8–16px, antar grup 24px, antar seksi portal 48–64px. Padding kartu 20px naik ke 24px.
- **Kolom samping:** templat grid selalu `minmax(0,1fr)` plus kolom tetap (340–400px); setiap item grid boleh menyusut (`min-width: 0`) agar tabel lebar tidak mendorong halaman.

### Named Rules
**The Full-Width Phone Rule.** Di bawah 640px, tombol aksi dan filter membentang rata penuh (`.actions`, `.filters`), sedangkan deret chip bergeser horizontal (`.chip-row`). Tidak ada tombol yang lebarnya acak.

**The Data Is the Hero Rule.** Bagian pembuka portal adalah denah kavling asli beserta legendanya, bukan foto, render, atau deretan angka dekoratif.

## Elevation & Depth

Sistem ini datar dan bergaris. Kedalaman dibentuk dari lapisan warna: kertas → permukaan putih → border **Garis** 1px. Bayangan hanya untuk benda yang benar-benar mengambang di atas halaman.

**Shadow Vocabulary**
- **Bingkai denah** (`0 24px 48px -24px rgb(16 40 31 / 0.25)`): pratinjau denah di hero beranda.
- **Panel bawah** (`0 -8px 32px -8px rgb(16 40 31 / 0.3)`): panel detail kavling yang naik dari bawah di ponsel.
- **Menu tarik** (`shadow-lg` dengan warna tinta 5%): dropdown akun di topbar.
- **Kaca topbar:** header lengket memakai latar kertas 90% + `backdrop-blur` agar konten yang tergulir tetap terbaca. Ini satu-satunya pemakaian blur.

### Named Rules
**The Flat Until It Floats Rule.** Kartu, tabel, dan daftar tidak pernah diberi bayangan. Bayangan hanya untuk elemen yang menutupi konten lain (panel bawah, dropdown, pratinjau denah), selalu dengan offset vertikal dan blur lembut, tidak pernah halo tanpa offset.

## Shapes

Sudut membulat sedang dan konsisten berdasarkan ukuran benda:
- **8px:** tombol kecil, sel kavling di denah (melalui SVG).
- **12px:** tombol, input, flash message, item menu.
- **16px:** kartu, tabel, daftar, deret angka.
- **24px:** bingkai denah di hero, laci menu ponsel (sudut atas).
- **Penuh (pill):** chip status, badge, chip filter, avatar.

Border selalu 1px **Garis**; border putus-putus hanya untuk keadaan kosong dan form "tambah baru". Tidak ada bilah warna di satu sisi kotak.

## Components

### Buttons
Tegas dan bisa diketuk dengan jempol.
- **Bentuk:** sudut 12px, padding 10px × 16px, label 0.875rem tebal 600, ikon 16px di kiri, teks tidak pernah membungkus. Ukuran besar 14px × 16px (24px mulai 640px), teks 1rem. Ukuran kecil 6px × 12px, sudut 8px, teks 0.75rem.
- **Primary:** Hijau Hutan dengan teks putih; hover Hutan Dalam.
- **Secondary:** putih, border Garis; hover border Lumut (#7fa98e) dan latar Kabut Hutan.
- **Accent:** Terakota, untuk ajakan yang jarang dipakai.
- **Ghost:** teks Tinta Lembut, hover latar Kertas Tua.
- **Danger:** putih, border merah-200, teks merah-700.
- **Status:** fokus memakai cincin Terakota 2px offset 2px; nonaktif opasitas 50% dan kursor dilarang.

### Chips & Badges
Pil kecil 0.75rem tebal 600, padding 2px × 10px. Chip status kavling memakai titik 6px berwarna status di depan label. Badge netral memakai Kertas Tua, badge hijau memakai Kabut Hutan dengan cincin Embun Hutan. Chip filter dibuat lebih besar (padding 6px × 12px, border), dan yang aktif berlatar Tinta dengan teks putih.

### Cards, Lists & Stat Strips
Permukaan putih, border Garis, sudut 16px, tanpa bayangan.
- **Kartu** (`.card`, padding 20px naik ke 24px) untuk satu objek atau form.
- **Daftar** (`.list-card` + `.list-row`): satu permukaan dengan pemisah garis, baris diberi hover Kabut Hutan 60%. Dipakai untuk tagihan, pengaduan, pengumuman, peminat, dan reservasi. Kartu tidak pernah ditumpuk satu per item.
- **Deret angka** (`.stat-grid`): satu permukaan bersudut 16px yang dibelah celah 1px berwarna Garis, berisi sel stat (label 0.75rem, angka Figure, keterangan 0.75rem). Dua kolom di ponsel, empat mulai 1024–1280px.
- **Keadaan kosong:** border putus-putus, ikon dalam lingkaran Kertas Tua, judul tebal, satu kalimat petunjuk, satu tombol.

### Inputs
Putih, border Garis, sudut 12px, padding 10px × 14px, teks 0.875rem, placeholder Tinta Lembut 60%. Saat fokus: border Daun (#3d7a5c) + cincin 2px Embun Hutan. Saat galat: border merah-400 + pesan merah-700 0.75rem di bawah. Label di atas field (0.875rem, 500); tanda wajib berupa bintang Terakota.

### Tables
Dibungkus `.table-wrap` (putih, border, sudut 16px, gulir horizontal). Kepala tabel berlatar Kertas 60% dengan label kapital 0.75rem. Sel berpadding 12px × 16px dengan garis Garis 70%, dan baris diberi hover Kabut Hutan 40%. Kolom pertama tidak membungkus; angka rata kanan dan tabular.

### Navigation
- **Sidebar desktop:** putih, 256px, label grup kapital 11px Tinta Lembut. Item 0.875rem tebal 600 dengan ikon 18px; item aktif berlatar Hijau Hutan penuh dengan teks putih.
- **Topbar:** lengket, latar kaca Kertas.
- **Ponsel:** bilah bawah putih 95% dengan ikon 22px dan label 11px; item aktif berwarna Hijau Hutan. "Lainnya" membuka laci dari bawah bersudut 24px dengan menu dua kolom.
- **Portal publik:** header lengket dengan tautan pil (yang aktif berlatar Kabut Hutan) dan footer Hutan Malam.

### Signature: Denah Kavling
SVG berukuran 1000×760: blok A–E berupa barisan kavling di antara jalan bergaris putus-putus, fasilitas di kolom kanan, dan latar hijau pucat.
- **Warna kavling:** mengikuti The Three-Status Rule.
- **Interaksi:** hover/fokus memberi garis Tinta 2.5px; kavling terpilih bergaris Terakota 3.5px.
- **Perubahan realtime:** kavling berdenyut dua kali (garis Terakota menipis selama 1.4s); denyut dimatikan saat `prefers-reduced-motion`.
- **Ponsel:** denah bisa digeser horizontal (lebar minimum 640px), dan detail kavling naik sebagai panel dari bawah.
- **Legenda:** selalu berupa titik berwarna dan jumlahnya ("● 30 tersedia").

### Signature: Kartu Unit
Kartu ringkas tanpa gambar: kode unit 1.25rem tebal 800 berwarna Hutan Dalam, chip status di kanan atas, baris tipe dan blok, harga Figure, baris luas tanah/bangunan/kamar 0.75rem, lalu label stok dan bilah progres 6px di bagian bawah. Bilah progres berwarna Terakota sampai 100%, lalu hijau Tersedia.

## Do's and Don'ts

### Do:
- **Do** tampilkan status kavling hanya dengan hijau #2e8b57, kuning #d39a14, dan abu #98a19b, beserta latar lembutnya.
- **Do** gunakan `.shell` untuk wadah portal dan biarkan panel aplikasi mengisi lebar di samping sidebar.
- **Do** buat tombol dan filter rata penuh di bawah 640px dengan `.actions` / `.filters`, dan geser deret chip dengan `.chip-row`.
- **Do** kelompokkan item sejenis dalam satu `.list-card` dan angka ringkasan dalam satu `.stat-grid`.
- **Do** pakai Terakota #c8643b untuk fokus, pilihan, dan progres; pakai Hijau Hutan #1f4d3a untuk aksi utama.
- **Do** tulis setiap angka uang dan hitungan dengan `.tabular`, dan Rupiah dalam format Indonesia.
- **Do** beri bayangan hanya pada elemen yang mengambang, dengan offset vertikal dan blur lembut.

### Don't:
- **Don't** menaruh label kecil berhuruf kapital (kicker) di atas judul.
- **Don't** mengisi kartu dengan ilustrasi rumah, foto stok, atau render yang bukan unit asli.
- **Don't** menyusun deretan kartu identik ikon + judul + teks sebagai struktur halaman, atau menumpuk satu kartu per item daftar.
- **Don't** menampilkan angka besar dekoratif yang tidak berasal dari data pengelola.
- **Don't** memberi bayangan pada kartu, tabel, atau daftar yang diam di tempat.
- **Don't** memakai warna status untuk makna lain, atau merah untuk apa pun selain tunggakan, galat, dan hapus.
- **Don't** memusatkan form sempit di tengah area aplikasi yang lebar; ratakan kiri sejajar judul halaman.
