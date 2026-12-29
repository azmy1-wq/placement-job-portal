<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Enums\OpportunityStatus;
use App\Enums\VerificationStatus;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class DashboardService
{
    private const TIMELINE_LENGTH = 8;

    /**
     * @return array<string, mixed>
     */
    public function forCandidate(User $user): array
    {
        $profile = $user->candidateProfile;

        return [
            'completeness' => $this->completeness($profile),
            'applications' => $this->activeApplications($profile),
            'timeline' => $this->timeline($profile),
            'openOpportunities' => Opportunity::query()->active()->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function forEmployer(User $user): array
    {
        $company = $user->company;

        return [
            'company' => $company?->only(['name', 'verification_status']),
            'jobs' => $company === null ? null : $this->jobs($company),
            'applicants' => $company === null ? null : $this->applicants($company),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function forAdmin(): array
    {
        return [
            'pendingCompanies' => Company::query()->where('verification_status', VerificationStatus::Pending)->count(),
            'pendingOpportunities' => Opportunity::query()->where('status', OpportunityStatus::PendingReview)->count(),
            'activeOpportunities' => Opportunity::query()->active()->count(),
            'recentActivity' => ActivityLog::query()->with('user:id,name,role')->latest()->latest('id')->limit(5)->get(),
        ];
    }

    /**
     * The resume is not a step yet, because it is sent with each application and not kept on the profile.
     *
     * @return array{percent: int, steps: list<array{key: string, done: bool}>}
     */
    private function completeness(?CandidateProfile $profile): array
    {
        $profile?->loadExists(['skills', 'educations', 'experiences']);

        $steps = [
            'headline' => filled($profile?->headline),
            'bio' => filled($profile?->bio),
            'phone' => filled($profile?->phone),
            'city' => filled($profile?->city),
            'skills' => (bool) $profile?->skills_exists,
            // Either one counts, so a first-time job seeker can still reach 100%.
            'background' => $profile?->educations_exists || $profile?->experiences_exists,
        ];

        return [
            'percent' => (int) round(count(array_filter($steps)) / count($steps) * 100),
            'steps' => array_map(
                fn (string $key, bool $done): array => ['key' => $key, 'done' => $done],
                array_keys($steps),
                $steps,
            ),
        ];
    }

    /**
     * Active means that an answer is still expected: not hired, rejected or withdrawn.
     *
     * @return array{active: int, total: int, by_status: list<array{status: ApplicationStatus, count: int}>}
     */
    private function activeApplications(?CandidateProfile $profile): array
    {
        $counts = $profile?->applications()->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status') ?? collect();

        $byStatus = collect(ApplicationStatus::cases())
            ->reject(fn (ApplicationStatus $status): bool => $status->isFinal() || $status === ApplicationStatus::Withdrawn)
            ->map(fn (ApplicationStatus $status): array => [
                'status' => $status,
                'count' => (int) $counts->get($status->value, 0),
            ])
            ->values();

        return [
            'active' => $byStatus->sum('count'),
            'total' => (int) $counts->sum(),
            'by_status' => $byStatus->all(),
        ];
    }

    /**
     * The employer's note is left out: it may have been written for colleagues only.
     *
     * @return list<array<string, mixed>>
     */
    private function timeline(?CandidateProfile $profile): array
    {
        if ($profile === null) {
            return [];
        }

        return ApplicationStatusHistory::query()
            ->whereHas('application', fn (Builder $query) => $query->where('candidate_profile_id', $profile->id))
            ->with('application.opportunity.company')
            ->latest()
            ->latest('id')
            ->limit(self::TIMELINE_LENGTH)
            ->get()
            ->map(function (ApplicationStatusHistory $change): array {
                $opportunity = $change->application->opportunity;

                return [
                    'id' => $change->id,
                    'status' => $change->to_status,
                    'changed_at' => $change->created_at,
                    'opportunity' => $opportunity->title,
                    'company' => $opportunity->company->name,
                    // Removed offers answer 403, so they get no link.
                    'slug' => $opportunity->isPublic() ? $opportunity->slug : null,
                ];
            })
            ->all();
    }

    /**
     * Pending means not published yet: a draft, waiting for an admin, or rejected.
     *
     * @return array{published: int, expired: int, pending: int}
     */
    private function jobs(Company $company): array
    {
        $counts = $company->opportunities()->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $published = (int) $counts->get(OpportunityStatus::Published->value, 0);

        return [
            'published' => $published,
            'expired' => $published - $company->opportunities()->active()->count(),
            'pending' => (int) $counts->only([
                OpportunityStatus::Draft->value,
                OpportunityStatus::PendingReview->value,
                OpportunityStatus::Rejected->value,
            ])->sum(),
        ];
    }

    /**
     * @return array{people: int, applications: int, shortlisted: int, interview: int, hired: int}
     */
    private function applicants(Company $company): array
    {
        $applications = Application::query()->forCompany($company);

        return [
            'people' => $applications->clone()->distinct()->count('candidate_profile_id'),
            'applications' => $applications->clone()->count(),
            'shortlisted' => $this->reached($applications, [
                ApplicationStatus::Shortlisted, ApplicationStatus::Interview, ApplicationStatus::Offered, ApplicationStatus::Hired,
            ]),
            'interview' => $this->reached($applications, [
                ApplicationStatus::Interview, ApplicationStatus::Offered, ApplicationStatus::Hired,
            ]),
            'hired' => $this->reached($applications, [ApplicationStatus::Hired]),
        ];
    }

    /**
     * Counts applications that got at least this far. The history is checked too, so one that
     * was shortlisted and then rejected still counts as shortlisted.
     *
     * @param  Builder<Application>  $applications
     * @param  list<ApplicationStatus>  $statuses
     */
    private function reached(Builder $applications, array $statuses): int
    {
        return $applications->clone()
            ->where(fn (Builder $query) => $query
                ->whereIn('status', $statuses)
                ->orWhereHas('statusHistories', fn (Builder $query) => $query->whereIn('to_status', $statuses)))
            ->count();
    }
}
