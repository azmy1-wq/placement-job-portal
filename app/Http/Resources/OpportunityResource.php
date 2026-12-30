<?php

namespace App\Http\Resources;

use App\Models\Opportunity;
use App\Models\Skill;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Opportunity
 */
class OpportunityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'description' => $this->description,
            'type' => $this->type,
            'work_mode' => $this->work_mode,
            'city' => $this->city,
            'min_years_experience' => $this->min_years_experience,
            'salary_min' => $this->salary_min,
            'salary_max' => $this->salary_max,
            'currency' => $this->currency,
            'status' => $this->status,
            // Only for the owner, because this resource is also used on public pages.
            'review_note' => $this->when($request->user()?->ownsCompany($this->company_id) ?? false, $this->review_note),
            'submitted_at' => $this->submitted_at,
            'published_at' => $this->published_at,
            'deadline_at' => $this->deadline_at,
            'company' => $this->whenLoaded('company', fn (): array => [
                'name' => $this->company->name,
                // An unverified company has no public page to link to.
                'slug' => $this->company->isVerified() ? $this->company->slug : null,
                'city' => $this->company->city,
                'industry' => $this->company->industry,
                'website' => $this->company->website,
                'description' => $this->company->description,
            ]),
            'skills' => $this->whenLoaded('skills', fn (): array => $this->skills->map(fn (Skill $skill): array => [
                'id' => $skill->id,
                'name' => $skill->name,
                'is_required' => (bool) $skill->pivot->is_required,
            ])->all()),
        ];
    }
}
