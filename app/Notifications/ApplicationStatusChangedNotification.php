<?php

namespace App\Notifications;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to the other side: the candidate when the employer moves an application, the employer when the
 * candidate withdraws or applies again. The employer's note is never included.
 */
class ApplicationStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * An application deleted before the job runs has nothing left to announce.
     */
    public bool $deleteWhenMissingModels = true;

    /**
     * The statuses are passed in, because the application may move again before the job runs.
     */
    public function __construct(
        public readonly Application $application,
        public readonly ApplicationStatus $from,
        public readonly ApplicationStatus $to,
    ) {}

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
        $opportunity = $this->application->loadMissing('opportunity.company')->opportunity;
        $mail = (new MailMessage)->greeting("Hello {$notifiable->name},");

        return match ($this->to) {
            ApplicationStatus::Withdrawn => $mail
                ->subject("Application withdrawn: {$opportunity->title}")
                ->line("A candidate withdrew their application for {$opportunity->title}.")
                ->action('See the applicants', route('employer.opportunities.applications.index', $opportunity->id)),
            ApplicationStatus::Submitted => $mail
                ->subject("New application: {$opportunity->title}")
                ->line("A candidate who had withdrawn applied again for {$opportunity->title}.")
                ->action('See the applicants', route('employer.opportunities.applications.index', $opportunity->id)),
            default => $mail
                ->subject("Your application for {$opportunity->title}")
                ->line("{$opportunity->company->name} updated your application for {$opportunity->title}.")
                ->line('New status: '.$this->to->label().'.')
                ->action('See my applications', route('dashboard')),
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(User $notifiable): array
    {
        $opportunity = $this->application->loadMissing('opportunity.company')->opportunity;

        return [
            'application_id' => $this->application->id,
            'opportunity' => $opportunity->title,
            'company' => $opportunity->company->name,
            'from' => $this->from->value,
            'to' => $this->to->value,
        ];
    }
}
