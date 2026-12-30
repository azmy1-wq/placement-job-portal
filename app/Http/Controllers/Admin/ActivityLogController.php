<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $action = $request->query('action');
        $action = is_string($action) ? ActivityAction::tryFrom($action) : null;

        $filters = [
            'action' => $action,
            'user' => $this->text($request, 'user'),
            'from' => $this->date($request, 'from'),
            'to' => $this->date($request, 'to'),
        ];

        return Inertia::render('Admin/ActivityLog', [
            'entries' => JsonResource::collection(
                ActivityLog::query()
                    ->with('user:id,name,role')
                    ->when($action, fn (Builder $query, ActivityAction $action) => $query->where('action', $action))
                    ->when($filters['user'], fn (Builder $query, string $user) => $query
                        ->whereHas('user', fn (Builder $query) => $query
                            ->whereAny(['name', 'email'], 'like', '%'.str_replace(['%', '_'], '', $user).'%')))
                    ->when($filters['from'], fn (Builder $query, string $date) => $query->where('created_at', '>=', $date))
                    ->when($filters['to'], fn (Builder $query, string $date) => $query
                        ->where('created_at', '<', Carbon::parse($date)->addDay()))
                    ->latest()
                    ->latest('id')
                    ->paginate(25)
                    ->withQueryString()
            ),
            'filters' => $filters,
            'actions' => ActivityAction::cases(),
        ]);
    }

    private function text(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) && trim($value) !== '' ? Str::limit(trim($value), 100, '') : null;
    }

    /**
     * An unknown date is ignored rather than refused, like the other filters.
     */
    private function date(Request $request, string $key): ?string
    {
        $value = $this->text($request, $key);

        return $value !== null && Carbon::canBeCreatedFromFormat($value, 'Y-m-d') ? $value : null;
    }
}
