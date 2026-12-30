<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Enums\ApplicationStatus;
use App\Enums\ApplyState;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Opportunity;
use App\Models\User;
use App\Notifications\ApplicationStatusChangedNotification;
use App\Notifications\NewApplicationNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ApplicationService
{
    public function __construct(private readonly ActivityLogger $activity) {}

    /**
     * Resumes are private: this disk is not reachable from a public URL.
     */
    public const RESUME_DISK = 'local';

    public const RESUME_DIRECTORY = 'resumes';

    public function applyState(?User $user, Opportunity $opportunity, ?Application $application): ApplyState
    {
        return match (true) {
            $application !== null && $application->status !== ApplicationStatus::Withdrawn => ApplyState::Applied,
            ! $opportunity->isActive() => ApplyState::Closed,
            $user === null => ApplyState::NeedsLogin,
            ! $user->hasRole(UserRole::Candidate) => ApplyState::NotCandidate,
            ! $user->hasVerifiedEmail() => ApplyState::NeedsLogin,
            $user->candidateProfile === null => ApplyState::NeedsProfile,
            default => ApplyState::Open,
        };
    }

    /**
     * Applying again after a withdrawal reopens the same row, because a candidate has one application per opportunity.
     */
    public function apply(CandidateProfile $profile, Opportunity $opportunity, string $coverLetter, ?UploadedFile $resume): Application
    {
        $resumePath = $resume === null ? null : $this->storeResume($resume);
        $previousResume = null;

        try {
            $application = DB::transaction(function () use ($profile, $opportunity, $coverLetter, $resumePath, &$previousResume): Application {
                // Locked, so the employer cannot close it between this check and the insert.
                if (! Opportunity::query()->sharedLock()->findOrFail($opportunity->id)->isActive()) {
                    throw new BusinessRuleException('This opportunity no longer accepts applications.');
                }

                $application = $this->reopenable($profile, $opportunity);
                $previousStatus = $application->exists ? $application->status : null;
                $previousResume = $application->resume_path;

                $application->cover_letter = $coverLetter;
                $application->resume_path = $resumePath;
                $application->status = ApplicationStatus::Submitted;
                $application->applied_at = now();
                $application->save();

                $this->recordStatus($application, $previousStatus, $profile->user);

                return $application;
            });
        } catch (Throwable $exception) {
            $this->deleteResumes([$resumePath]);

            // Two requests at once: both pass the check, and the unique index stops the second one.
            throw $exception instanceof UniqueConstraintViolationException ? $this->alreadyApplied() : $exception;
        }

        $this->deleteResumes([$previousResume]);

        return $application;
    }

    /**
     * One step forward or a rejection. Only the employer's own actions go through here.
     */
    public function changeStatus(Application $application, ApplicationStatus $to, User $employer, ?string $note = null): void
    {
        DB::transaction(function () use ($application, $to, $employer, $note): void {
            // Read again under a lock: the candidate may have withdrawn since the page was loaded.
            $application = Application::query()->lockForUpdate()->findOrFail($application->id);

            if (! in_array($to, $application->status->nextForEmployer(), true)) {
                throw new InvalidStatusTransitionException(
                    "This application is now \"{$application->status->label()}\", so it cannot move to \"{$to->label()}\"."
                );
            }

            $this->moveTo($application, $to, $employer, $note);
        });
    }

    public function withdraw(Application $application, User $candidate): void
    {
        DB::transaction(function () use ($application, $candidate): void {
            $application = Application::query()->lockForUpdate()->findOrFail($application->id);

            if (! $application->status->canBeWithdrawn()) {
                throw new BusinessRuleException('This application can no longer be withdrawn.');
            }

            $this->moveTo($application, ApplicationStatus::Withdrawn, $candidate);
        });
    }

    /**
     * @param  array<int, ?string>  $paths
     */
    public function deleteResumes(array $paths): void
    {
        Storage::disk(self::RESUME_DISK)->delete(array_values(array_filter($paths)));
    }

    private function moveTo(Application $application, ApplicationStatus $to, User $actor, ?string $note = null): void
    {
        $from = $application->status;
        $application->status = $to;
        $application->save();

        $this->recordStatus($application, $from, $actor, $note);
    }

    /**
     * History, audit log and notification for a status that was just saved. A first submission has no audit entry,
     * because nothing changed stage yet. Call it inside the transaction.
     */
    private function recordStatus(Application $application, ?ApplicationStatus $from, User $actor, ?string $note = null): void
    {
        $history = $application->statusHistories()->make([
            'from_status' => $from,
            'to_status' => $application->status,
            'note' => $note,
        ]);
        $history->changedBy()->associate($actor);
        $history->save();

        if ($from === null) {
            $application->opportunity->company->owner->notify((new NewApplicationNotification($application))->afterCommit());

            return;
        }

        $this->activity->record(ActivityAction::ApplicationStatusChanged, $application, $actor, [
            'opportunity_id' => $application->opportunity_id,
            'from' => $from,
            'to' => $application->status,
        ]);

        $recipient = $actor->hasRole(UserRole::Candidate)
            ? $application->opportunity->company->owner
            : $application->candidateProfile->user;

        // Queued only once the transaction is saved, so a rollback never announces a change that did not happen.
        $recipient->notify(
            (new ApplicationStatusChangedNotification($application, $from, $application->status))->afterCommit()
        );
    }

    /**
     * The withdrawn application if there is one, or a new one.
     */
    private function reopenable(CandidateProfile $profile, Opportunity $opportunity): Application
    {
        $id = $profile->applications()->whereBelongsTo($opportunity)->value('id');

        if ($id === null) {
            $application = new Application(['cover_letter' => null]);
            $application->resume_path = null;
            $application->candidateProfile()->associate($profile);
            $application->opportunity()->associate($opportunity);

            return $application;
        }

        $application = Application::query()->lockForUpdate()->findOrFail($id);

        if ($application->status !== ApplicationStatus::Withdrawn) {
            throw $this->alreadyApplied();
        }

        return $application;
    }

    /**
     * The name on disk is a UUID, with the extension of the real content. The candidate's own file name is never used.
     */
    private function storeResume(UploadedFile $resume): string
    {
        $path = $resume->storeAs(
            self::RESUME_DIRECTORY,
            Str::uuid().'.'.$resume->guessExtension(),
            self::RESUME_DISK,
        );

        if ($path === false) {
            throw new RuntimeException('The resume could not be stored.');
        }

        return $path;
    }

    private function alreadyApplied(): BusinessRuleException
    {
        return new BusinessRuleException('You have already applied to this opportunity.');
    }
}
