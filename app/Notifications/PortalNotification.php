<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * One event, told the same way in the notification page and by email. Subclasses only write the text.
 */
abstract class PortalNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * A record deleted before the job runs has nothing left to announce.
     */
    public bool $deleteWhenMissingModels = true;

    abstract protected function title(): string;

    abstract protected function message(): string;

    /**
     * A path on this site, so stored notifications still work if the domain changes.
     */
    abstract protected function path(): string;

    /**
     * Each channel is a separate job, so a mail server that is down does not block the other one.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * @return list<int> Seconds to wait before each new try.
     */
    public function backoff(): array
    {
        return [30, 300];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title())
            ->greeting("Hello {$notifiable->name},")
            ->line($this->message())
            ->action('Open the portal', url($this->path()));
    }

    /**
     * @return array{title: string, message: string, path: string}
     */
    public function toArray(User $notifiable): array
    {
        return ['title' => $this->title(), 'message' => $this->message(), 'path' => $this->path()];
    }
}
