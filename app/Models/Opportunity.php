<?php

namespace App\Models;

use App\Enums\OpportunityStatus;
use App\Enums\OpportunityType;
use App\Enums\WorkMode;
use Database\Factories\OpportunityFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Opportunity extends Model
{
    /** @use HasFactory<OpportunityFactory> */
    use HasFactory;

    /**
     * Company, author, slug, status, dates and review note are set by OpportunityService and ModerationService.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'description',
        'type',
        'work_mode',
        'city',
        'min_years_experience',
        'salary_min',
        'salary_max',
        'currency',
        'deadline_at',
    ];

    /**
     * Mirrors the column defaults, so a model created in this request has them too.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'min_years_experience' => 0,
        'status' => 'draft',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => OpportunityType::class,
            'work_mode' => WorkMode::class,
            'status' => OpportunityStatus::class,
            'min_years_experience' => 'integer',
            'salary_min' => 'integer',
            'salary_max' => 'integer',
            'submitted_at' => 'datetime',
            'published_at' => 'datetime',
            'deadline_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'posted_by');
    }

    /**
     * @return BelongsToMany<Skill, $this>
     */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class)->withPivot('is_required');
    }

    /**
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * Published and still open to applications.
     *
     * @param  Builder<Opportunity>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', OpportunityStatus::Published)
            ->where(fn (Builder $query) => $query
                ->whereNull('deadline_at')
                ->orWhere('deadline_at', '>', now()));
    }

    /**
     * @param  Builder<Opportunity>  $query
     */
    public function scopeForCompany(Builder $query, Company $company): void
    {
        $query->where('company_id', $company->id);
    }

    /**
     * The same rule as scopeActive, for a record that is already loaded.
     */
    public function isActive(): bool
    {
        return $this->status === OpportunityStatus::Published
            && ($this->deadline_at === null || $this->deadline_at->isFuture());
    }

    /**
     * Published at some point and not taken down. It may be closed or past its deadline.
     */
    public function isPublic(): bool
    {
        return in_array($this->status, [OpportunityStatus::Published, OpportunityStatus::Closed], true);
    }
}
