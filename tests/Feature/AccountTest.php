<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use App\Models\User;
use App\Services\OtpService;
use App\Support\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** F-01: login nomor HP + OTP, peran berbasis akses. */
class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_with_phone_and_otp(): void
    {
        $user = User::factory()->create(['phone' => '6281234567890']);

        $this->post('/masuk', ['phone' => '0812-3456-7890'])->assertRedirect(route('login.verify'));
        $this->assertSame(1, OtpCode::where('phone', '6281234567890')->count());

        // ganti kode dengan yang diketahui agar bisa diverifikasi
        $code = app(OtpService::class)->issue('6281234567890');

        $this->post('/masuk/verifikasi', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/masuk/verifikasi', ['code' => $code])->assertRedirect(route('app.home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_unknown_number_gets_no_otp_and_same_message(): void
    {
        $this->post('/masuk', ['phone' => '081999999999'])->assertRedirect(route('login.verify'));
        $this->assertSame(0, OtpCode::count());
    }

    public function test_otp_locks_after_max_attempts(): void
    {
        User::factory()->create(['phone' => '6281234567890']);
        $this->post('/masuk', ['phone' => '081234567890']);
        $code = app(OtpService::class)->issue('6281234567890');

        foreach (range(1, 5) as $i) {
            $this->post('/masuk/verifikasi', ['code' => '111111']);
        }
        $this->post('/masuk/verifikasi', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_inactive_user_is_logged_out(): void
    {
        $user = User::factory()->create(['is_active' => false]);
        $this->actingAs($user)->get('/pengumuman')->assertRedirect(route('login'));
    }

    public function test_menu_only_shows_items_for_role(): void
    {
        $routes = fn (string $role) => collect(Menu::for(User::factory()->role($role)->make()))->pluck('route');

        $this->assertTrue($routes('bendahara')->contains('admin.bills.index'));
        $this->assertFalse($routes('bendahara')->contains('admin.units.index'));

        $this->assertTrue($routes('keamanan')->contains('admin.security.index'));
        $this->assertFalse($routes('keamanan')->contains('admin.bills.index'));
        $this->assertFalse($routes('keamanan')->contains('cash.report'));

        $this->assertTrue($routes('pemasaran')->contains('admin.leads.index'));
        $this->assertFalse($routes('pemasaran')->contains('admin.dashboard'));

        $this->assertTrue($routes('super_admin')->contains('admin.users.index'));
        $this->assertFalse($routes('pengelola')->contains('admin.users.index'));
    }

    public function test_routes_enforce_roles(): void
    {
        $this->estate();
        $warga = $this->resident();

        $this->actingAs($warga)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($this->staff('keamanan'))->get('/admin/tagihan')->assertForbidden();
        $this->actingAs($this->staff('keamanan'))->get('/admin/keamanan')->assertOk();
        $this->actingAs($this->staff('bendahara'))->get('/admin/unit')->assertForbidden();
        $this->actingAs($this->staff('pengelola'))->get('/admin/pengguna')->assertForbidden();
        $this->actingAs($this->staff('super_admin'))->get('/admin/pengguna')->assertOk();
    }
}
