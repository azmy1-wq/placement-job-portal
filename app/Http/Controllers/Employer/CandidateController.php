<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Http\Resources\CandidateResource;
use App\Models\CandidateProfile;
use App\Models\Skill;
use App\Services\CandidateSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CandidateController extends Controller
{
    private const MAX_SKILLS = 10;

    public function index(Request $request, CandidateSearch $search): Response|RedirectResponse
    {
        $access = Gate::inspect('search', CandidateProfile::class);

        if ($access->denied()) {
            return to_route('employer.company.show')->with('error', $access->message());
        }

        $filters = $this->filters($request);
        $candidates = $search->paginate($filters);

        // An old link can point past the end after people have opted out.
        if ($candidates->currentPage() > $candidates->lastPage()) {
            return redirect()->to($candidates->url($candidates->lastPage()));
        }

        return Inertia::render('Employer/Candidates/Index', [
            'candidates' => CandidateResource::collection($candidates),
            'filters' => $filters,
            'options' => fn (): array => [
                'cities' => $search->cities(),
                'skills' => Skill::query()->orderBy('name')->get(['id', 'name']),
            ],
        ]);
    }

    /**
     * Unknown values are ignored rather than refused, because people edit and share these URLs.
     *
     * @return array{q: ?string, city: ?string, min_experience: ?int, skills: list<int>}
     */
    private function filters(Request $request): array
    {
        $text = function (string $key) use ($request): ?string {
            $value = $request->query($key);

            return is_string($value) && trim($value) !== '' ? Str::limit(trim($value), 100, '') : null;
        };

        $years = filter_var($text('min_experience'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 60]]);
        $skills = array_filter(Arr::wrap($request->query('skills')), fn (mixed $id): bool => is_string($id) && ctype_digit($id));

        return [
            'q' => $text('q'),
            'city' => $text('city'),
            'min_experience' => $years ?: null,
            'skills' => $skills === [] ? [] : Skill::query()
                ->whereKey(array_slice($skills, 0, self::MAX_SKILLS))
                ->orderBy('name')
                ->pluck('id')
                ->all(),
        ];
    }
}
