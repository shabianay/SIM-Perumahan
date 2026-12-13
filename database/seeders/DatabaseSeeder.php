<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Bill;
use App\Models\CashTransaction;
use App\Models\ConstructionUpdate;
use App\Models\Facility;
use App\Models\HouseType;
use App\Models\Lead;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Resident;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\TicketActivity;
use App\Models\Unit;
use App\Models\User;
use App\Services\BillingService;
use App\Services\Payments\PaymentService;
use Faker\Factory as Faker;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Data uji coba: satu perumahan, 100 unit rumah (blok A–E × 20).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create('id_ID');
        $faker->seed(2026);
        mt_srand(2026);

        Setting::put(Setting::DEFAULTS);

        // --- Pengguna staf (login: nomor HP + OTP)
        $admin = User::create(['name' => 'Rina Kusuma', 'phone' => '6281100000001', 'role' => 'super_admin']);
        $manager = User::create(['name' => 'Pak Hendra (Ketua RW)', 'phone' => '6281100000002', 'role' => 'pengelola']);
        $treasurer = User::create(['name' => 'Bu Sari (Bendahara)', 'phone' => '6281100000003', 'role' => 'bendahara']);
        $guard = User::create(['name' => 'Joko (Satpam)', 'phone' => '6281100000004', 'role' => 'keamanan']);
        $marketing = User::create(['name' => 'Dimas (Pemasaran)', 'phone' => '6281100000005', 'role' => 'pemasaran']);
        $guard2 = User::create(['name' => 'Ujang (Petugas lapangan)', 'phone' => '6281100000006', 'role' => 'keamanan']);

        // --- Tipe rumah & tarif IPL
        $t30 = HouseType::create(['name' => 'Tipe 30/60', 'land_area' => 60, 'building_area' => 30, 'bedrooms' => 2, 'bathrooms' => 1, 'ipl_amount' => 100_000,
            'description' => 'Rumah satu lantai yang ringkas untuk keluarga muda. Dua kamar tidur, ruang tamu menyatu dengan ruang keluarga, dan carport untuk satu mobil.']);
        $t36 = HouseType::create(['name' => 'Tipe 36/72', 'land_area' => 72, 'building_area' => 36, 'bedrooms' => 2, 'bathrooms' => 1, 'ipl_amount' => 125_000,
            'description' => 'Tipe paling diminati: dua kamar tidur, dapur terpisah, dan taman belakang yang masih bisa dikembangkan.']);
        $t45 = HouseType::create(['name' => 'Tipe 45/90', 'land_area' => 90, 'building_area' => 45, 'bedrooms' => 3, 'bathrooms' => 2, 'ipl_amount' => 150_000,
            'description' => 'Tiga kamar tidur dan dua kamar mandi di lahan 90 m², cocok untuk keluarga yang sedang bertumbuh.']);
        $blockTypes = ['A' => $t36, 'B' => $t36, 'C' => $t30, 'D' => $t45, 'E' => $t30];

        // --- 100 unit + koordinat site plan (viewBox 1000×760) + koordinat peta
        $centerLat = (float) Setting::get('estate_lat');
        $centerLng = (float) Setting::get('estate_lng');
        $units = collect();
        foreach (array_keys($blockTypes) as $b => $block) {
            for ($n = 1; $n <= 20; $n++) {
                $row = $n <= 10 ? 0 : 1;
                $col = ($n - 1) % 10;
                $x = 40 + $col * 64;
                $y = 40 + $b * 142 + $row * 50;

                [$sales, $stock, $progress] = $this->salesProfile($block, $n);

                $units->push(Unit::create([
                    'code' => Unit::makeCode($block, (string) $n),
                    'block' => $block,
                    'number' => (string) $n,
                    'house_type_id' => $blockTypes[$block]->id,
                    'price' => config('sim.unit.default_price'),
                    'sales_status' => $sales,
                    'stock_status' => $stock,
                    'occupancy_status' => 'kosong',
                    'construction_progress' => $progress,
                    'progress_updated_at' => now()->subDays(mt_rand(1, 20)),
                    'latitude' => round($centerLat + (380 - ($y + 24)) * 0.0000085, 7),
                    'longitude' => round($centerLng + (($x + 31) - 480) * 0.0000085, 7),
                    'plan_x' => $x, 'plan_y' => $y, 'plan_w' => 60, 'plan_h' => 46,
                    'updated_by' => $admin->id,
                ]));
            }
        }

        // --- Progres pembangunan untuk unit indent / dipesan
        foreach ($units->where('stock_status', 'indent') as $unit) {
            $steps = collect([10, 25, 40, 55, 70, 85])->filter(fn ($p) => $p <= $unit->construction_progress)->values();
            if ($steps->isEmpty() && $unit->construction_progress > 0) {
                $steps = collect([$unit->construction_progress]);
            }
            $notes = [10 => 'Pondasi & sloof selesai', 25 => 'Pemasangan kolom struktur', 40 => 'Dinding bata naik', 55 => 'Ring balok & rangka atap', 70 => 'Atap terpasang, mulai plester', 85 => 'Kusen, instalasi listrik & air'];
            foreach ($steps as $i => $p) {
                ConstructionUpdate::create([
                    'unit_id' => $unit->id, 'percent' => $p, 'note' => $notes[$p] ?? 'Pembaruan progres',
                    'reported_at' => now()->subWeeks(($steps->count() - $i) * 2)->toDateString(), 'user_id' => $admin->id,
                ]);
            }
            if ($steps->isNotEmpty() && $steps->last() !== $unit->construction_progress) {
                ConstructionUpdate::create(['unit_id' => $unit->id, 'percent' => $unit->construction_progress, 'note' => 'Pembaruan progres', 'reported_at' => now()->subDays(3)->toDateString(), 'user_id' => $admin->id]);
            }
        }

        // --- Penghuni & kendaraan untuk unit terjual
        $sold = $units->where('sales_status', 'terjual')->values();
        $phoneSeq = 0;
        $plateSeq = 1000;
        foreach ($sold as $i => $unit) {
            $isDemo = $unit->code === 'A-01';
            $empty = ! $isDemo && $i % 17 === 5;
            $rented = ! $isDemo && ! $empty && $i % 9 === 4;

            $owner = Resident::create([
                'unit_id' => $unit->id,
                'name' => $isDemo ? 'Budi Santoso' : $faker->name(),
                'phone' => $isDemo ? '6281200000001' : '62812'.str_pad((string) (10000000 + ++$phoneSeq), 8, '0', STR_PAD_LEFT),
                'relation' => 'pemilik',
                'is_primary' => ! $rented,
                'nik' => '3201'.str_pad((string) mt_rand(0, 999999999999), 12, '0', STR_PAD_LEFT),
                'moved_in_at' => now()->subMonths(mt_rand(3, 30))->toDateString(),
            ]);

            if ($rented) {
                Resident::create([
                    'unit_id' => $unit->id, 'name' => $faker->name(), 'relation' => 'penyewa', 'is_primary' => true,
                    'phone' => '62813'.str_pad((string) (10000000 + ++$phoneSeq), 8, '0', STR_PAD_LEFT),
                    'moved_in_at' => now()->subMonths(mt_rand(1, 10))->toDateString(),
                ]);
            }

            if (! $empty) {
                $family = $isDemo ? ['Siti Aminah', 'Rafi Santoso'] : collect(range(1, mt_rand(1, 3)))->map(fn () => $faker->firstName().' '.Str::afterLast($owner->name, ' '))->all();
                foreach ($family as $name) {
                    Resident::create(['unit_id' => $unit->id, 'name' => $name, 'relation' => 'keluarga']);
                }
                $unit->vehicles()->create(['plate_number' => $isDemo ? 'B 1234 XYZ' : 'F '.(++$plateSeq).' '.strtoupper($faker->lexify('??')), 'type' => 'mobil', 'brand' => $faker->randomElement(['Toyota Avanza', 'Honda Brio', 'Daihatsu Xenia', 'Suzuki Ertiga', 'Mitsubishi Xpander']), 'color' => $faker->randomElement(['Hitam', 'Putih', 'Silver', 'Merah', 'Abu-abu'])]);
                if (mt_rand(0, 1) || $isDemo) {
                    $unit->vehicles()->create(['plate_number' => $isDemo ? 'F 4321 AB' : 'F '.(++$plateSeq).' '.strtoupper($faker->lexify('??')), 'type' => 'motor', 'brand' => $faker->randomElement(['Honda Beat', 'Yamaha NMAX', 'Honda Vario', 'Suzuki Nex']), 'color' => $faker->randomElement(['Hitam', 'Putih', 'Merah', 'Biru'])]);
                }
            }

            $unit->update(['occupancy_status' => $empty ? 'kosong' : ($rented ? 'disewa' : 'dihuni')]);

            // ~75% rumah punya akun warga; ~70% aktif bulan ini
            if ($isDemo || $i % 4 !== 3) {
                $primary = $rented ? $unit->residents()->where('relation', 'penyewa')->first() : $owner;
                $user = User::create(['name' => $primary->name, 'phone' => $primary->phone, 'role' => 'warga', 'data_consent_at' => now()->subMonths(2),
                    'last_active_at' => ($isDemo || $i % 5 !== 2) ? now()->subDays(mt_rand(0, 10)) : now()->subMonths(2)]);
                $primary->update(['user_id' => $user->id]);
            }
        }

        // --- Tagihan 3 bulan terakhir + pembayaran
        $billing = app(BillingService::class);
        $payments = app(PaymentService::class);
        $periods = [now()->subMonths(2)->format('Y-m'), now()->subMonth()->format('Y-m'), now()->format('Y-m')];

        CashTransaction::create(['type' => 'masuk', 'category' => 'Lain-lain', 'amount' => 6_500_000, 'transaction_date' => now()->subMonths(2)->startOfMonth()->toDateString(),
            'description' => 'Saldo awal kas dari pengurus periode sebelumnya', 'created_by' => $treasurer->id]);

        foreach ($periods as $pi => $period) {
            $billing->generate($period, notify: false);
            $isCurrent = $pi === 2;
            foreach (Bill::where('period', $period)->with('unit')->get() as $k => $bill) {
                $roll = mt_rand(1, 100);
                if ($bill->unit->code === 'A-01' && $isCurrent) {
                    continue; // demo warga: tagihan bulan ini belum dibayar
                }
                if (($isCurrent && $roll > 62) || (! $isCurrent && $roll > 92 - $pi * 4)) {
                    continue; // belum bayar / menunggak
                }
                $due = $bill->due_date->copy();
                $paidAt = $roll <= 80 ? $due->copy()->subDays(mt_rand(0, 8))->setTime(mt_rand(7, 21), mt_rand(0, 59)) : $due->copy()->addDays(mt_rand(1, 12))->setTime(mt_rand(7, 21), mt_rand(0, 59));
                if ($paidAt->isFuture()) {
                    $paidAt = now()->subHours(mt_rand(1, 48));
                }
                $method = ['qris', 'qris', 'va', 'va', 'tunai'][$k % 5];
                $payment = Payment::create([
                    'bill_id' => $bill->id, 'method' => $method, 'channel' => $method === 'va' ? ['bca', 'bni', 'bri'][$k % 3] : null,
                    'amount' => $bill->amount, 'status' => 'pending',
                    'gateway' => $method === 'tunai' ? null : 'simulator',
                    'external_id' => $method === 'tunai' ? null : 'IPL-'.$bill->id.'-'.Str::upper(Str::random(8)),
                    'recorded_by' => $method === 'tunai' ? $treasurer->id : null,
                ]);
                $payments->markPaid($payment, $paidAt, [], $method === 'tunai' ? $treasurer->id : null);
            }

            // pengeluaran rutin
            $month = \Carbon\Carbon::createFromFormat('Y-m-d', $period.'-01');
            foreach ([['Keamanan', 3_200_000, 'Honor 2 petugas keamanan', 1], ['Kebersihan', 1_500_000, 'Angkut sampah & petugas kebersihan', 3], ['Listrik & air fasum', 640_000, 'Token listrik PJU & pompa air balai warga', 5]] as [$cat, $amt, $desc, $day]) {
                if ($month->copy()->day($day)->isFuture()) {
                    continue;
                }
                CashTransaction::create(['type' => 'keluar', 'category' => $cat, 'amount' => $amt, 'transaction_date' => $month->copy()->day($day)->toDateString(), 'description' => $desc.' '.$month->translatedFormat('F'), 'created_by' => $treasurer->id]);
            }
        }
        CashTransaction::create(['type' => 'keluar', 'category' => 'Perbaikan', 'amount' => 1_850_000, 'transaction_date' => now()->subMonth()->day(18)->toDateString(), 'description' => 'Perbaikan saluran air depan Blok B', 'created_by' => $treasurer->id]);
        CashTransaction::create(['type' => 'keluar', 'category' => 'Kegiatan warga', 'amount' => 1_200_000, 'transaction_date' => now()->subMonths(2)->day(17)->toDateString(), 'description' => 'Lomba 17-an anak (sisa tagihan konsumsi)', 'created_by' => $treasurer->id]);
        CashTransaction::create(['type' => 'masuk', 'category' => 'Sewa fasilitas', 'amount' => 300_000, 'transaction_date' => now()->subMonth()->day(22)->toDateString(), 'description' => 'Sewa balai warga untuk acara keluarga', 'created_by' => $treasurer->id]);

        // --- Pengaduan
        $wargaUsers = User::where('role', 'warga')->with('resident.unit')->get();
        $demo = $wargaUsers->firstWhere('phone', '6281200000001');
        $tickets = [
            [$demo, 'listrik_air', 'Lampu jalan depan A-01 mati', 'Sudah tiga malam lampu PJU depan rumah mati, jalan jadi gelap.', 'Depan A-01', 'menunggu_konfirmasi', 4],
            [$wargaUsers[3], 'kebersihan', 'Sampah belum diangkut', 'Sampah di bak Blok A belum diangkut sejak Senin.', 'Bak sampah Blok A', 'dikerjakan', 2],
            [$wargaUsers[8], 'jalan', 'Jalan berlubang di tikungan Blok B', 'Lubang cukup dalam, berbahaya untuk motor saat hujan.', 'Tikungan Blok B–C', 'ditugaskan', 3],
            [$wargaUsers[12], 'keamanan', 'Orang asing mondar-mandir malam hari', 'Ada dua orang tidak dikenal berkeliling pukul 01.00.', 'Blok C', 'baru', 0],
            [$wargaUsers[20], 'fasilitas', 'Ring basket lapangan patah', 'Ring basket di lapangan serbaguna patah sebelah.', 'Lapangan serbaguna', 'baru', 1],
            [$wargaUsers[5], 'kebersihan', 'Saluran air mampet', 'Got depan rumah meluap saat hujan deras.', 'Depan A-08', 'ditutup', 12],
            [$wargaUsers[15], 'listrik_air', 'Air PDAM kecil', 'Debit air kecil sejak kemarin pagi.', 'Blok B', 'ditutup', 20],
        ];
        foreach ($tickets as $idx => [$reporter, $cat, $title, $desc, $loc, $status, $daysAgo]) {
            $created = now()->subDays($daysAgo)->subHours(mt_rand(1, 8));
            $ticket = Ticket::create([
                'number' => 'TKT-'.$created->format('ym').'-'.str_pad((string) ($idx + 1), 4, '0', STR_PAD_LEFT),
                'unit_id' => $reporter->resident?->unit_id, 'reporter_id' => $reporter->id,
                'category' => $cat, 'title' => $title, 'description' => $desc, 'location' => $loc, 'status' => $status,
                'sla_due_at' => $created->copy()->addHours(config("sim.ticket_categories.$cat.sla")),
                'created_at' => $created, 'updated_at' => $created,
            ]);
            TicketActivity::create(['ticket_id' => $ticket->id, 'user_id' => $reporter->id, 'action' => 'dibuat', 'created_at' => $created]);
            if ($status !== 'baru') {
                $ticket->update(['assignee_id' => $guard2->id, 'assigned_at' => $created->copy()->addHours(2)]);
                TicketActivity::create(['ticket_id' => $ticket->id, 'user_id' => $manager->id, 'action' => 'ditugaskan', 'note' => 'Kepada '.$guard2->name.'.', 'created_at' => $created->copy()->addHours(2)]);
            }
            if (in_array($status, ['dikerjakan', 'menunggu_konfirmasi', 'ditutup'], true)) {
                TicketActivity::create(['ticket_id' => $ticket->id, 'user_id' => $guard2->id, 'action' => 'dikerjakan', 'created_at' => $created->copy()->addHours(5)]);
            }
            if (in_array($status, ['menunggu_konfirmasi', 'ditutup'], true)) {
                $ticket->update(['resolved_at' => $created->copy()->addHours(20)]);
                TicketActivity::create(['ticket_id' => $ticket->id, 'user_id' => $guard2->id, 'action' => 'selesai_dikerjakan', 'note' => 'Sudah diperbaiki/ditangani.', 'created_at' => $created->copy()->addHours(20)]);
            }
            if ($status === 'ditutup') {
                $ticket->update(['closed_at' => $created->copy()->addHours(30)]);
                TicketActivity::create(['ticket_id' => $ticket->id, 'user_id' => $reporter->id, 'action' => 'dikonfirmasi', 'created_at' => $created->copy()->addHours(30)]);
            }
        }

        // --- Pengumuman
        Announcement::create(['title' => 'Kerja bakti bersih saluran air', 'body' => "Menjelang puncak musim hujan, kita adakan kerja bakti membersihkan saluran air.\n\nHari Minggu pukul 07.00, kumpul di balai warga. Mohon membawa cangkul atau sapu lidi. Konsumsi disediakan pengurus.", 'target' => 'semua', 'is_pinned' => true, 'author_id' => $manager->id, 'published_at' => now()->subDays(2)]);
        Announcement::create(['title' => 'IPL kini bisa dibayar lewat QRIS & virtual account', 'body' => "Mulai bulan ini iuran IPL bisa dibayar langsung dari aplikasi lewat QRIS atau virtual account. Status lunas dan kuitansi muncul otomatis.\n\nPembayaran tunai tetap bisa diserahkan ke bendahara di balai warga setiap Sabtu pukul 09.00–12.00.", 'target' => 'semua', 'author_id' => $treasurer->id, 'published_at' => now()->subDays(12)]);
        Announcement::create(['title' => 'Pemadaman air Blok B hari Kamis', 'body' => 'Ada perbaikan pipa utama di Blok B. Air akan mati pukul 09.00–14.00. Mohon menampung air secukupnya.', 'target' => 'blok', 'block' => 'B', 'author_id' => $manager->id, 'published_at' => now()->subDays(5)]);
        Announcement::create(['title' => 'Jadwal ronda bulan ini', 'body' => 'Jadwal ronda sudah dibagikan per blok. Warga Blok A bertugas setiap Senin & Kamis.', 'target' => 'blok', 'block' => 'A', 'author_id' => $manager->id, 'published_at' => now()->subDays(8)]);

        // --- Peminat
        $available = $units->whereIn('sales_status', ['tersedia', 'dipesan'])->values();
        foreach ([['Andika Pratama', 'baru', 'Apakah bisa survei hari Sabtu?'], ['Maya Puspita', 'baru', null], ['Yoga Saputra', 'dihubungi', 'Minta info cicilan bank.'], ['Rahma Aulia', 'survei', 'Ingin melihat unit yang sudah ready.'], ['Fajar Nugroho', 'tidak_berminat', null], ['Nadia Putri', 'baru', 'Unit hook masih ada?']] as $j => [$name, $status, $msg]) {
            Lead::create(['unit_id' => $available[$j * 3]->id, 'name' => $name, 'phone' => '62857'.str_pad((string) (2000000 + $j), 8, '0', STR_PAD_LEFT), 'message' => $msg,
                'source' => $j % 2 ? 'whatsapp' : 'formulir', 'consent_at' => now()->subDays($j), 'status' => $status,
                'assigned_to' => $status === 'baru' ? null : $marketing->id, 'contacted_at' => $status === 'baru' ? null : now()->subDays($j)->addHours(3),
                'created_at' => now()->subDays($j)]);
        }

        // --- Fasilitas
        $hall = Facility::create(['name' => 'Balai Warga', 'description' => 'Ruang serbaguna untuk rapat, pengajian, dan acara keluarga.', 'capacity' => 80]);
        $field = Facility::create(['name' => 'Lapangan Serbaguna', 'description' => 'Lapangan futsal/basket/bulu tangkis.', 'capacity' => 30]);
        Reservation::create(['facility_id' => $hall->id, 'user_id' => $wargaUsers[2]->id, 'unit_id' => $wargaUsers[2]->resident?->unit_id, 'start_at' => now()->addDays(3)->setTime(18, 0), 'end_at' => now()->addDays(3)->setTime(21, 0), 'purpose' => 'Syukuran rumah baru']);
        Reservation::create(['facility_id' => $field->id, 'user_id' => $demo->id, 'unit_id' => $demo->resident?->unit_id, 'start_at' => now()->addDays(2)->setTime(16, 0), 'end_at' => now()->addDays(2)->setTime(18, 0), 'purpose' => 'Futsal warga Blok A']);

        $this->command?->info('Data demo siap. Login OTP, contoh: super admin 081100000001, warga 081200000001.');
    }

    /** @return array{0:string,1:string,2:int} [status jual, stok, progres] */
    private function salesProfile(string $block, int $n): array
    {
        return match ($block) {
            'A', 'B' => ['terjual', 'ready', 100],
            'C' => $n <= 14 ? ['terjual', 'ready', 100] : ($n <= 17 ? ['dipesan', 'ready', 100] : ['tersedia', 'ready', 100]),
            'D' => $n <= 6 ? ['terjual', 'ready', 100] : ($n <= 10 ? ['dipesan', $n <= 8 ? 'ready' : 'indent', $n <= 8 ? 100 : 85] : ['tersedia', $n <= 14 ? 'ready' : 'indent', $n <= 14 ? 100 : 70 - ($n - 15) * 8]),
            default => $n <= 3 ? ['dipesan', 'indent', 55] : ['tersedia', 'indent', max(0, 60 - ($n - 4) * 4)],
        };
    }
}
