<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Payment;
use App\Models\Resident;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Regresi hasil audit keamanan. */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private function midtransPayment(): Payment
    {
        config(['sim.payment.gateway' => 'midtrans']);
        $this->estate();
        app(BillingService::class)->generate('2026-12', notify: false);
        $bill = Bill::first();

        return Payment::create([
            'bill_id' => $bill->id, 'method' => 'qris', 'amount' => $bill->amount, 'status' => 'pending',
            'gateway' => 'midtrans', 'external_id' => 'IPL-T-1', 'expires_at' => now()->addHour(),
        ]);
    }

    private function midtransNotify(string $key, string $amount, array $extra = [])
    {
        return $this->postJson('/webhooks/pembayaran', array_merge([
            'order_id' => 'IPL-T-1', 'status_code' => '200', 'gross_amount' => $amount,
            'signature_key' => hash('sha512', 'IPL-T-1200'.$amount.$key),
            'transaction_status' => 'settlement',
        ], $extra));
    }

    public function test_midtrans_webhook_is_rejected_without_server_key(): void
    {
        config(['services.midtrans.server_key' => '']);
        $payment = $this->midtransPayment();

        $this->midtransNotify('', '1.00')->assertForbidden();
        $this->assertSame('belum_bayar', $payment->bill->fresh()->status);
    }

    public function test_midtrans_webhook_with_wrong_amount_does_not_mark_paid(): void
    {
        config(['services.midtrans.server_key' => 'SB-rahasia']);
        $payment = $this->midtransPayment();

        $this->midtransNotify('SB-rahasia', '1.00')->assertOk();
        $this->assertSame('belum_bayar', $payment->bill->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'pembayaran.nominal_tidak_cocok']);

        $this->midtransNotify('SB-rahasia', $payment->amount.'.00')->assertOk();
        $this->assertSame('lunas', $payment->bill->fresh()->status);
    }

    public function test_midtrans_card_payment_under_fraud_review_is_not_paid(): void
    {
        config(['services.midtrans.server_key' => 'SB-rahasia']);
        $payment = $this->midtransPayment();

        $this->midtransNotify('SB-rahasia', $payment->amount.'.00', ['transaction_status' => 'capture', 'fraud_status' => 'challenge'])->assertOk();
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_otp_is_shown_on_screen_only_in_demo_mode(): void
    {
        User::factory()->create(['phone' => '6281234567890']);

        config(['sim.demo' => false]);
        $this->post('/masuk', ['phone' => '081234567890'])->assertSessionMissing('dev_otp');
        $this->get('/masuk')->assertDontSee('Akun demo');

        config(['sim.demo' => true]);
        $this->travel(11)->minutes(); // lewati batas kirim OTP
        $this->post('/masuk', ['phone' => '081234567890'])->assertSessionHas('dev_otp');
        $this->get('/masuk')->assertSee('Akun demo');
    }

    public function test_array_inputs_do_not_cause_server_errors(): void
    {
        $this->estate();

        $this->post('/masuk', ['phone' => ['x']])->assertSessionHasErrors('phone');
        $this->postJson('/webhooks/pembayaran', ['external_id' => ['x'], 'signature' => ['y']])->assertForbidden();

        $this->actingAs($this->staff('super_admin'));
        foreach (['/admin/pengguna?q[]=a', '/admin/unit?q[]=a', '/admin/tagihan?periode[]=a', '/admin/kas?bulan[]=a', '/admin/dashboard?bulan[]=a', '/admin/keamanan?q[]=ab', '/admin/peminat?q[]=a', '/laporan-kas?bulan[]=a'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_family_member_cannot_become_second_owner(): void
    {
        $this->estate();
        $unit = $this->unit('A-01');
        $unit->residents()->create(['name' => 'Pemilik', 'relation' => 'pemilik']);
        $child = $unit->residents()->create(['name' => 'Anak', 'relation' => 'keluarga']);

        $this->actingAs($this->staff('pengelola'))
            ->put("/admin/penghuni/{$child->id}", ['name' => 'Anak', 'relation' => 'pemilik'])
            ->assertSessionHasErrors('relation');
        $this->assertSame(1, $unit->residents()->where('relation', 'pemilik')->count());
    }

    public function test_changing_resident_phone_moves_login_and_ends_old_sessions(): void
    {
        config(['session.driver' => 'database']);
        $this->estate();
        $warga = $this->resident('A-01');
        $resident = Resident::where('user_id', $warga->id)->first();
        DB::table('sessions')->insert(['id' => 'sesi-lama', 'user_id' => $warga->id, 'payload' => '', 'last_activity' => time()]);
        $oldToken = $warga->remember_token;

        $this->actingAs($this->staff('pengelola'))
            ->put("/admin/penghuni/{$resident->id}", ['name' => $resident->name, 'relation' => $resident->relation, 'phone' => '0812-9999-0000'])
            ->assertSessionHasNoErrors();

        $warga->refresh();
        $this->assertSame('6281299990000', $warga->phone);
        $this->assertSame('6281299990000', $resident->fresh()->phone);
        $this->assertNotSame($oldToken, $warga->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'sesi-lama']);
    }

    public function test_resident_phone_cannot_take_another_accounts_number_or_be_emptied(): void
    {
        $this->estate();
        $warga = $this->resident('A-01');
        $resident = Resident::where('user_id', $warga->id)->first();
        $staff = $this->staff('pengelola');

        $this->actingAs($staff)
            ->put("/admin/penghuni/{$resident->id}", ['name' => $resident->name, 'relation' => $resident->relation, 'phone' => $staff->phone])
            ->assertSessionHasErrors('phone');
        $this->actingAs($staff)
            ->put("/admin/penghuni/{$resident->id}", ['name' => $resident->name, 'relation' => $resident->relation, 'phone' => ''])
            ->assertSessionHasErrors('phone');
        $this->assertSame($warga->phone, $warga->fresh()->phone);
    }

    public function test_changing_user_phone_also_updates_resident_record(): void
    {
        $this->estate();
        $warga = $this->resident('A-01');

        $this->actingAs($this->staff('super_admin'))
            ->put("/admin/pengguna/{$warga->id}", ['name' => $warga->name, 'phone' => '081277776666', 'role' => 'warga', 'is_active' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertSame('6281277776666', Resident::where('user_id', $warga->id)->value('phone'));
    }
}
