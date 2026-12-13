<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\Unit;
use App\Models\User;
use App\Notifications\GeneralNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/** F-07: kirim ke semua warga atau per blok — tampil di beranda dan notifikasi. */
class AnnouncementController extends Controller
{
    private function rules(): array
    {
        return [
            'title' => 'required|string|max:150',
            'body' => 'required|string|max:5000',
            'target' => 'required|in:semua,blok',
            'block' => 'required_if:target,blok|nullable|string|max:10',
            'is_pinned' => 'boolean',
            'whatsapp' => 'boolean',
        ];
    }

    private function blocks()
    {
        return Unit::distinct()->orderBy('block')->pluck('block');
    }

    public function index()
    {
        return view('admin.announcements.index', ['announcements' => Announcement::with('author')->latest()->paginate(15)]);
    }

    public function create()
    {
        return view('admin.announcements.form', ['announcement' => new Announcement(['target' => 'semua']), 'blocks' => $this->blocks()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(), ['block.required_if' => 'Pilih blok tujuan.'], ['title' => 'judul', 'body' => 'isi']);
        $announcement = Announcement::create([
            'title' => $data['title'],
            'body' => $data['body'],
            'target' => $data['target'],
            'block' => $data['target'] === 'blok' ? $data['block'] : null,
            'is_pinned' => $request->boolean('is_pinned'),
            'author_id' => $request->user()->id,
            'published_at' => now(),
        ]);

        $recipients = User::where('role', 'warga')->where('is_active', true)
            ->whereHas('resident.unit', fn ($q) => $q->when($announcement->target === 'blok', fn ($q) => $q->where('block', $announcement->block)))
            ->get();
        Notification::send($recipients, new GeneralNotification(
            'Pengumuman: '.$announcement->title,
            Str::limit($announcement->body, 140),
            route('announcements.view', $announcement),
            whatsapp: $request->boolean('whatsapp'),
        ));
        AuditLog::record('pengumuman.dikirim', $announcement, ['target' => $announcement->targetLabel(), 'penerima' => $recipients->count()]);

        return redirect()->route('admin.announcements.index')->with('status', "Pengumuman dikirim ke {$recipients->count()} akun warga.");
    }

    public function edit(Announcement $announcement)
    {
        return view('admin.announcements.form', ['announcement' => $announcement, 'blocks' => $this->blocks()]);
    }

    public function update(Request $request, Announcement $announcement)
    {
        $data = $request->validate($this->rules(), ['block.required_if' => 'Pilih blok tujuan.'], ['title' => 'judul', 'body' => 'isi']);
        $announcement->update([
            'title' => $data['title'],
            'body' => $data['body'],
            'target' => $data['target'],
            'block' => $data['target'] === 'blok' ? $data['block'] : null,
            'is_pinned' => $request->boolean('is_pinned'),
        ]);

        return redirect()->route('admin.announcements.index')->with('status', 'Pengumuman diperbarui.');
    }

    public function destroy(Announcement $announcement)
    {
        AuditLog::record('pengumuman.dihapus', $announcement, ['judul' => $announcement->title]);
        $announcement->delete();

        return back()->with('status', 'Pengumuman dihapus.');
    }
}
