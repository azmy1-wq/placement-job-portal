<?php

/**
 * Measures the admin pages: query counts and EXPLAIN plans, before and after.
 *
 *   php scripts/profile-admin-queries.php --fill   (first run: rebuilds the tables with generated rows)
 *   php scripts/profile-admin-queries.php
 *
 * "Before" is written for this comparison. The app never shipped these loops, because strict mode raises an error on
 * lazy loading. For the plans, "before" hides the new index with IGNORE INDEX, so nothing is dropped.
 *
 * It only runs on a MySQL database whose name ends in "_profile", because --fill erases everything in it.
 */

use App\Enums\ApplicationStatus;
use App\Enums\OpportunityStatus;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Company;
use App\Models\Opportunity;
use App\Services\AnalyticsService;
use App\Services\ModerationService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (DB::getDriverName() !== 'mysql' || ! str_ends_with(DB::getDatabaseName(), '_profile')) {
    exit('Set DB_CONNECTION=mysql and DB_DATABASE to a database whose name ends in "_profile".'.PHP_EOL);
}

if (in_array('--fill', $argv, true)) {
    fill();
}

echo 'MySQL '.DB::scalar('select version()').PHP_EOL;

foreach (['opportunities', 'applications', 'application_status_histories', 'activity_logs'] as $table) {
    echo "  {$table}: ".number_format(DB::table($table)->count()).' rows'.PHP_EOL;
}

queryCounts();
plans();

function queryCounts(): void
{
    $analytics = app(AnalyticsService::class);
    $moderation = app(ModerationService::class);

    // Only for the "before" versions: the app itself keeps lazy loading forbidden.
    Model::preventLazyLoading(false);

    $pairs = [
        'Moderation list (20 rows)' => [
            fn () => Opportunity::query()->where('status', OpportunityStatus::Published)->latest('published_at')->latest('id')->paginate(20)
                ->each(fn (Opportunity $row): array => [$row->company->name, $row->applications()->count()]),
            fn () => $moderation->opportunities(OpportunityStatus::Published),
        ],
        'Company list (20 rows)' => [
            fn () => Company::query()->oldest('id')->paginate(20)
                ->each(fn (Company $row): array => [$row->owner->name, $row->opportunities()->active()->count()]),
            fn () => Company::query()->with('owner:id,name')
                ->withCount(['opportunities as active_opportunities_count' => fn ($query) => $query->active()])
                ->oldest('id')->paginate(20),
        ],
        'Activity log (25 rows)' => [
            fn () => ActivityLog::query()->latest()->latest('id')->paginate(25)->each(fn (ActivityLog $row): ?string => $row->user?->name),
            fn () => ActivityLog::query()->with('user:id,name,role')->latest()->latest('id')->paginate(25),
        ],
        'Analytics page' => [
            function (): void {
                foreach (ApplicationStatus::cases() as $status) {
                    Application::query()->where('status', $status)->count();
                    Application::query()->whereHas('statusHistories', fn ($query) => $query->where('to_status', $status))->count();
                }
                foreach (['type', 'city'] as $column) {
                    foreach (Opportunity::query()->distinct()->pluck($column) as $value) {
                        Opportunity::query()->active()->where($column, $value)->count();
                    }
                }
                // The time to first review is left out: a loop would need one query per application.
            },
            fn () => $analytics->overview(),
        ],
    ];

    echo PHP_EOL.'QUERY COUNTS (time is the median of 5 runs)'.PHP_EOL;

    foreach ($pairs as $name => [$before, $after]) {
        printf("%-28s before: %s   after: %s\n", $name, measure($before), measure($after));
    }
}

function measure(Closure $run): string
{
    $times = [];

    foreach (range(1, 5) as $ignored) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $start = hrtime(true);
        $run();
        $times[] = (hrtime(true) - $start) / 1e6;
    }

    sort($times);

    return sprintf('%d queries, %.1f ms', count(DB::getQueryLog()), $times[2]);
}

function plans(): void
{
    $histories = 'histories_to_status_application_created_index';
    // Each query, with the place of the hint marked by {hint}, and the index it is about.
    $queries = [
        'Review queue' => [
            "select id, title from opportunities {hint} where status = 'pending_review' order by submitted_at, id limit 20",
            'opportunities_status_submitted_at_index',
        ],
        'Applications per stage' => [
            'select status, count(*) as total from applications {hint} group by status',
            'applications_status_applied_at_index',
        ],
        'Waiting for a first review' => [
            "select count(*) as total, min(applied_at) as oldest from applications {hint} where status = 'submitted'",
            'applications_status_applied_at_index',
        ],
        'Funnel, first version of the query' => [
            "select to_status, count(distinct application_id) as total from application_status_histories {hint}
             where to_status in ('under_review', 'shortlisted', 'interview', 'offered', 'hired') group by to_status",
            $histories,
        ],
        'Funnel, final version' => [
            'select to_status, count(distinct application_id) as total from application_status_histories {hint} group by to_status',
            $histories,
        ],
        'Time to first review' => [
            "select count(*) as total, avg(timestampdiff(second, applied_at, decided_at)) as seconds from (
                select applications.applied_at, min(history.created_at) as decided_at
                from application_status_histories as history {hint}
                join applications on applications.id = history.application_id and history.created_at >= applications.applied_at
                where history.to_status in ('under_review', 'rejected')
                group by history.application_id, applications.applied_at) as first_decisions",
            $histories,
        ],
        'Active roles by city' => [
            "select city, count(*) as total from opportunities {hint} where status = 'published'
             and (deadline_at is null or deadline_at > now()) group by city order by total desc, city",
            null,
        ],
    ];

    echo PHP_EOL.'EXPLAIN'.PHP_EOL;

    foreach ($queries as $name => [$sql, $index]) {
        echo PHP_EOL."## {$name}".PHP_EOL;

        foreach ($index === null ? ['' => ''] : ["before (without {$index})" => "ignore index ({$index})", 'after' => ''] as $label => $hint) {
            $query = str_replace('{hint}', $hint, $sql);
            echo trim($label.' '.measure(fn () => DB::select($query))).PHP_EOL;

            foreach (DB::select("explain {$query}") as $row) {
                printf(
                    "   table=%s type=%s key=%s rows=%s filtered=%s extra=%s\n",
                    $row->table, $row->type, $row->key ?? 'NULL', $row->rows, $row->filtered, $row->Extra ?? 'NULL',
                );
            }
        }
    }
}

