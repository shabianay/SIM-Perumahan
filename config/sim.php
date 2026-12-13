<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi domain SIM Perumahan
|--------------------------------------------------------------------------
| Peran & hak akses mengikuti tabel "Pengguna dan hak akses" pada PRD.
| Super admin selalu lolos semua pemeriksaan (lihat AppServiceProvider).
*/

return [

    'roles' => [
        'super_admin' => 'Super Admin',
        'pengelola' => 'Pengelola / Pengurus',
        'bendahara' => 'Bendahara',
        'keamanan' => 'Petugas Keamanan',
        'warga' => 'Warga',
        'pemasaran' => 'Tim Pemasaran',
    ],

    // ability => peran yang boleh (super_admin otomatis boleh semua)
    'abilities' => [
        'dashboard.view' => ['pengelola', 'bendahara'],
        'units.view' => ['pengelola'],
        'units.manage' => ['pengelola'],          // penghuni, kendaraan, impor
        'units.sales' => [],                       // status jual, harga, progres: super admin
        'bills.manage' => ['bendahara'],
        'cash.manage' => ['bendahara'],
        'cash.report' => ['pengelola', 'bendahara', 'warga'],
        'tickets.manage' => ['pengelola'],
        'tickets.work' => ['pengelola', 'keamanan'], // bisa ditugaskan mengerjakan tiket
        'announcements.manage' => ['pengelola'],
        'security.lookup' => ['keamanan', 'pengelola'],
        'leads.manage' => ['pemasaran'],
        'facilities.manage' => ['pengelola'],
        'resident.portal' => ['warga'],
        'users.manage' => [],
        'settings.manage' => [],
        'audit.view' => [],
    ],

    'unit' => [
        'sales_status' => ['tersedia' => 'Tersedia', 'dipesan' => 'Dipesan', 'terjual' => 'Terjual'],
        'stock_status' => ['ready' => 'Ready stock', 'indent' => 'Indent'],
        'occupancy_status' => ['kosong' => 'Kosong', 'dihuni' => 'Dihuni pemilik', 'disewa' => 'Disewa'],
        'default_price' => 160_000_000,
    ],

    'resident_relations' => ['pemilik' => 'Pemilik', 'penyewa' => 'Penyewa', 'keluarga' => 'Anggota keluarga'],

    'vehicle_types' => ['mobil' => 'Mobil', 'motor' => 'Motor'],

    'bill_status' => ['belum_bayar' => 'Belum bayar', 'lunas' => 'Lunas'],

    'payment_methods' => ['qris' => 'QRIS', 'va' => 'Virtual Account', 'tunai' => 'Tunai'],

    'va_banks' => ['bca' => 'BCA', 'bni' => 'BNI', 'bri' => 'BRI', 'permata' => 'Permata'],

    // kategori pengaduan => SLA (jam)
    'ticket_categories' => [
        'kebersihan' => ['label' => 'Kebersihan & sampah', 'sla' => 48],
        'keamanan' => ['label' => 'Keamanan', 'sla' => 12],
        'fasilitas' => ['label' => 'Fasilitas umum', 'sla' => 72],
        'jalan' => ['label' => 'Jalan & drainase', 'sla' => 120],
        'listrik_air' => ['label' => 'Penerangan & air', 'sla' => 48],
        'lainnya' => ['label' => 'Lainnya', 'sla' => 96],
    ],

    'ticket_status' => [
        'baru' => 'Baru',
        'ditugaskan' => 'Ditugaskan',
        'dikerjakan' => 'Dikerjakan',
        'menunggu_konfirmasi' => 'Menunggu konfirmasi warga',
        'ditutup' => 'Ditutup',
    ],

    'cash_categories' => [
        'masuk' => ['Iuran IPL', 'Donasi', 'Sewa fasilitas', 'Lain-lain'],
        'keluar' => ['Kebersihan', 'Keamanan', 'Listrik & air fasum', 'Perbaikan', 'Kegiatan warga', 'Administrasi', 'Lain-lain'],
    ],

    'lead_status' => [
        'baru' => 'Baru',
        'dihubungi' => 'Sudah dihubungi',
        'survei' => 'Jadwal survei',
        'tidak_berminat' => 'Tidak berminat',
        'selesai' => 'Selesai',
    ],

    /*
     * Mode demo: kode OTP ditampilkan di layar dan daftar akun demo muncul di halaman masuk.
     * WAJIB false untuk perumahan sungguhan — siapa pun bisa masuk ke akun mana pun.
     */
    'demo' => (bool) env('SIM_DEMO', false),

    'otp' => [
        'driver' => env('OTP_DRIVER', 'log'),
        'ttl_minutes' => 5,
        'max_attempts' => 5,
    ],

    'payment' => [
        'gateway' => env('PAYMENT_GATEWAY', 'simulator'),
        'expiry_minutes' => 60,
    ],
];
