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

<!-- impeccable:design-map -->
Name: SIM Perumahan
Colors: primary: forest #1f4d3a; secondary: clay #c8643b; neutral: paper #f5f2ea; status: lot-available #2e8b57; neutral: ink #1d2420; neutral: line #ddd7c9; status: lot-booked #d39a14 (+1 more in the sidecar)
Fonts: Plus Jakarta Sans (display, headline, title, body, label, figure)
Type sizes: display 3.75rem, headline 1.75rem, title 1.125rem, body 0.875rem, label 0.75rem, figure 1.5rem
Spacing: xs 4px, sm 8px, md 16px, lg 24px, xl 40px, section 64px
Radius: sm 8px, md 12px, lg 16px, xl 24px, full 9999px
North Star: "Papan Denah Kantor Pemasaran"
Rules:
- The Three-Status Rule. Hijau berarti tersedia, kuning berarti dipesan, abu berarti terjual, di setiap layar.
- The Clay Is a Pointer Rule. Terakota menandai sesuatu (fokus, pilihan, progres, harga): satu titik perhatian per area.
- The Merah Hanya untuk Uang Bermasalah Rule. Merah (`red-700`, oklch(50.5% 0.213 27.518)) khusus untuk tunggakan, galat, dan aksi hapus.
- The Heading Speaks Alone Rule. Tidak ada label kecil berhuruf kapital (kicker) di atas judul.
- The Tabular Money Rule. Setiap Rupiah, persentase, dan hitungan memakai `.tabular` agar kolom angka rata.
- The Full-Width Phone Rule. Di bawah 640px, tombol aksi dan filter membentang rata penuh (`.actions`, `.filters`), sedangkan deret chip bergeser horizontal (`.chip-row`).
- The Data Is the Hero Rule. Bagian pembuka portal adalah denah kavling asli beserta legendanya, bukan foto, render, atau deretan angka dekoratif.
- The Flat Until It Floats Rule. Kartu, tabel, dan daftar tidak pernah diberi bayangan.
Elevation:
- Bingkai denah: 0 24px 48px -24px rgb(16 40 31 / 0.25)
- Panel bawah: 0 -8px 32px -8px rgb(16 40 31 / 0.3)
- Menu tarik: shadow-lg
- Kaca topbar: header lengket memakai latar kertas 90% + backdrop-blur agar konten yang tergulir tetap terbaca.
Don't:
- Don't menaruh label kecil berhuruf kapital (kicker) di atas judul.
- Don't mengisi kartu dengan ilustrasi rumah, foto stok, atau render yang bukan unit asli.
- Don't menyusun deretan kartu identik ikon + judul + teks sebagai struktur halaman, atau menumpuk satu kartu per item daftar.
- Don't menampilkan angka besar dekoratif yang tidak berasal dari data pengelola.
- Don't memberi bayangan pada kartu, tabel, atau daftar yang diam di tempat.
- Don't memakai warna status untuk makna lain, atau merah untuk apa pun selain tunggakan, galat, dan hapus.
- Don't memusatkan form sempit di tengah area aplikasi yang lebar; ratakan kiri sejajar judul halaman.
Components (16): Buttons, Chips & Badges, Inputs, Tables, Navigation, Signature: Denah Kavling, Signature: Kartu Unit, Primary Button, Secondary Button, Accent Button, Input, Status Chips, Stat Strip, List Card, Unit Card, Bottom Navigation
Full: .impeccable/design-full.md (read a section when you need its detail)
