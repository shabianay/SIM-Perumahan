<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketActivity extends Model
{
    protected $fillable = ['ticket_id', 'user_id', 'action', 'note', 'photo_path'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actionLabel(): string
    {
        return [
            'dibuat' => 'Laporan dibuat',
            'ditugaskan' => 'Ditugaskan',
            'dikerjakan' => 'Mulai dikerjakan',
            'selesai_dikerjakan' => 'Selesai dikerjakan',
            'dikonfirmasi' => 'Dikonfirmasi warga, tiket ditutup',
            'dibuka_ulang' => 'Belum beres, dikerjakan ulang',
            'ditutup' => 'Ditutup pengelola',
            'komentar' => 'Catatan',
        ][$this->action] ?? $this->action;
    }
}
