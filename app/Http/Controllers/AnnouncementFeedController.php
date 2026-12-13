<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\Request;

/** F-07: pengumuman tampil di beranda dan notifikasi — warga hanya melihat untuk semua & bloknya. */
class AnnouncementFeedController extends Controller
{
    private function scoped(Request $request)
    {
        $user = $request->user();
        $query = Announcement::published()->with('author');
        if ($user->hasRole('warga')) {
            $query->forBlock($user->unit()?->block);
        }

        return $query;
    }

    public function index(Request $request)
    {
        return view('announcements.feed', [
            'announcements' => $this->scoped($request)->orderByDesc('is_pinned')->latest('published_at')->paginate(10),
        ]);
    }

    public function show(Request $request, Announcement $announcement)
    {
        abort_unless($this->scoped($request)->whereKey($announcement->id)->exists(), 404);

        return view('announcements.show', compact('announcement'));
    }
}
