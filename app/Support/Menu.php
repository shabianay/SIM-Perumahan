<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * F-01: pengguna hanya melihat menu sesuai perannya.
 */
class Menu
{
    /** [label, route, icon, ability, group] */
    private const ITEMS = [
        ['Beranda', 'resident.home', 'home', 'resident.portal', null, true],
        ['Tagihan', 'resident.bills.index', 'receipt', 'resident.portal', null, true],
        ['Pengaduan', 'resident.tickets.index', 'chat', 'resident.portal', null, true],
        ['Unit saya', 'resident.unit', 'house', 'resident.portal', null, false],
        ['Fasilitas', 'resident.facilities.index', 'calendar', 'resident.portal', null, false],

        ['Dashboard', 'admin.dashboard', 'chart', 'dashboard.view', 'Ringkasan', true],
        ['Unit & warga', 'admin.units.index', 'house', 'units.view', 'Hunian', true],
        ['Cek penghuni', 'admin.security.index', 'shield', 'security.lookup', 'Hunian', true],
        ['Tagihan IPL', 'admin.bills.index', 'receipt', 'bills.manage', 'Keuangan', true],
        ['Pembayaran', 'admin.payments.index', 'card', 'bills.manage', 'Keuangan', false],
        ['Kas lingkungan', 'admin.cash.index', 'wallet', 'cash.manage', 'Keuangan', true],
        ['Pengaduan', 'admin.tickets.index', 'chat', 'tickets.work', 'Layanan', true],
        ['Pengumuman', 'admin.announcements.index', 'megaphone', 'announcements.manage', 'Layanan', false],
        ['Fasilitas', 'admin.facilities.index', 'calendar', 'facilities.manage', 'Layanan', false],
        ['Peminat', 'admin.leads.index', 'users', 'leads.manage', 'Pemasaran', true],
        ['Katalog publik', 'portal.catalog', 'grid', 'leads.manage', 'Pemasaran', false],
        ['Pengguna', 'admin.users.index', 'key', 'users.manage', 'Sistem', false],
        ['Tipe rumah & tarif', 'admin.house-types.index', 'tag', 'settings.manage', 'Sistem', false],
        ['Pengaturan', 'admin.settings.edit', 'cog', 'settings.manage', 'Sistem', false],
        ['Log audit', 'admin.audit.index', 'list', 'audit.view', 'Sistem', false],
    ];

    public static function for(User $user): array
    {
        $items = [];
        foreach (self::ITEMS as [$label, $route, $icon, $ability, $group, $primary]) {
            if ($ability === 'resident.portal' && ! $user->hasRole('warga')) {
                continue; // portal warga hanya untuk warga (super admin tidak punya unit)
            }
            if (Gate::forUser($user)->allows($ability)) {
                $items[] = compact('label', 'route', 'icon', 'group', 'primary');
            }
        }

        // Kas lingkungan (ringkasan) untuk warga & pengelola yang tidak mengelola kas
        if (! Gate::forUser($user)->allows('cash.manage') && Gate::forUser($user)->allows('cash.report')) {
            $items[] = ['label' => 'Kas lingkungan', 'route' => 'cash.report', 'icon' => 'wallet', 'group' => $user->hasRole('warga') ? null : 'Keuangan', 'primary' => false];
        }
        // pengelola sudah punya menu Pengumuman (kelola); peran lain cukup membaca
        if (! Gate::forUser($user)->allows('announcements.manage')) {
            $items[] = ['label' => 'Pengumuman', 'route' => 'announcements.feed', 'icon' => 'megaphone', 'group' => $user->hasRole('warga') ? null : 'Layanan', 'primary' => $user->hasRole('warga')];
        }

        return collect($items)->unique('route')->values()->all();
    }

    public static function homeRoute(User $user): string
    {
        return match (true) {
            $user->hasRole('warga') => 'resident.home',
            Gate::forUser($user)->allows('dashboard.view') => 'admin.dashboard',
            $user->hasRole('keamanan') => 'admin.security.index',
            $user->hasRole('pemasaran') => 'admin.leads.index',
            default => 'announcements.feed',
        };
    }
}
