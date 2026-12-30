<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\ApplyState;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ApplicationService
{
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

                $history = $application->statusHistories()->make([
                    'from_status' => $previousStatus,
                    'to_status' => ApplicationStatus::Submitted,
                ]);
                $history->changedBy()->associate($profile->user_id);
                $history->save();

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
     * @param  array<int, ?string>  $paths
     */
    public function deleteResumes(array $paths): void
    {
        Storage::disk(self::RESUME_DISK)->delete(array_values(array_filter($paths)));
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
     * The name on disk is random. The candidate's own file name is never used in a path.
     */
    private function storeResume(UploadedFile $resume): string
    {
        $path = $resume->store(self::RESUME_DIRECTORY, self::RESUME_DISK);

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
