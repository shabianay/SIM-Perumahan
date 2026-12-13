<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    protected $fillable = ['title', 'body', 'target', 'block', 'is_pinned', 'author_id', 'published_at'];

    protected function casts(): array
    {
        return ['is_pinned' => 'boolean', 'published_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    /** Pengumuman yang relevan untuk blok tertentu (semua warga + blok itu). */
    public function scopeForBlock(Builder $q, ?string $block): Builder
    {
        return $q->where(fn ($q) => $q->where('target', 'semua')
            ->when($block, fn ($q) => $q->orWhere(fn ($q) => $q->where('target', 'blok')->where('block', $block))));
    }

    public function targetLabel(): string
    {
        return $this->target === 'blok' ? 'Blok '.$this->block : 'Semua warga';
    }
}
