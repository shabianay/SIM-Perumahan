@extends('layouts.public', ['title' => 'Kebijakan privasi'])

@section('content')
    <article class="shell max-w-[72ch] pt-8 sm:pt-12 lg:px-10">
        <h1 class="text-3xl font-extrabold tracking-tight">Kebijakan privasi</h1>
        <p class="mt-3 text-ink-soft">Kami mengelola data pribadi sesuai Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi.</p>

        <div class="mt-8 space-y-7 leading-relaxed text-ink">
            <section>
                <h2 class="section-title">Data yang kami kumpulkan</h2>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-ink-soft">
                    <li><strong class="text-ink">Pencari rumah:</strong> nama, nomor HP, email (opsional), dan unit yang diminati — hanya bila Anda mengisi formulir minat dan memberi persetujuan.</li>
                    <li><strong class="text-ink">Warga:</strong> nama, nomor HP, NIK (disimpan terenkripsi), anggota keluarga, kendaraan, tagihan, dan riwayat pembayaran.</li>
                </ul>
            </section>
            <section>
                <h2 class="section-title">Untuk apa data dipakai</h2>
                <p class="mt-2 text-ink-soft">Menghubungi peminat terkait unit yang dipilih; mengelola iuran, pengaduan, keamanan, dan informasi lingkungan bagi warga. Data tidak dijual atau dibagikan ke pihak lain di luar keperluan tersebut.</p>
            </section>
            <section>
                <h2 class="section-title">Siapa yang bisa melihat</h2>
                <p class="mt-2 text-ink-soft">Akses dibatasi menurut peran. Petugas keamanan hanya melihat nama, nomor unit, dan kendaraan. Portal publik tidak menampilkan data penghuni. Setiap transaksi dan perubahan penting dicatat dalam log audit.</p>
            </section>
            <section>
                <h2 class="section-title">Hak Anda</h2>
                <p class="mt-2 text-ink-soft">Anda dapat meminta akses, perbaikan, atau penghapusan data pribadi Anda dengan menghubungi pengelola melalui WhatsApp
                    <a class="font-semibold text-forest-700 underline" href="https://wa.me/{{ \App\Models\Setting::get('marketing_whatsapp') }}">{{ \App\Models\Setting::get('marketing_whatsapp') }}</a>.</p>
            </section>
        </div>
    </article>
@endsection
