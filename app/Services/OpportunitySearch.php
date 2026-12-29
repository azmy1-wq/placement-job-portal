<?php

namespace App\Services;

use App\Enums\OpportunityType;
use App\Enums\WorkMode;
use App\Models\Opportunity;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class OpportunitySearch
{
    public const PER_PAGE = 12;

    private const MAX_WORDS = 8;

    /**
     * Unknown values are ignored rather than refused, because people edit and share these URLs.
     *
     * @param  array<string, mixed>  $query
     * @return array{q: ?string, work_mode: ?WorkMode, type: ?OpportunityType, city: ?string}
     */
    public function filters(array $query): array
    {
        $text = function (string $key) use ($query): ?string {
            $value = $query[$key] ?? null;

            return is_string($value) && trim($value) !== '' ? Str::limit(trim($value), 100, '') : null;
        };

        return [
            'q' => $text('q'),
            'work_mode' => WorkMode::tryFrom($text('work_mode') ?? ''),
            'type' => OpportunityType::tryFrom($text('type') ?? ''),
            'city' => $text('city'),
        ];
    }

    /**
     * Only active opportunities, newest first. The filters are kept in the page links.
     *
     * @param  array{q: ?string, work_mode: ?WorkMode, type: ?OpportunityType, city: ?string}  $filters
     * @return LengthAwarePaginator<int, Opportunity>
     */
    public function paginate(array $filters, int $perPage = self::PER_PAGE): LengthAwarePaginator
    {
        return Opportunity::query()
            ->active()
            ->with(['company', 'skills'])
            ->when($filters['q'] !== null, fn (Builder $query) => $this->matchWords($query, $filters['q']))
            ->when($filters['work_mode'], fn (Builder $query, WorkMode $mode) => $query->where('work_mode', $mode))
            ->when($filters['type'], fn (Builder $query, OpportunityType $type) => $query->where('type', $type))
            ->when($filters['city'], fn (Builder $query, string $city) => $query->where('city', $city))
            ->latest('published_at')
            ->latest('id')
            ->paginate($perPage)
            ->appends([
                ...$filters,
                'work_mode' => $filters['work_mode']?->value,
                'type' => $filters['type']?->value,
            ]);
    }

    /**
     * Cities that have at least one active opportunity.
     *
     * @return list<string>
     */
    public function cities(): array
    {
        return Opportunity::query()->active()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city')->all();
    }

    /**
     * Every word must appear in the title, the company name or a skill.
     *
     * @param  Builder<Opportunity>  $query
     */
    private function matchWords(Builder $query, string $search): void
    {
        foreach (Str::of($search)->squish()->explode(' ')->take(self::MAX_WORDS) as $word) {
            // Escaped, so a typed % or _ is a plain character. "!" works the same on MySQL and SQLite.
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word).'%';

            $query->where(fn (Builder $query) => $query
                ->whereRaw("title like ? escape '!'", [$pattern])
                ->orWhereHas('company', fn (Builder $query) => $query->whereRaw("companies.name like ? escape '!'", [$pattern]))
                ->orWhereHas('skills', fn (Builder $query) => $query->whereRaw("skills.name like ? escape '!'", [$pattern])));
        }
    }
}
