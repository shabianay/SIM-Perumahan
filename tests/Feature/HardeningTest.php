<?php

namespace Tests\Feature;

use App\Events\UnitStatusUpdated;
use App\Models\Bill;
use App\Models\CashTransaction;
use App\Models\Facility;
use App\Models\OtpCode;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Models\User;
use App\Services\BillingService;
use App\Services\OtpService;
use App\Services\Payments\PaymentService;
use App\Services\UnitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Regresi perbaikan prioritas sedang dari audit. */
class HardeningTest extends TestCase
{
    use RefreshDatabase;

    private function bill(): Bill
    {
        $this->estate();
        app(BillingService::class)->generate('2026-12', notify: false);

        return Bill::first();
    }

    public function test_cash_payment_cannot_be_recorded_twice(): void
    {
        $bill = $this->bill();
        $treasurer = $this->staff('bendahara');

        $this->actingAs($treasurer)->post(route('admin.bills.cash', $bill), ['paid_at' => today()->toDateString()])->assertSessionHasNoErrors();
        // klik kedua dengan objek tagihan lama (belum tahu sudah lunas)
        try {
            app(PaymentService::class)->recordCash($bill, $treasurer);
            $this->fail('Pencatatan tunai kedua seharusnya ditolak.');
        } catch (ValidationException) {
        }

        $this->assertSame(1, Payment::where('status', 'paid')->count());
        $this->assertSame(1, CashTransaction::whereNotNull('payment_id')->count());
    }

    public function test_paying_a_bill_expires_its_other_payment_codes(): void
    {
        $bill = $this->bill();
        $payments = app(PaymentService::class);
        $qris = $payments->createOnline($bill, $this->staff('bendahara'), 'qris');

        $payments->recordCash($bill, $this->staff('bendahara'));

        $this->assertSame('expired', $qris->fresh()->status);
    }

    public function test_inactive_facility_cannot_be_reserved_and_past_reservation_cannot_be_cancelled(): void
    {
        $this->estate();
        $warga = $this->resident();
        $closed = Facility::create(['name' => 'Tutup', 'is_active' => false]);

        $this->actingAs($warga)->post(route('resident.facilities.store'), [
            'facility_id' => $closed->id, 'date' => today()->addDay()->toDateString(), 'start' => '08:00', 'end' => '10:00', 'purpose' => 'Rapat',
        ])->assertSessionHasErrors('facility_id');

        $open = Facility::create(['name' => 'Balai', 'is_active' => true]);
        $past = Reservation::create([
            'facility_id' => $open->id, 'user_id' => $warga->id, 'start_at' => now()->subDay(), 'end_at' => now()->subDay()->addHour(), 'purpose' => 'Arisan',
        ]);
        $this->actingAs($warga)->delete(route('resident.facilities.cancel', $past))->assertSessionHasErrors('reservation');
        $this->assertSame('disetujui', $past->fresh()->status);
    }

    public function test_hidden_units_are_not_broadcast_with_their_data(): void
    {
        $this->estate();
        $unit = $this->unit('A-04');
        $units = app(UnitService::class);
        $admin = $this->staff('super_admin');

        Event::fake([UnitStatusUpdated::class]);
        $units->update($unit, ['is_published' => false], $admin);
        Event::assertDispatched(UnitStatusUpdated::class, fn ($e) => $e->unit === ['code' => 'A-04', 'hidden' => true]);

        Event::fake([UnitStatusUpdated::class]);
        $units->update($unit->fresh(), ['price' => 123], $admin);
        Event::assertNotDispatched(UnitStatusUpdated::class);
    }

    public function test_otp_attempts_are_capped(): void
    {
        $code = app(OtpService::class)->issue('6281234567890');
        $wrong = $code === '111111' ? '222222' : '111111';

        foreach (range(1, 5) as $_) {
            $this->assertSame('Kode OTP salah.', app(OtpService::class)->verify('6281234567890', $wrong));
        }
        $this->assertSame('Terlalu banyak percobaan. Silakan minta kode baru.', app(OtpService::class)->verify('6281234567890', $code));
        $this->assertSame(5, OtpCode::first()->attempts);
    }

    public function test_remember_me_is_optional(): void
    {
        User::factory()->create(['phone' => '6281234567890']);
        $recaller = Auth::guard()->getRecallerName();

        $this->post('/masuk', ['phone' => '081234567890']); // tanpa centang
        $code = app(OtpService::class)->issue('6281234567890');
        $this->post('/masuk/verifikasi', ['code' => $code])->assertCookieMissing($recaller);
        $this->post('/keluar');

        $this->travel(11)->minutes();
        $this->post('/masuk', ['phone' => '081234567890', 'remember' => '1']);
        $code = app(OtpService::class)->issue('6281234567890');
        $this->post('/masuk/verifikasi', ['code' => $code])->assertCookie($recaller);
    }

    public function test_ticket_photos_are_private_and_access_checked(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->estate();
        $reporter = $this->resident('A-01');

        $this->actingAs($reporter)->post(route('resident.tickets.store'), [
            'category' => array_key_first(config('sim.ticket_categories')), 'title' => 'Lampu mati', 'description' => 'Lampu jalan mati.',
            'photo' => UploadedFile::fake()->image('lampu.jpg'),
        ]);
        $ticket = Ticket::first();

        Storage::disk('local')->assertExists($ticket->photo_path);
        Storage::disk('public')->assertMissing($ticket->photo_path);
        $this->actingAs($reporter)->get(route('files.ticket', $ticket))->assertOk();
        $this->actingAs($this->staff('pengelola'))->get(route('files.ticket', $ticket))->assertOk();
        $this->actingAs($this->resident('A-02'))->get(route('files.ticket', $ticket))->assertNotFound();
        $this->actingAs($this->staff('keamanan'))->get(route('files.ticket', $ticket))->assertNotFound(); // belum ditugaskan
    }

    public function test_pages_send_content_security_policy(): void
    {
        $this->estate();
        $csp = $this->get('/')->assertOk()->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringNotContainsString("'unsafe-inline' https://fonts", str_replace("style-src 'self' 'unsafe-inline' https://fonts", '', $csp));
        $this->assertStringContainsString("object-src 'none'", $csp);
    }

    public function test_dashboard_block_summary_uses_aggregates_correctly(): void
    {
        $bill = $this->bill();
        app(PaymentService::class)->recordCash($bill, $this->staff('bendahara'));

        $response = $this->actingAs($this->staff('pengelola'))->get(route('admin.dashboard', ['bulan' => '2026-12']))->assertOk();
        $row = $response->viewData('perBlock')->firstWhere('block', 'A');
        $this->assertSame(1, $row->paid);
        $this->assertSame(Bill::whereHas('unit', fn ($q) => $q->where('block', 'A'))->where('period', '2026-12')->count(), $row->bills);
    }
}
