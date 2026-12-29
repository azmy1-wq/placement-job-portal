<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Enums\OpportunityStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OpportunityService
{
    public function __construct(private readonly ActivityLogger $activity) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $author, array $data): Opportunity
    {
        return DB::transaction(function () use ($author, $data): Opportunity {
            $opportunity = new Opportunity(Arr::except($data, 'skills'));
            $opportunity->slug = Str::slug($data['title']).'-'.Str::lower(Str::random(6));
            $opportunity->company()->associate($author->company);
            $opportunity->author()->associate($author);
            $opportunity->save();

            $this->syncSkills($opportunity, $data);

            return $opportunity;
        });
    }

    /**
     * The slug is kept, so links that were already shared still work.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Opportunity $opportunity, array $data): void
    {
        DB::transaction(function () use ($opportunity, $data): void {
            $opportunity->update(Arr::except($data, 'skills'));

            $this->syncSkills($opportunity, $data);
        });
    }

    /**
     * Sends a draft or a rejected opportunity to the admins. It becomes public only when one approves it.
     */
    public function submit(Opportunity $opportunity, User $actor): void
    {
        DB::transaction(function () use ($opportunity, $actor): void {
            // Read again under a lock, so two requests cannot both change the status.
            $opportunity = Opportunity::query()->lockForUpdate()->findOrFail($opportunity->id);
            $previous = $opportunity->status;

            if (! $previous->canBeSubmitted()) {
                throw new BusinessRuleException('Only a draft or a rejected opportunity can be submitted for review.');
            }

            if ($opportunity->deadline_at?->isPast()) {
                throw new BusinessRuleException('Set a deadline in the future before submitting.');
            }

            $opportunity->status = OpportunityStatus::PendingReview;
            $opportunity->submitted_at = now();
            $opportunity->review_note = null;
            $opportunity->save();

            $this->activity->record(ActivityAction::OpportunitySubmitted, $opportunity, $actor, [
                'title' => $opportunity->title,
                'from' => $previous,
                'to' => OpportunityStatus::PendingReview,
            ]);
        });
    }

    public function close(Opportunity $opportunity, User $actor): void
    {
        DB::transaction(function () use ($opportunity, $actor): void {
            $opportunity = Opportunity::query()->lockForUpdate()->findOrFail($opportunity->id);

            if ($opportunity->status !== OpportunityStatus::Published) {
                throw new BusinessRuleException('Only a published opportunity can be closed.');
            }

            $opportunity->status = OpportunityStatus::Closed;
            $opportunity->save();

            $this->activity->record(ActivityAction::OpportunityClosed, $opportunity, $actor, [
                'title' => $opportunity->title,
                'from' => OpportunityStatus::Published,
                'to' => OpportunityStatus::Closed,
            ]);
        });
    }

    public function delete(Opportunity $opportunity): void
    {
        if ($opportunity->applications()->exists()) {
            throw new BusinessRuleException('This opportunity has applications. Close it instead of deleting it.');
        }

        $opportunity->delete();
    }

    /**
     * @param  array{skills?: list<array{id: int, is_required: bool}>}  $data
     */
    private function syncSkills(Opportunity $opportunity, array $data): void
    {
        if (! array_key_exists('skills', $data)) {
            return;
        }

        $opportunity->skills()->sync(
            collect($data['skills'])->mapWithKeys(fn (array $skill): array => [
                $skill['id'] => ['is_required' => $skill['is_required']],
            ])
        );
    }
}
