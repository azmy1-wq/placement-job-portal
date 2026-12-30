<?php

namespace App\Http\Resources;

use App\Enums\ApplicationStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Status changes store the two statuses. The other notifications store their text.
 *
 * @mixin DatabaseNotification
 */
class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->data['title'] ?? $this->data['opportunity'],
            'message' => $this->data['message'] ?? $this->statusMessage(),
            'read' => $this->read_at !== null,
            'created_at' => $this->created_at,
        ];
    }

    public function path(): string
    {
        return $this->data['path'] ?? route($this->isForEmployer() ? 'employer.opportunities.index' : 'applications.index', [], false);
    }

    private function statusMessage(): string
    {
        $status = ApplicationStatus::from($this->data['to']);

        return match ($status) {
            ApplicationStatus::Withdrawn => 'A candidate withdrew their application.',
            ApplicationStatus::Submitted => 'A candidate who had withdrawn applied again.',
            default => "{$this->data['company']} moved your application to: {$status->label()}.",
        };
    }

    private function isForEmployer(): bool
    {
        return in_array($this->data['to'], [ApplicationStatus::Withdrawn->value, ApplicationStatus::Submitted->value], true);
    }
}
