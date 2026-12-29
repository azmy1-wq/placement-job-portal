<?php

namespace App\Services;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\Opportunity;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Platform-wide figures for admins. Each one is a single aggregate query, so the number of queries
 * does not grow with the data.
 */
class AnalyticsService
{
    private const FUNNEL = [
        ApplicationStatus::Submitted,
        ApplicationStatus::UnderReview,
        ApplicationStatus::Shortlisted,
        ApplicationStatus::Interview,
        ApplicationStatus::Offered,
        ApplicationStatus::Hired,
    ];

    /**
     * @return array<string, mixed>
     */
    public function overview(): array
    {
        $stages = $this->applicationsPerStage();

        return [
            'stages' => $stages,
            'funnel' => $this->funnel(array_sum(array_column($stages, 'count'))),
            'activeByType' => $this->activeBy('type'),
            'activeByCity' => $this->activeBy('city'),
            'firstReview' => $this->firstReview(),
        ];
    }

    /**
     * Where every application is now.
     *
     * @return list<array{status: ApplicationStatus, count: int}>
     */
    public function applicationsPerStage(): array
    {
        $counts = Application::query()->toBase()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return array_map(fn (ApplicationStatus $status): array => [
            'status' => $status,
            'count' => (int) $counts->get($status->value, 0),
        ], ApplicationStatus::cases());
    }

    /**
     * How many applications ever reached each stage. An application moves one step at a time, so its history has
     * one row for every stage it went through, and one that was rejected later still counts.
     *
     * The query counts every status, also the ones not used here: with a WHERE on to_status, MySQL 8.0 picks a plan
     * that was about four times slower on 118,000 rows.
     *
     * "conversion" compares with all applications, "from_previous" with the stage before. Null means there is
     * nothing to divide by.
     *
     * @return list<array{status: ApplicationStatus, count: int, conversion: ?float, from_previous: ?float}>
     */
    public function funnel(int $total): array
    {
        $reached = ApplicationStatusHistory::query()->toBase()
            ->selectRaw('to_status, count(distinct application_id) as total')
            ->groupBy('to_status')
            ->pluck('total', 'to_status');
        $previous = null;
        $funnel = [];

        foreach (self::FUNNEL as $status) {
            $count = $status === ApplicationStatus::Submitted ? $total : (int) $reached->get($status->value, 0);
            $funnel[] = [
                'status' => $status,
                'count' => $count,
                'conversion' => $this->percent($count, $total),
                'from_previous' => $previous === null ? null : $this->percent($count, $previous),
            ];
            $previous = $count;
        }

        return $funnel;
    }

    /**
     * Offers that accept applications now, largest group first. Remote offers have no city.
     *
     * @param  'type'|'city'  $column
     * @return list<array{name: ?string, count: int}>
     */
    public function activeBy(string $column): array
    {
        return Opportunity::query()->active()->toBase()
            ->select($column)
            ->selectRaw('count(*) as total')
            ->groupBy($column)
            ->orderByDesc('total')
            ->orderBy($column)
            ->get()
            ->map(fn (object $row): array => ['name' => $row->{$column}, 'count' => (int) $row->total])
            ->all();
    }

    /**
     * Time between applying and the employer's first decision, which is "under review" or a direct rejection.
     * Decisions from before applied_at belong to an earlier attempt that was withdrawn, so they are ignored.
     *
     * @return array{average_hours: ?float, reviewed: int, waiting: int, oldest_waiting_at: ?string}
     */
    public function firstReview(): array
    {
        $firstDecisions = DB::table('application_status_histories as history')
            ->join('applications', fn (JoinClause $join) => $join
                ->on('applications.id', '=', 'history.application_id')
                ->on('history.created_at', '>=', 'applications.applied_at'))
            ->whereIn('history.to_status', [ApplicationStatus::UnderReview, ApplicationStatus::Rejected])
            ->groupBy('history.application_id', 'applications.applied_at')
            ->select('applications.applied_at')
            ->selectRaw('min(history.created_at) as decided_at');

        $seconds = DB::getDriverName() === 'sqlite'
            ? "strftime('%s', decided_at) - strftime('%s', applied_at)"
            : 'timestampdiff(second, applied_at, decided_at)';

        $reviewed = DB::query()->fromSub($firstDecisions, 'first_decisions')
            ->selectRaw("count(*) as total, avg({$seconds}) as seconds")
            ->first();
        $waiting = Application::query()->toBase()
            ->where('status', ApplicationStatus::Submitted)
            ->selectRaw('count(*) as total, min(applied_at) as oldest')
            ->first();

        return [
            'average_hours' => $reviewed->seconds === null ? null : round($reviewed->seconds / 3600, 1),
            'reviewed' => (int) $reviewed->total,
            'waiting' => (int) $waiting->total,
            'oldest_waiting_at' => $waiting->oldest === null ? null : Carbon::parse($waiting->oldest)->toJSON(),
        ];
    }

    private function percent(int $part, int $whole): ?float
    {
        return $whole === 0 ? null : round($part / $whole * 100, 1);
    }
}