/**
 * About 48,000 applications with a full history. Generated in SQL with a fixed seed, so each run gives the same data.
 */
function fill(): void
{
    Artisan::call('migrate:fresh', ['--force' => true]);
    DB::statement('set session cte_max_recursion_depth = 100000');

    $numbers = fn (int $count): string => "with recursive n as (select 1 as i union all select i + 1 from n where i < {$count})";
    // 0 to 99, fixed for a row and a purpose.
    $dice = fn (string $id, int $salt): string => "(crc32(concat({$id}, '-', {$salt})) % 100)";

    DB::statement("insert into users (name, email, email_verified_at, password, role, created_at, updated_at)
        {$numbers(5200)} select concat('User ', i), concat('user', i, '@example.com'), now(), 'x',
        case when i = 1 then 'admin' when i <= 200 then 'employer' else 'candidate' end, now(), now() from n");
    DB::statement("insert into candidate_profiles (user_id, headline, created_at, updated_at)
        select id, 'Sample candidate', now(), now() from users where role = 'candidate'");
    DB::statement("insert into companies (owner_id, name, slug, verification_status, created_at, updated_at)
        select id, concat('Company ', id), concat('company-', id), if(id % 10 = 0, 'pending', 'verified'), now(), now()
        from users where role = 'employer'");
    DB::statement("insert into opportunities (company_id, posted_by, title, slug, description, type, work_mode, city, status, submitted_at, published_at, deadline_at, created_at, updated_at)
        {$numbers(5000)}
        select c.id, c.owner_id, concat('Role ', i), concat('role-', i), repeat('Sample text. ', 60),
            elt(1 + {$dice('i', 1)} % 4, 'internship', 'full_time', 'part_time', 'contract'),
            if({$dice('i', 2)} < 30, 'remote', 'on_site'),
            if({$dice('i', 2)} < 30, null, elt(1 + {$dice('i', 3)} % 8, 'Springfield', 'Riverton', 'Lakeside', 'Hillview', 'Marlow', 'Ashford', 'Easton', 'Norwood')),
            case when {$dice('i', 4)} < 60 then 'published' when {$dice('i', 4)} < 80 then 'closed' when {$dice('i', 4)} < 90 then 'pending_review' else 'draft' end,
            if({$dice('i', 4)} < 90, now() - interval (100 + i % 80) day, null),
            if({$dice('i', 4)} < 80, now() - interval (90 + i % 80) day, null),
            if({$dice('i', 5)} < 50, now() - interval 30 day + interval {$dice('i', 6)} day, null), now(), now()
        from n join (select id, owner_id, row_number() over (order by id) as position from companies) as c on c.position = 1 + i % 199");

    // Twelve candidates for every role that has been online.
    DB::statement("insert into applications (candidate_profile_id, opportunity_id, status, cover_letter, applied_at, created_at, updated_at)
        {$numbers(12)}
        select p.id, o.id, 'submitted', repeat('Sample letter. ', 30), now() - interval (60 + {$dice("concat(o.id, '-', i)", 7)} % 30) day, now(), now()
        from opportunities as o join n join (select id, row_number() over (order by id) as position from candidate_profiles) as p
            on p.position = 1 + (o.id * 7 + i * 409) % 5000
        where o.status in ('published', 'closed')");
    // steps: how many stages it went through. The last one is replaced by "rejected" for a third of them.
    DB::statement("create temporary table paths as select id, applied_at,
        case when {$dice('id', 8)} < 25 then 0 when {$dice('id', 8)} < 60 then 1 when {$dice('id', 8)} < 80 then 2
             when {$dice('id', 8)} < 90 then 3 when {$dice('id', 8)} < 95 then 4 else 5 end as steps,
        {$dice('id', 9)} < 35 as rejected, 6 + {$dice('id', 10)} as hours from applications");

    foreach (['submitted', 'under_review', 'shortlisted', 'interview', 'offered', 'hired'] as $step => $status) {
        DB::statement("insert into application_status_histories (application_id, to_status, created_at)
            select id, if(rejected and steps = {$step} and steps > 0, 'rejected', '{$status}'), applied_at + interval (hours * {$step}) hour
            from paths where steps >= {$step} order by id");
    }

    DB::statement('update applications join (select application_id, max(id) as last_id from application_status_histories group by application_id) as latest
        on latest.application_id = applications.id join application_status_histories as history on history.id = latest.last_id
        set applications.status = history.to_status');
    DB::statement("insert into activity_logs (user_id, action, subject_type, subject_id, properties, created_at)
        {$numbers(20000)} select 1 + i % 200, 'application.status_changed', 'application', i, '{}', now() - interval i minute from n");
    DB::statement('analyze table users, companies, opportunities, applications, application_status_histories, activity_logs');
}
