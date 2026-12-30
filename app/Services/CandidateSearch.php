<?php

namespace App\Services;

use App\Enums\UserStatus;
use App\Models\CandidateProfile;
use App\Models\Skill;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

class CandidateSearch
{
    private const PER_PAGE = 12;

    private const MAX_WORDS = 8;

    /**
     * MySQL's full-text index skips shorter words (innodb_ft_min_token_size).
     */
    private const MIN_INDEXED_LENGTH = 3;

    /**
     * MySQL's default stop words of 3 letters or more. They are not in the index, so requiring one would find nobody.
     */
    private const STOP_WORDS = ['about', 'are', 'com', 'for', 'from', 'how', 'that', 'the', 'this', 'was', 'what', 'when', 'where', 'who', 'will', 'with', 'und', 'www'];

    /**
     * Only people who opted in and whose account is active, most recently updated first.
     *
     * @param  array{q: ?string, city: ?string, min_experience: ?int, skills: list<int>}  $filters
     * @return LengthAwarePaginator<int, CandidateProfile>
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->visible()
            ->with(['user:id,name', 'skills' => fn ($query) => $query->orderByDesc('proficiency')->orderBy('name')])
            ->when($filters['city'], fn (Builder $query, string $city) => $query->where('city', $city))
            ->when($filters['min_experience'], fn (Builder $query, int $years) => $query->where('years_experience', '>=', $years))
            ->tap(fn (Builder $query) => $this->haveSkills($query, $filters['skills']))
            ->tap(fn (Builder $query) => $this->matchWords($query, $filters['q'] ?? ''))
            ->latest('updated_at')
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->appends($filters);
    }

    /**
     * @return list<string>
     */
    public function cities(): array
    {
        return $this->visible()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city')->all();
    }

    /**
     * @return Builder<CandidateProfile>
     */
    private function visible(): Builder
    {
        return CandidateProfile::query()
            ->where('is_searchable', true)
            ->whereHas('user', fn (Builder $query) => $query
                ->where('status', UserStatus::Active)
                ->whereNotNull('email_verified_at'));
    }

    /**
     * Every selected skill is required.
     *
     * @param  Builder<CandidateProfile>  $query
     * @param  list<int>  $skillIds
     */
    private function haveSkills(Builder $query, array $skillIds): void
    {
        foreach ($skillIds as $id) {
            $query->whereExists(fn (QueryBuilder $query) => $query
                ->from('candidate_skill')
                ->whereColumn('candidate_profile_id', 'candidate_profiles.id')
                ->where('skill_id', $id));
        }
    }

    /**
     * Letters and digits only, so no LIKE wildcard or full-text operator gets through.
     *
     * @return list<string>
     */
    public function words(string $search): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($search), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_slice(array_values(array_diff(array_unique($words), self::STOP_WORDS)), 0, self::MAX_WORDS);
    }

    /**
     * Every word must start a word of the headline, the bio or a skill name.
     *
     * @param  Builder<CandidateProfile>  $query
     */
    private function matchWords(Builder $query, string $search): void
    {
        foreach ($this->words($search) as $word) {
            $matches = $this->profilesMentioning($word);
            // Looked up first, so MySQL knows how few or many profiles the skill index will return.
            $skillIds = Skill::query()->where(fn (Builder $query) => $this->startsAWord($query, 'name', $word))->pluck('id');

            if ($skillIds->isNotEmpty()) {
                $matches->union(DB::table('candidate_skill')->select('candidate_profile_id')->whereIn('skill_id', $skillIds));
            }

            // A derived table is built once. MySQL would run a bare union again for every profile.
            $query->whereIn('candidate_profiles.id', DB::query()->select('id')->fromSub($matches, 'matches'));
        }
    }

    private function profilesMentioning(string $word): QueryBuilder
    {
        $query = DB::table('candidate_profiles')->select('id');

        if ($query->getConnection()->getDriverName() !== 'sqlite' && mb_strlen($word) >= self::MIN_INDEXED_LENGTH) {
            return $query->whereFullText(['headline', 'bio'], "{$word}*", ['mode' => 'boolean']);
        }

        return $query->where(fn (QueryBuilder $query) => $query
            ->where(fn (QueryBuilder $query) => $this->startsAWord($query, 'headline', $word))
            ->orWhere(fn (QueryBuilder $query) => $this->startsAWord($query, 'bio', $word)));
    }

    /**
     * @param  Builder<Skill>|QueryBuilder  $query
     */
    private function startsAWord(Builder|QueryBuilder $query, string $column, string $word): void
    {
        $query->where($column, 'like', "{$word}%")->orWhere($column, 'like', "% {$word}%");
    }
}
