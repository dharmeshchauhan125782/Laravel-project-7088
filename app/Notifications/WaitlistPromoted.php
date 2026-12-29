<?php

namespace App\Notifications;

use App\Models\Registration;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WaitlistPromoted extends Notification
{
    public function __construct(public Registration $registration)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $event = $this->registration->event;

        return (new MailMessage)
            ->subject("You're in! A seat opened up for {$event->event_name}")
            ->greeting("Hello {$notifiable->name},")
            ->line("Good news - a seat became available and your waitlist spot for \"{$event->event_name}\" is now confirmed.")
            ->line("When: {$event->event_date_label}, {$event->start_time_label}  |  Where: {$event->venue}")
            ->action('View your QR ticket', route('registrations.show', ['portal' => $notifiable->role->value, 'registration' => $this->registration]))
            ->line('If you can no longer attend, please cancel so the next student can take your seat.');
    }
}
