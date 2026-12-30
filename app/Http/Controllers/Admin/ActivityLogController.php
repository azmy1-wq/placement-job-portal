<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $action = $request->query('action');
        $action = is_string($action) ? ActivityAction::tryFrom($action) : null;

        return Inertia::render('Admin/ActivityLog', [
            'entries' => JsonResource::collection(
                ActivityLog::query()
                    ->with('user:id,name,role')
                    ->when($action, fn (Builder $query, ActivityAction $action) => $query->where('action', $action))
                    ->latest()
                    ->latest('id')
                    ->paginate(25)
                    ->withQueryString()
            ),
            'action' => $action,
            'actions' => ActivityAction::cases(),
        ]);
    }
}
