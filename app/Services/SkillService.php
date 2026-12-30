<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Exceptions\BusinessRuleException;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SkillService
{
    public function __construct(private readonly ActivityLogger $activity) {}

    public function create(string $name, User $admin): Skill
    {
        return DB::transaction(function () use ($name, $admin): Skill {
            $skill = Skill::query()->create(['name' => $name, 'slug' => $this->slug($name)]);
            $this->activity->record(ActivityAction::SkillCreated, $skill, $admin, ['name' => $name]);

            return $skill;
        });
    }

    /**
     * Profiles and opportunities point to the row, so they all show the new name.
     */
    public function rename(Skill $skill, string $name, User $admin): void
    {
        if ($skill->name === $name) {
            return;
        }

        DB::transaction(function () use ($skill, $name, $admin): void {
            $previous = $skill->name;
            $skill->update(['name' => $name, 'slug' => $this->slug($name, $skill)]);
            $this->activity->record(ActivityAction::SkillRenamed, $skill, $admin, ['name' => $name, 'previous_name' => $previous]);
        });
    }

    public function delete(Skill $skill, User $admin): void
    {
        DB::transaction(function () use ($skill, $admin): void {
            if ($skill->opportunities()->exists() || $skill->candidateProfiles()->exists()) {
                throw new BusinessRuleException('This skill is in use. Rename it instead.');
            }

            $this->activity->record(ActivityAction::SkillDeleted, $skill, $admin, ['name' => $skill->name]);
            $skill->delete();
        });
    }

    /**
     * "C", "C++" and "C#" all give the slug "c", so a taken or empty slug gets a random ending.
     */
    private function slug(string $name, ?Skill $except = null): string
    {
        $slug = Str::slug($name);
        $taken = Skill::query()->where('slug', $slug)->when($except, fn ($query) => $query->whereKeyNot($except->id))->exists();

        return $slug === '' || $taken ? trim("{$slug}-".Str::lower(Str::random(6)), '-') : $slug;
    }
}
