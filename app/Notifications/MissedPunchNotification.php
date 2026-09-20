<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MissedPunchNotification extends Notification
{
    use Queueable;

    public $title;
    public $message;
    public $url;
    public $icon;
    public $colorClass;

    public function __construct($title, $message, $url = '#', $icon = 'fa-exclamation-circle', $colorClass = 'text-danger')
    {
        $this->title = $title;
        $this->message = $message;
        $this->url = $url;
        $this->icon = $icon;
        $this->colorClass = $colorClass;
    }

    public function via(object $notifiable): array
    {
        return ['database']; // Sirf My Alerts page par dikhane ke liye DB use karenge
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'icon' => $this->icon,
            'colorClass' => $this->colorClass,
        ];
    }
}