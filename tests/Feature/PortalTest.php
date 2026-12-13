<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\Resident;
use App\Models\Unit;
use App\Models\UnitHistory;
use App\Services\ResidentImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/** F-13 katalog, F-14 site plan, F-15 progres, F-16 minat, F-02 impor. */
class PortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->estate(sold: 3, available: 2);
    }

    public function test_catalog_filters_can_be_combined(): void
    {
        $this->unit('A-05')->update(['price' => 175_000_000]);

        $this->get('/katalog?status=tersedia&stock=indent&max_price=160000000')
            ->assertOk()->assertSee('A-04')->assertDontSee('A-05')->assertDontSee('>A-01<', false);

        $this->get('/unit/A-04')->assertOk()->assertSee('Rp160.000.000')->assertSee('72 m²')->assertSee('36 m²');
    }

    public function test_public_status_feed_has_no_resident_data_and_supports_etag(): void
    {
        $this->resident('A-01');
        Resident::where('unit_id', $this->unit('A-01')->id)->update(['name' => 'Rahasia Pribadi']);

        $res = $this->getJson('/api/units/status')->assertOk();
        $this->assertStringNotContainsString('Rahasia', $res->getContent());
        $this->assertStringNotContainsString('62', json_encode(collect($res->json('units'))->pluck('code')));
        $this->get('/unit/A-01')->assertDontSee('Rahasia Pribadi');

        $this->get('/api/units/status', ['If-None-Match' => $res->headers->get('ETag')])->assertStatus(304);
    }

    public function test_admin_status_change_is_tracked_and_published(): void
    {
        $admin = $this->staff('super_admin');
        $unit = $this->unit('A-04');
        $before = $this->getJson('/api/units/status')->headers->get('ETag');

        $this->actingAs($admin)->put("/admin/unit/{$unit->id}/penjualan", [
            'sales_status' => 'dipesan', 'stock_status' => 'indent', 'price' => 165_000_000, 'house_type_id' => $this->type->id,
            'is_published' => 1, 'plan_x' => 40, 'plan_y' => 40, 'plan_w' => 60, 'plan_h' => 46,
        ])->assertRedirect();

        $this->assertSame(2, UnitHistory::where('unit_id', $unit->id)->count()); // status + harga
        $this->assertSame($admin->id, $unit->fresh()->updated_by);

        $after = $this->getJson('/api/units/status');
        $this->assertNotSame($before, $after->headers->get('ETag'));
        $this->assertSame('dipesan', collect($after->json('units'))->firstWhere('code', 'A-04')['sales_status']);
    }

    public function test_only_super_admin_can_change_sales_data(): void
    {
        $unit = $this->unit('A-04');
        $this->actingAs($this->staff('pengelola'))->put("/admin/unit/{$unit->id}/penjualan", ['sales_status' => 'terjual'])->assertForbidden();
    }

    public function test_progress_update_records_percentage_photo_and_date(): void
    {
        Storage::fake('public');
        $unit = $this->unit('A-04');

        $this->actingAs($this->staff('super_admin'))->post("/admin/unit/{$unit->id}/progres", [
            'percent' => 100, 'reported_at' => today()->toDateString(), 'note' => 'Serah terima', 'photo' => UploadedFile::fake()->image('p.jpg'),
        ])->assertRedirect();

        $unit->refresh();
        $this->assertSame(100, $unit->construction_progress);
        $this->assertSame('ready', $unit->stock_status); // indent → ready otomatis saat 100%
        $this->assertNotNull($unit->progress_updated_at);
        $this->get('/unit/A-04')->assertSee('Serah terima')->assertSee('100%');
    }

    public function test_lead_requires_consent_and_records_unit(): void
    {
        $this->post('/unit/A-04/minat', ['name' => 'Andi', 'phone' => '0812345678'])->assertSessionHasErrors('consent');
        $this->post('/unit/A-04/minat', ['name' => 'Andi', 'phone' => '0812345678', 'consent' => '1'])->assertRedirect();

        $lead = Lead::firstOrFail();
        $this->assertSame($this->unit('A-04')->id, $lead->unit_id);
        $this->assertNotNull($lead->consent_at);

        $this->post('/unit/A-04/minat', ['name' => 'Budi', 'phone' => '0812345679', 'consent' => '1', 'channel' => 'whatsapp'])
            ->assertRedirectContains('wa.me');
    }

    public function test_excel_import_creates_owner_tenant_family_and_vehicles(): void
    {
        $book = app(ResidentImporter::class)->template(); // berisi 2 baris contoh: A-1 dihuni, A-2 disewa
        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        (new Xlsx($book))->save($path);

        $this->actingAs($this->staff('pengelola'))->post('/admin/unit/impor', [
            'file' => new UploadedFile($path, 'warga.xlsx', null, null, true),
        ])->assertRedirect();

        $a1 = $this->unit('A-01')->load('residents', 'vehicles');
        $this->assertSame('Budi Santoso', $a1->owner->name);
        $this->assertCount(2, $a1->residents->where('relation', 'keluarga'));
        $this->assertSame(['B 1234 XYZ', 'F 4321 AB'], $a1->vehicles->pluck('plate_number')->sort()->values()->all());
        $this->assertSame('3201010101010001', $a1->owner->nik); // terenkripsi di DB, terbaca kembali

        $a2 = $this->unit('A-02');
        $this->assertNotNull($a2->owner);
        $this->assertSame('Andi Wijaya', $a2->tenant->name);
        $this->assertTrue($a2->tenant->is_primary);
        $this->assertSame(5, Unit::count()); // tidak ada unit baru (A-1, A-2 sudah ada)
        $this->assertNotNull($a2->tenant->user_id); // akun dibuat (buat_akun = ya)
    }
}
