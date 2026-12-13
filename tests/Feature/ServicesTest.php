<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Facility;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** F-06 pengaduan, F-07 pengumuman, F-09 kas, F-11 fasilitas. */
class ServicesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->estate();
        Storage::fake('local');
    }

    public function test_ticket_lifecycle_with_number_assignee_status_and_sla(): void
    {
        $warga = $this->resident('A-01');
        $manager = $this->staff('pengelola');
        $officer = $this->staff('keamanan');

        $this->actingAs($warga)->post('/warga/pengaduan', [
            'category' => 'keamanan', 'title' => 'Lampu pos mati', 'description' => 'Sejak kemarin',
            'photo' => UploadedFile::fake()->image('foto.jpg'),
        ])->assertRedirect();

        $ticket = Ticket::firstOrFail();
        $this->assertMatchesRegularExpression('/^TKT-\d{4}-\d{4}$/', $ticket->number);
        $this->assertSame('baru', $ticket->status);
        $this->assertEqualsWithDelta(now()->addHours(12)->timestamp, $ticket->sla_due_at->timestamp, 5);
        Storage::disk('local')->assertExists($ticket->photo_path);

        $this->actingAs($manager)->post("/admin/pengaduan/{$ticket->id}/tugaskan", ['assignee_id' => $officer->id])->assertRedirect();
        $this->assertSame($officer->id, $ticket->fresh()->assignee_id);

        $this->actingAs($officer)->post("/admin/pengaduan/{$ticket->id}/kerjakan")->assertRedirect();
        $this->actingAs($officer)->post("/admin/pengaduan/{$ticket->id}/selesai", ['note' => 'Lampu diganti'])->assertRedirect();
        $this->assertSame('menunggu_konfirmasi', $ticket->fresh()->status);

        // belum beres → dikerjakan ulang
        $this->actingAs($warga)->post("/warga/pengaduan/{$ticket->id}/belum-beres", ['note' => 'Masih berkedip'])->assertRedirect();
        $this->assertSame('dikerjakan', $ticket->fresh()->status);
        $this->assertSame(1, $ticket->fresh()->reopen_count);

        $this->actingAs($officer)->post("/admin/pengaduan/{$ticket->id}/selesai", ['note' => 'Fitting diganti'])->assertRedirect();
        $this->actingAs($warga)->post("/warga/pengaduan/{$ticket->id}/konfirmasi")->assertRedirect();
        $this->assertSame('ditutup', $ticket->fresh()->status);
        $this->assertSame(7, $ticket->activities()->count());
    }

    public function test_officer_only_sees_assigned_tickets_and_other_residents_tickets_hidden(): void
    {
        $warga = $this->resident('A-01');
        $other = $this->resident('A-02');
        $this->actingAs($warga)->post('/warga/pengaduan', ['category' => 'kebersihan', 'title' => 'Sampah', 'description' => 'Menumpuk']);
        $ticket = Ticket::first();

        $this->actingAs($this->staff('keamanan'))->get("/admin/pengaduan/{$ticket->id}")->assertNotFound();
        $this->actingAs($other)->get("/warga/pengaduan/{$ticket->id}")->assertNotFound();
    }

    public function test_announcement_to_block_reaches_only_that_block(): void
    {
        Unit::create(['code' => 'B-01', 'block' => 'B', 'number' => '1', 'house_type_id' => $this->type->id, 'price' => 1, 'sales_status' => 'terjual']);
        $a = $this->resident('A-01');
        $b = $this->resident('B-01');

        $this->actingAs($this->staff('pengelola'))->post('/admin/pengumuman', ['title' => 'Air mati', 'body' => 'Blok B saja', 'target' => 'blok', 'block' => 'B'])->assertRedirect();
        $announcement = Announcement::firstOrFail();

        $this->assertSame(1, $b->notifications()->count());
        $this->assertSame(0, $a->notifications()->count());
        $this->actingAs($b)->get('/warga')->assertSee('Air mati');
        $this->actingAs($a)->get('/warga')->assertDontSee('Air mati');
        $this->actingAs($a)->get("/pengumuman/{$announcement->id}")->assertNotFound();
    }

    public function test_cash_expense_requires_proof_and_residents_see_monthly_report(): void
    {
        $treasurer = $this->staff('bendahara');
        $base = ['type' => 'keluar', 'category' => 'Kebersihan', 'amount' => 500000, 'transaction_date' => today()->toDateString(), 'description' => 'Angkut sampah'];

        $this->actingAs($treasurer)->post('/admin/kas', $base)->assertSessionHasErrors('proof');
        $this->actingAs($treasurer)->post('/admin/kas', $base + ['proof' => UploadedFile::fake()->image('nota.jpg')])->assertRedirect();

        $this->actingAs($this->resident('A-01'))->get('/laporan-kas')->assertOk()->assertSee('Angkut sampah')->assertSee('Rp500.000');
    }

    public function test_facility_reservation_conflicts_are_rejected(): void
    {
        $warga = $this->resident('A-01');
        $facility = Facility::create(['name' => 'Balai Warga']);
        $date = today()->addDay()->toDateString();

        $this->actingAs($warga)->post('/warga/fasilitas/reservasi', ['facility_id' => $facility->id, 'date' => $date, 'start' => '10:00', 'end' => '12:00', 'purpose' => 'Arisan'])->assertSessionHasNoErrors();
        $this->actingAs($warga)->post('/warga/fasilitas/reservasi', ['facility_id' => $facility->id, 'date' => $date, 'start' => '11:00', 'end' => '13:00', 'purpose' => 'Rapat'])->assertSessionHasErrors('start');
        $this->actingAs($warga)->post('/warga/fasilitas/reservasi', ['facility_id' => $facility->id, 'date' => $date, 'start' => '12:00', 'end' => '13:00', 'purpose' => 'Rapat'])->assertSessionHasNoErrors();

        $this->assertSame(2, Reservation::count());
    }
}
