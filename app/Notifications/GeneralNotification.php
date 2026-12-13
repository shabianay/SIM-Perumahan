<?php

namespace App\Notifications;

use App\Notifications\Channels\WhatsAppChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi dalam aplikasi (lonceng) — opsional diteruskan lewat WhatsApp.
 * Lonceng langsung tersimpan; WhatsApp lewat antrean (QUEUE_CONNECTION) agar pengumuman
 * atau pengingat ke ratusan warga tidak membuat halaman admin menunggu/timeout.
 */
class GeneralNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $body,
        public ?string $url = null,
        public bool $whatsapp = false,
    ) {}

    public function via(object $notifiable): array
    {
        return $this->whatsapp ? ['database', WhatsAppChannel::class] : ['database'];
    }

    /** @return array<string, string> */
    public function viaConnections(): array
    {
        return ['database' => 'sync', WhatsAppChannel::class => config('queue.default')];
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }

    public function toWhatsApp(object $notifiable): string
    {
        return "*{$this->title}*\n{$this->body}".($this->url ? "\n{$this->url}" : '');
    }
}
