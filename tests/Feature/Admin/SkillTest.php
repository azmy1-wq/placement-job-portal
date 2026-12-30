<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\CandidateProfile;
use App\Models\Skill;
use App\Models\User;
use Database\Seeders\SkillSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SkillTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_an_admin_adds_renames_and_deletes_a_skill(): void
    {
        $this->post('/admin/skills', ['name' => 'C++'])->assertSessionHasNoErrors();
        $this->post('/admin/skills', ['name' => 'C#'])->assertSessionHasNoErrors();
        $this->post('/admin/skills', ['name' => 'C#'])->assertSessionHasErrors('name');

        $skill = Skill::query()->where('name', 'C#')->sole();
        $this->put("/admin/skills/{$skill->id}", ['name' => 'C++'])->assertSessionHasErrors('name');
        $this->put("/admin/skills/{$skill->id}", ['name' => 'CSharp'])->assertSessionHasNoErrors();
        $this->assertSame(['CSharp', 'csharp'], [$skill->refresh()->name, $skill->slug]);

        $this->delete("/admin/skills/{$skill->id}")->assertSessionHas('success');
        $this->assertModelMissing($skill);
        $this->assertSame(
            ['skill.created', 'skill.created', 'skill.renamed', 'skill.deleted'],
            ActivityLog::query()->orderBy('id')->get()->map(fn (ActivityLog $log): string => $log->action->value)->all(),
        );
    }

    public function test_a_skill_in_use_cannot_be_deleted(): void
    {
        $skill = Skill::factory()->create();
        CandidateProfile::factory()->create()->skills()->attach($skill, ['proficiency' => 3]);

        $this->delete("/admin/skills/{$skill->id}")->assertSessionHas('error');
        $this->assertModelExists($skill);
    }

    public function test_the_skill_list_can_be_loaded_twice(): void
    {
        $this->seed(SkillSeeder::class);
        $this->seed(SkillSeeder::class);

        $this->assertDatabaseCount('skills', 40);
    }
}
