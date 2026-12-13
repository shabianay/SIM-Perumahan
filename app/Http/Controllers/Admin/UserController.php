<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Super admin: mengatur pengguna. Akun warga sebaiknya dibuat dari data penghuni (agar terhubung ke unit). */
class UserController extends Controller
{
    private function validated(Request $request, ?User $user = null): array
    {
        if (is_string($request->input('phone'))) {
            $request->merge(['phone' => User::normalizePhone($request->input('phone'))]);
        }

        return $request->validate([
            'name' => 'required|string|max:100',
            'phone' => ['required', 'string', 'min:9', 'max:20', Rule::unique('users', 'phone')->ignore($user)],
            'email' => ['nullable', 'email', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::in(array_keys(config('sim.roles')))],
        ], ['phone.unique' => 'Nomor HP sudah terdaftar.'], ['name' => 'nama', 'phone' => 'nomor HP', 'role' => 'peran']);
    }

    public function index(Request $request)
    {
        $users = User::with('resident.unit')
            ->when($request->input('peran'), fn ($q, $r) => $q->where('role', $r))
            ->when($request->input('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('phone', 'like', "%{$t}%")))
            ->orderByRaw("CASE WHEN role = 'warga' THEN 1 ELSE 0 END")->orderBy('name')
            ->paginate(25)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['role' => 'pengelola', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $user = User::create($this->validated($request) + ['is_active' => true]);
        AuditLog::record('pengguna.dibuat', $user, ['role' => $user->role]);

        return redirect()->route('admin.users.index')->with('status', 'Pengguna '.$user->name.' dibuat dan bisa masuk dengan OTP ke '.$user->phone.'.');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);

        if ($user->is($request->user()) && ($data['role'] !== 'super_admin' || ! $request->boolean('is_active'))) {
            return back()->withErrors(['role' => 'Anda tidak bisa menurunkan peran atau menonaktifkan akun sendiri.']);
        }

        $before = $user->only(['role', 'is_active']);
        $phoneChanged = $data['phone'] !== $user->phone;
        $user->update($data + ['is_active' => $request->boolean('is_active')]);
        if ($phoneChanged) {
            $user->resident?->update(['phone' => $user->phone]); // nomor penghuni = nomor login
            $user->endAllSessions($user->is($request->user()) ? $request->session()->getId() : null);
        }
        AuditLog::record('pengguna.diubah', $user, ['sebelum' => $before, 'sesudah' => $user->only(['role', 'is_active'])]);

        return redirect()->route('admin.users.index')->with('status', 'Pengguna diperbarui.');
    }
}
