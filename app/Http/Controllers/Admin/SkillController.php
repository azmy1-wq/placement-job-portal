<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SkillRequest;
use App\Models\Skill;
use App\Services\SkillService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The role:admin middleware guards these routes. Every admin may edit every skill, so there is no policy.
 */
class SkillController extends Controller
{
    public function __construct(private readonly SkillService $skills) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Skills', [
            'skills' => Skill::query()
                ->select(['id', 'name'])
                ->withCount(['opportunities', 'candidateProfiles'])
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function store(SkillRequest $request): RedirectResponse
    {
        $skill = $this->skills->create($request->validated('name'), $request->user());

        return back()->with('success', "{$skill->name} is added.");
    }

    public function update(SkillRequest $request, Skill $skill): RedirectResponse
    {
        $this->skills->rename($skill, $request->validated('name'), $request->user());

        return back()->with('success', 'Skill renamed.');
    }

    public function destroy(Request $request, Skill $skill): RedirectResponse
    {
        $this->skills->delete($skill, $request->user());

        return back()->with('success', "{$skill->name} is deleted.");
    }
}
