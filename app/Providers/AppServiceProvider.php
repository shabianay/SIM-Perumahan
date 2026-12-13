<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Payments\MidtransGateway;
use App\Services\Payments\PaymentGateway;
use App\Services\Payments\SimulatorGateway;
use App\Support\Menu;
use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, fn () => match (config('sim.payment.gateway')) {
            'midtrans' => new MidtransGateway,
            default => new SimulatorGateway,
        });
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        if ($this->app->environment('production')) {
            URL::forceScheme('https'); // PRD: HTTPS
        }

        // Akses berbasis peran: super admin boleh semua; ability lain dari config/sim.php
        Gate::before(fn (User $user) => $user->isSuperAdmin() ? true : null);
        foreach (config('sim.abilities') as $ability => $roles) {
            Gate::define($ability, fn (User $user) => $user->is_active && in_array($user->role, $roles, true));
        }

        RateLimiter::for('otp', fn (Request $request) => [
            Limit::perMinutes(10, 3)->by('otp:'.(is_string($p = $request->input('phone')) ? User::normalizePhone($p) : '')),
            Limit::perMinute(10)->by('otp-ip:'.$request->ip()),
        ]);
        RateLimiter::for('leads', fn (Request $request) => Limit::perHour(10)->by($request->ip()));

        View::composer('layouts.app', function ($view) {
            if ($user = auth()->user()) {
                $view->with('menu', Menu::for($user))
                    ->with('unreadCount', $user->unreadNotifications()->count());
            }
        });
    }
}
