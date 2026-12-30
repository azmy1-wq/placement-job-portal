<?php

namespace Tests\Feature\Candidate;

use App\Models\Application;
use App\Models\CandidateEducation;
use App\Models\CandidateExperience;
use App\Models\CandidateProfile;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'headline' => 'Junior Laravel developer',
            'bio' => 'I like tests.',
            'phone' => '+1-202-555-0100',
            'city' => 'Riverton',
            'years_experience' => 1,
            'is_searchable' => true,
            ...$overrides,
        ];
    }

    public function test_candidate_creates_reads_updates_and_deletes_their_profile(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/candidate/profile', $this->payload())->assertSessionHasNoErrors();
        $this->assertDatabaseHas('candidate_profiles', ['user_id' => $user->id, 'headline' => 'Junior Laravel developer']);

        $user->refresh();
        $this->put('/candidate/profile', $this->payload(['headline' => 'Laravel developer']))->assertSessionHasNoErrors();

        $this->get('/candidate/profile')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Candidate/Profile')
            ->where('profile.headline', 'Laravel developer'));

        $this->delete('/candidate/profile')->assertSessionHas('success');
        $this->assertDatabaseEmpty('candidate_profiles');
    }

    public function test_a_second_profile_is_refused(): void
    {
        $profile = CandidateProfile::factory()->create();

        $this->actingAs($profile->user)->post('/candidate/profile', $this->payload())->assertSessionHas('error');

        $this->assertDatabaseCount('candidate_profiles', 1);
    }

    public function test_a_request_cannot_attach_the_profile_to_another_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->post('/candidate/profile', $this->payload(['user_id' => $other->id]));

        $this->assertSame($user->id, CandidateProfile::query()->sole()->user_id);
    }

    public function test_a_profile_with_applications_cannot_be_deleted(): void
    {
        $profile = Application::factory()->create()->candidateProfile;

        $this->actingAs($profile->user)->delete('/candidate/profile')->assertSessionHas('error');

        $this->assertModelExists($profile);
    }

    public function test_skills_are_replaced_and_validated(): void
    {
        $profile = CandidateProfile::factory()->create();
        [$old, $new] = Skill::factory()->count(2)->create();
        $profile->skills()->attach($old, ['proficiency' => 2]);
        $this->actingAs($profile->user);

        $this->put('/candidate/skills', ['skills' => [['id' => $new->id, 'proficiency' => 6]]])
            ->assertSessionHasErrors('skills.0.proficiency');
        $this->put('/candidate/skills', ['skills' => [['id' => $new->id, 'proficiency' => 4]]])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('candidate_skill', 1);
        $this->assertDatabaseHas('candidate_skill', ['skill_id' => $new->id, 'proficiency' => 4]);
    }

    public function test_education_crud(): void
    {
        $profile = CandidateProfile::factory()->create();
        $data = ['institution' => 'Example University', 'degree' => 'Bachelor', 'field_of_study' => null, 'start_year' => 2020, 'end_year' => 2023];
        $this->actingAs($profile->user);

        $this->post('/candidate/educations', ['end_year' => 2019] + $data)->assertSessionHasErrors('end_year');
        $this->post('/candidate/educations', $data)->assertSessionHasNoErrors();
        $education = $profile->educations()->sole();

        $this->put("/candidate/educations/{$education->id}", ['degree' => 'Master'] + $data)->assertSessionHasNoErrors();
        $this->assertSame('Master', $education->refresh()->degree);

        $this->delete("/candidate/educations/{$education->id}");
        $this->assertModelMissing($education);
    }

    public function test_experience_crud(): void
    {
        $profile = CandidateProfile::factory()->create();
        $data = ['company_name' => 'Example Ltd', 'job_title' => 'Intern', 'start_date' => '2024-02-01', 'end_date' => null, 'description' => null];
        $this->actingAs($profile->user);

        $this->post('/candidate/experiences', ['end_date' => '2024-01-01'] + $data)->assertSessionHasErrors('end_date');
        $this->post('/candidate/experiences', $data)->assertSessionHasNoErrors();
        $experience = $profile->experiences()->sole();

        $this->put("/candidate/experiences/{$experience->id}", ['job_title' => 'Developer'] + $data)->assertSessionHasNoErrors();
        $this->assertSame('Developer', $experience->refresh()->job_title);

        $this->delete("/candidate/experiences/{$experience->id}");
        $this->assertModelMissing($experience);
    }

    public function test_a_candidate_cannot_change_the_entries_of_another(): void
    {
        $education = CandidateEducation::factory()->create();
        $experience = CandidateExperience::factory()->create();
        $this->actingAs(CandidateProfile::factory()->create()->user);

        $this->put("/candidate/educations/{$education->id}", [])->assertForbidden();
        $this->delete("/candidate/educations/{$education->id}")->assertForbidden();
        $this->put("/candidate/experiences/{$experience->id}", [])->assertForbidden();
        $this->delete("/candidate/experiences/{$experience->id}")->assertForbidden();

        $this->assertModelExists($education);
        $this->assertModelExists($experience);
    }
}
