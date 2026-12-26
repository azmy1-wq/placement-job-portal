<?php

namespace Database\Seeders;

use App\Enums\ApplicationStatus;
use App\Enums\OpportunityStatus;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\CandidateProfile;
use App\Models\Opportunity;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ApplicationSeeder extends Seeder
{
    /**
     * The steps an application goes through before it reaches each status.
     */
    private const PATHS = [
        ['submitted'],
        ['submitted', 'under_review'],
        ['submitted', 'under_review', 'shortlisted'],
        ['submitted', 'under_review', 'shortlisted', 'interview'],
        ['submitted', 'under_review', 'shortlisted', 'interview', 'offered'],
        ['submitted', 'under_review', 'shortlisted', 'interview', 'offered', 'hired'],
        ['submitted', 'rejected'],
        ['submitted', 'under_review', 'rejected'],
        ['submitted', 'withdrawn'],
    ];

    /**
     * About 600 applications. The last published opportunity is left without any on purpose.
     */
    public function run(): void
    {
        $candidates = CandidateProfile::query()->orderBy('id')->pluck('user_id', 'id')->all();
        $opportunities = Opportunity::query()
            ->with('company:id,owner_id')
            ->whereIn('status', [OpportunityStatus::Published, OpportunityStatus::Closed])
            ->orderBy('id')
            ->get()
            ->slice(0, -1);
        $histories = [];

        foreach ($opportunities as $opportunity) {
            foreach (fake()->randomElements(array_keys($candidates), fake()->numberBetween(4, 9)) as $profileId) {
                $path = fake()->randomElement(self::PATHS);
                $appliedAt = $opportunity->published_at->copy()->addDays(fake()->numberBetween(0, 10));

                $application = Application::factory()->create([
                    'candidate_profile_id' => $profileId,
                    'opportunity_id' => $opportunity->id,
                    'status' => ApplicationStatus::from(end($path)),
                    'applied_at' => $appliedAt,
                ]);

                $histories = [
                    ...$histories,
                    ...$this->histories($application, $path, $appliedAt, $candidates[$profileId], $opportunity->company->owner_id),
                ];
            }
        }

        foreach (array_chunk($histories, 500) as $chunk) {
            ApplicationStatusHistory::query()->insert($chunk);
        }
    }

    /**
     * @param  list<string>  $path
     * @return list<array<string, mixed>>
     */
    private function histories(Application $application, array $path, Carbon $appliedAt, int $candidateId, int $employerId): array
    {
        $rows = [];

        foreach ($path as $step => $status) {
            $rows[] = [
                'application_id' => $application->id,
                'from_status' => $path[$step - 1] ?? null,
                'to_status' => $status,
                'changed_by' => in_array($status, ['submitted', 'withdrawn'], true) ? $candidateId : $employerId,
                'created_at' => $appliedAt->copy()->addDays($step * 3)->toDateTimeString(),
            ];
        }

        return $rows;
    }
}
