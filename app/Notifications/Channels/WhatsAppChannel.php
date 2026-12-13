<?php

namespace App\Notifications\Channels;

use App\Services\WhatsAppSender;
use Illuminate\Notifications\Notification;

class WhatsAppChannel
{
    public function __construct(private WhatsAppSender $sender) {}

    public function send(object $notifiable, Notification $notification): void
    {
        if (! empty($notifiable->phone) && method_exists($notification, 'toWhatsApp')) {
            $this->sender->send($notifiable->phone, $notification->toWhatsApp($notifiable));
        }
    }
}
