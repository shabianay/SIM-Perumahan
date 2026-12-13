<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\CashTransaction;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\BillingService;
use App\Services\Payments\PaymentService;
use App\Services\Payments\SimulatorGateway;
use App\Services\ReminderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** F-03 tagihan, F-04 pembayaran, F-05 pengingat. */
class BillingPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->estate(sold: 3, available: 2);
    }

    public function test_generates_monthly_bills_by_house_type_without_duplicates(): void
    {
        $billing = app(BillingService::class);

        $first = $billing->generate('2026-12');
        $second = $billing->generate('2026-12');

        $this->assertSame(['created' => 3, 'skipped' => 0], $first); // hanya unit terjual
        $this->assertSame(['created' => 0, 'skipped' => 3], $second);
        $this->assertSame(3, Bill::where('period', '2026-12')->count());
        $this->assertSame(125_000, Bill::first()->amount);
        $this->assertSame('2026-12-10', Bill::first()->due_date->toDateString());
    }

    public function test_bendahara_generates_bills_from_panel(): void
    {
        $this->actingAs($this->staff('bendahara'))
            ->post('/admin/tagihan/generate', ['period' => now()->format('Y-m')])
            ->assertRedirect();
        $this->assertSame(3, Bill::count());
    }

    public function test_resident_pays_via_qris_and_gateway_marks_paid_once(): void
    {
        $warga = $this->resident('A-01');
        app(BillingService::class)->generate('2026-12');
        $bill = Bill::where('unit_id', $this->unit('A-01')->id)->first();

        // langkah 1–2: buka tagihan, pilih QRIS
        $this->actingAs($warga)->get("/warga/tagihan/{$bill->id}")->assertOk()->assertSee('QRIS');
        $this->actingAs($warga)->post("/warga/tagihan/{$bill->id}/bayar", ['method' => 'qris'])->assertRedirect();
        $payment = Payment::firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertNotEmpty($payment->qr_string);

        // langkah 3: gateway mengirim notifikasi lunas (dua kali, idempoten)
        $payload = ['external_id' => $payment->external_id, 'status' => 'paid', 'signature' => SimulatorGateway::sign($payment->external_id, 'paid')];
        $this->postJson('/webhooks/pembayaran', $payload)->assertOk();
        $this->postJson('/webhooks/pembayaran', $payload)->assertOk();

        $this->assertSame('lunas', $bill->fresh()->status);
        $this->assertNotNull($payment->fresh()->receipt_number);
        $this->assertSame(1, CashTransaction::where('payment_id', $payment->id)->count());
        $this->assertSame(125_000, (int) CashTransaction::sum('amount'));

        // status endpoint & kuitansi
        $this->actingAs($warga)->getJson("/warga/pembayaran/{$payment->id}/status")->assertJson(['status' => 'paid']);
        $this->actingAs($warga)->get("/kuitansi/{$payment->id}")->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        $this->postJson('/webhooks/pembayaran', ['external_id' => 'X', 'status' => 'paid', 'signature' => 'salah'])->assertForbidden();
    }

    public function test_virtual_account_requires_bank(): void
    {
        $warga = $this->resident('A-01');
        app(BillingService::class)->generate('2026-12');
        $bill = Bill::first();

        $this->actingAs($warga)->post("/warga/tagihan/{$bill->id}/bayar", ['method' => 'va'])->assertSessionHasErrors('channel');
        $this->actingAs($warga)->post("/warga/tagihan/{$bill->id}/bayar", ['method' => 'va', 'channel' => 'bca'])->assertRedirect();
        $this->assertNotEmpty(Payment::first()->va_number);
    }

    public function test_cash_payment_recorded_by_treasurer_follows_same_flow(): void
    {
        app(BillingService::class)->generate('2026-12');
        $bill = Bill::first();

        $this->actingAs($this->staff('bendahara'))->post("/admin/tagihan/{$bill->id}/tunai", ['paid_at' => today()->toDateString()])->assertRedirect();

        $this->assertSame('lunas', $bill->fresh()->status);
        $payment = Payment::first();
        $this->assertSame('tunai', $payment->method);
        $this->assertNotNull($payment->receipt_number);
        $this->assertSame(1, CashTransaction::count());
    }

    public function test_resident_cannot_see_other_units_bills_or_receipts(): void
    {
        $warga = $this->resident('A-01');
        app(BillingService::class)->generate('2026-12');
        $other = Bill::where('unit_id', $this->unit('A-02')->id)->first();
        $payment = app(PaymentService::class)->recordCash($other, $this->staff('bendahara'));

        $this->actingAs($warga)->get("/warga/tagihan/{$other->id}")->assertNotFound();
        $this->actingAs($warga)->get("/kuitansi/{$payment->id}")->assertForbidden();
    }

    public function test_reminders_follow_admin_schedule_and_are_not_repeated(): void
    {
        $warga = $this->resident('A-01');
        Setting::put(['reminder_days_before' => '3', 'reminder_days_after' => '1']);
        app(BillingService::class)->generate('2026-12', notify: false);
        $bill = Bill::where('unit_id', $this->unit('A-01')->id)->first();

        $reminders = app(ReminderService::class);
        $this->assertSame(3, $reminders->run($bill->due_date->copy()->subDays(3)));
        $this->assertSame(0, $reminders->run($bill->due_date->copy()->subDays(3)));
        $this->assertSame(0, $reminders->run($bill->due_date->copy()->subDays(2)));
        $this->assertSame(3, $reminders->run($bill->due_date->copy()->addDay()));
        $this->assertSame(2, $warga->notifications()->count());
    }
}
