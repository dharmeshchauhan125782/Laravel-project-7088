<?php

namespace App\Notifications;

use App\Enums\ApprovalStatus;
use App\Models\CulturalEvent;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EventReviewed extends Notification
{
    public function __construct(public CulturalEvent $event)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->greeting("Hello {$notifiable->name},");

        if ($this->event->approval_status === ApprovalStatus::Approved) {
            return $mail
                ->subject("Approved: {$this->event->event_name}")
                ->line("Your event \"{$this->event->event_name}\" was approved and is now published. Students can register.")
                ->action('Open event', route('events.show', ['portal' => $notifiable->role->value, 'event' => $this->event]));
        }

        return $mail
            ->subject("Needs changes: {$this->event->event_name}")
            ->line("Your event \"{$this->event->event_name}\" was not approved.")
            ->line('Reason: ' . $this->event->rejection_reason)
            ->line('Edit the event and save it to return it to Pending approval.')
            ->action('Edit event', route('events.edit', ['portal' => $notifiable->role->value, 'event' => $this->event]));
    }
}
