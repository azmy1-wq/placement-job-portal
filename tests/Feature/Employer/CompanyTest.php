<?php

namespace Tests\Feature\Employer;

use App\Enums\VerificationStatus;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyTest extends TestCase
{
    use RefreshDatabase;

    private const DATA = [
        'name' => 'Example Studio',
        'industry' => 'Software',
        'website' => 'https://studio.example.com',
        'city' => 'Riverton',
        'description' => 'We build examples.',
    ];

    public function test_employer_creates_updates_and_deletes_their_company(): void
    {
        $employer = User::factory()->employer()->create();

        $this->actingAs($employer)->post('/employer/companies', self::DATA)->assertSessionHasNoErrors();
        $company = Company::query()->sole();
        $this->assertSame($employer->id, $company->owner_id);
        $employer->refresh();

        $this->get('/employer/company')->assertOk();
        $this->put("/employer/companies/{$company->id}", ['city' => 'Marlow'] + self::DATA)->assertSessionHasNoErrors();
        $this->assertSame('Marlow', $company->refresh()->city);

        $this->delete("/employer/companies/{$company->id}")->assertSessionHas('success');
        $this->assertModelMissing($company);
    }

    public function test_a_request_cannot_verify_its_own_company(): void
    {
        $this->actingAs(User::factory()->employer()->create())
            ->post('/employer/companies', self::DATA + ['verification_status' => 'verified']);

        $this->assertSame(VerificationStatus::Pending, Company::query()->sole()->verification_status);
    }

    public function test_renaming_a_verified_company_sends_it_back_to_verification(): void
    {
        $company = Company::factory()->verified()->create();
        $data = $company->only(['name', 'industry', 'website', 'city', 'description']);
        $this->actingAs($company->owner);

        $this->put("/employer/companies/{$company->id}", ['city' => 'Elsewhere'] + $data);
        $this->assertTrue($company->refresh()->isVerified());

        $this->put("/employer/companies/{$company->id}", ['name' => 'Another Name'] + $data);
        $this->assertFalse($company->refresh()->isVerified());
    }

    public function test_another_employer_gets_403(): void
    {
        $company = Company::factory()->create();
        $this->actingAs(Company::factory()->create()->owner);

        $this->put("/employer/companies/{$company->id}", self::DATA)->assertForbidden();
        $this->delete("/employer/companies/{$company->id}")->assertForbidden();

        $this->assertModelExists($company);
    }

    public function test_a_company_with_opportunities_cannot_be_deleted(): void
    {
        $company = Opportunity::factory()->create()->company;

        $this->actingAs($company->owner)->delete("/employer/companies/{$company->id}")->assertSessionHas('error');

        $this->assertModelExists($company);
    }
}
