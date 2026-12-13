<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\HouseType;
use App\Models\Resident;
use App\Models\Unit;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Throwable;

/**
 * F-02: impor data unit & warga dari Excel. Satu unit bisa punya pemilik dan penyewa.
 */
class ResidentImporter
{
    public const COLUMNS = [
        'blok', 'nomor', 'tipe_rumah', 'status_huni', 'nama_pemilik', 'hp_pemilik', 'nik_pemilik',
        'nama_penyewa', 'hp_penyewa', 'anggota_keluarga', 'kendaraan', 'buat_akun',
    ];

    public function __construct(private ResidentService $residents) {}

    public function template(): Spreadsheet
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle('Data Warga');
        $sheet->fromArray(self::COLUMNS, null, 'A1');
        $sheet->fromArray([
            ['A', '1', HouseType::value('name') ?? 'Tipe 36/72', 'dihuni', 'Budi Santoso', '081234567890', '3201010101010001', '', '', 'Siti Aminah; Rafi Santoso', 'B 1234 XYZ/mobil/Toyota Avanza/Hitam; F 4321 AB/motor/Honda Beat/Merah', 'ya'],
            ['A', '2', HouseType::value('name') ?? 'Tipe 36/72', 'disewa', 'Dewi Lestari', '081298765432', '', 'Andi Wijaya', '081377788899', '', '', 'ya'],
        ], null, 'A2');
        $sheet->getStyle('A1:L1')->getFont()->setBold(true);
        $sheet->getStyle('A1:L1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E8EFE9');
        foreach (range('A', 'L') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $help = $book->createSheet()->setTitle('Petunjuk');
        $help->fromArray([
            ['Kolom', 'Keterangan'],
            ['blok, nomor', 'Wajib. Unit yang belum ada akan dibuat.'],
            ['tipe_rumah', 'Nama tipe rumah persis seperti di sistem: '.HouseType::pluck('name')->implode(', ')],
            ['status_huni', 'kosong / dihuni / disewa'],
            ['nama_pemilik, hp_pemilik, nik_pemilik', 'Data pemilik. NIK disimpan terenkripsi.'],
            ['nama_penyewa, hp_penyewa', 'Isi bila unit disewa.'],
            ['anggota_keluarga', 'Pisahkan dengan titik koma (;).'],
            ['kendaraan', 'Format: PLAT/jenis/merek/warna, pisahkan dengan titik koma. Jenis: mobil atau motor.'],
            ['buat_akun', '"ya" untuk membuat akun aplikasi (login OTP) bagi pemilik & penyewa.'],
        ]);
        $help->getColumnDimension('A')->setWidth(38);
        $help->getColumnDimension('B')->setWidth(90);
        $book->setActiveSheetIndex(0);

        return $book;
    }

    /** @return array{units:int, residents:int, vehicles:int, accounts:int, errors:array<int,string>} */
    public function import(string $path): array
    {
        $rows = IOFactory::load($path)->getSheet(0)->toArray(null, true, true, false);
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($rows) ?? []);

        $missing = array_diff(['blok', 'nomor', 'tipe_rumah'], $header);
        if ($missing) {
            return ['units' => 0, 'residents' => 0, 'vehicles' => 0, 'accounts' => 0, 'errors' => [1 => 'Kolom wajib tidak ada: '.implode(', ', $missing)]];
        }

        $types = HouseType::all()->keyBy(fn ($t) => strtolower($t->name));
        $stats = ['units' => 0, 'residents' => 0, 'vehicles' => 0, 'accounts' => 0, 'errors' => []];

        foreach ($rows as $i => $raw) {
            $line = $i + 2;
            $row = array_combine($header, array_pad(array_map(fn ($v) => trim((string) $v), $raw), count($header), ''));
            if (($row['blok'] ?? '') === '' && ($row['nomor'] ?? '') === '') {
                continue;
            }

            try {
                DB::transaction(fn () => $this->importRow($row, $types, $stats));
            } catch (Throwable $e) {
                $stats['errors'][$line] = $e->getMessage();
            }
        }

        if ($stats['units'] > 0) {
            app(UnitService::class)->touchVersion(); // portal mengambil data unit terbaru
        }
        AuditLog::record('warga.impor', null, collect($stats)->except('errors')->all() + ['errors' => count($stats['errors'])]);

        return $stats;
    }

    private function importRow(array $row, $types, array &$stats): void
    {
        $type = $types[strtolower($row['tipe_rumah'] ?? '')] ?? null;
        if (! $type) {
            throw new \RuntimeException("Tipe rumah \"{$row['tipe_rumah']}\" tidak dikenal.");
        }
        $occupancy = strtolower($row['status_huni'] ?? '') ?: 'kosong';
        if (! array_key_exists($occupancy, config('sim.unit.occupancy_status'))) {
            throw new \RuntimeException("Status huni \"{$occupancy}\" tidak valid.");
        }

        $block = strtoupper($row['blok']);
        $number = ltrim($row['nomor'], '0') ?: '0';
        $unit = Unit::firstOrNew(['block' => $block, 'number' => $number]);
        $unit->fill([
            'code' => Unit::makeCode($block, $number),
            'house_type_id' => $type->id,
            'occupancy_status' => $occupancy,
        ]);
        if (! $unit->exists) {
            $unit->fill([
                'price' => config('sim.unit.default_price'),
                'sales_status' => ($row['nama_pemilik'] ?? '') !== '' ? 'terjual' : 'tersedia',
                'stock_status' => 'ready',
                'construction_progress' => 100,
            ]);
        }
        $unit->save();
        $stats['units']++;

        $makeAccount = in_array(strtolower($row['buat_akun'] ?? ''), ['ya', 'y', 'yes', '1'], true);

        foreach (['pemilik' => ['nama_pemilik', 'hp_pemilik', 'nik_pemilik'], 'penyewa' => ['nama_penyewa', 'hp_penyewa', null]] as $relation => [$nameCol, $phoneCol, $nikCol]) {
            if (($row[$nameCol] ?? '') === '') {
                continue;
            }
            $resident = Resident::updateOrCreate(
                ['unit_id' => $unit->id, 'relation' => $relation],
                array_filter([
                    'name' => $row[$nameCol],
                    'phone' => User::normalizePhone($row[$phoneCol] ?? null),
                    'nik' => $nikCol ? (($row[$nikCol] ?? '') ?: null) : null,
                    'is_primary' => $relation === ($occupancy === 'disewa' ? 'penyewa' : 'pemilik'),
                ], fn ($v) => $v !== null),
            );
            $stats['residents']++;

            if ($makeAccount && $resident->phone && ! $resident->user_id) {
                $this->residents->grantAccess($resident);
                $stats['accounts']++;
            }
        }

        if (($row['anggota_keluarga'] ?? '') !== '') {
            $unit->residents()->where('relation', 'keluarga')->delete();
            foreach (array_filter(array_map('trim', explode(';', $row['anggota_keluarga']))) as $name) {
                $unit->residents()->create(['name' => $name, 'relation' => 'keluarga']);
                $stats['residents']++;
            }
        }

        foreach (array_filter(array_map('trim', explode(';', $row['kendaraan'] ?? ''))) as $spec) {
            [$plate, $vtype, $brand, $color] = array_pad(array_map('trim', explode('/', $spec)), 4, null);
            $plate = Vehicle::normalizePlate((string) $plate);
            $vtype = strtolower((string) $vtype) ?: 'mobil';
            if (! array_key_exists($vtype, config('sim.vehicle_types'))) {
                throw new \RuntimeException("Jenis kendaraan \"{$vtype}\" tidak valid untuk {$plate}.");
            }
            $unit->vehicles()->updateOrCreate(['plate_number' => $plate], ['type' => $vtype, 'brand' => $brand, 'color' => $color]);
            $stats['vehicles']++;
        }
    }
}
