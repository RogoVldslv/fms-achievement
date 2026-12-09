<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\AchievementModerationStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\ProfileVisibilityService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class UserRepository
{
    public function __construct(
        private readonly ProfileVisibilityService $profileVisibilityService,
    ) {}

    /**
     * @return Builder<User>
     */
    public function catalogBaseQuery(?User $viewer): Builder
    {
        return $this->profileVisibilityService
            ->applyVisibleProfilesScope(User::query(), $viewer)
            ->where('role', UserRole::Member)
            ->whereNotNull('score');
    }

    /**
     * @param  array{
     *     search?: ?string,
     *     graduation_year?: int|string|null,
     *     exam_subject_id?: int|string|null,
     * }  $filters
     * @return LengthAwarePaginator<int, User>
     */
    public function paginateCatalogForViewer(?User $viewer, array $filters = [], int $perPage = 12): LengthAwarePaginator
    {
        $query = $this->catalogBaseQuery($viewer)
            ->with([
                'educations' => static fn ($relation) => $relation
                    ->orderByDesc('start_date')
                    ->orderByDesc('id'),
                'examResults' => static fn ($relation) => $relation
                    ->with('examSubject')
                    ->orderBy('id'),
                'achievements' => static fn ($relation) => $relation
                    ->where('moderation_status', AchievementModerationStatus::Approved)
                    ->with('detail')
                    ->orderByDesc('year')
                    ->orderByDesc('id'),
            ]);

        $this->applyCatalogFilters($query, $filters);

        return $query
            ->orderByDesc('score')
            ->orderByDesc('school_graduation_year')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @return Collection<int, int>
     */
    public function availableGraduationYearsForViewer(?User $viewer): Collection
    {
        return $this->catalogBaseQuery($viewer)
            ->whereNotNull('school_graduation_year')
            ->distinct()
            ->orderByDesc('school_graduation_year')
            ->pluck('school_graduation_year')
            ->map(static fn (mixed $year): int => (int) $year);
    }

    public function loadProfileForView(User $user, bool $includeContacts = false): User
    {
        $relations = [
            'educations' => static fn ($relation) => $relation
                ->orderByDesc('start_date')
                ->orderByDesc('id'),
            'examResults' => static fn ($relation) => $relation
                ->with('examSubject')
                ->orderBy('id'),
            'achievements' => static fn ($relation) => $relation
                ->where('moderation_status', AchievementModerationStatus::Approved)
                ->with(['detail', 'evidence'])
                ->orderByDesc('year')
                ->orderByDesc('id'),
        ];

        if ($includeContacts) {
            $relations['contacts'] = static fn ($relation) => $relation
                ->with('contactType')
                ->orderBy('id');
        }

        return $user->load($relations);
    }

    /**
     * @param  Builder<User>  $query
     * @param  array{
     *     search?: ?string,
     *     graduation_year?: int|string|null,
     *     exam_subject_id?: int|string|null,
     * }  $filters
     */
    private function applyCatalogFilters(Builder $query, array $filters): void
    {
        $search = filled($filters['search'] ?? null) ? trim((string) $filters['search']) : null;
        if ($search !== null) {
            $like = '%'.addcslashes($search, '\\%_').'%';

            $query->where(static function (Builder $sub) use ($like): void {
                $sub->where('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('middle_name', 'like', $like)
                    ->orWhere('bio', 'like', $like)
                    ->orWhereHas('educations', static function (Builder $educationQuery) use ($like): void {
                        $educationQuery->where('organization_name', 'like', $like)
                            ->orWhere('program_name', 'like', $like);
                    })
                    ->orWhereHas('achievements', static function (Builder $achievementQuery) use ($like): void {
                        $achievementQuery->where('moderation_status', AchievementModerationStatus::Approved)
                            ->where(static function (Builder $subAchievement) use ($like): void {
                                $subAchievement->where('title', 'like', $like)
                                    ->orWhereHas('detail', static function (Builder $detailQuery) use ($like): void {
                                        $detailQuery->where('result', 'like', $like);
                                    });
                            });
                    });
            });
        }

        $graduationYear = $filters['graduation_year'] ?? null;
        if (filled($graduationYear)) {
            $query->where('school_graduation_year', (int) $graduationYear);
        }

        $examSubjectId = filled($filters['exam_subject_id'] ?? null) ? (int) $filters['exam_subject_id'] : null;
        if ($examSubjectId !== null) {
            $query->whereHas('examResults', static function (Builder $examQuery) use ($examSubjectId): void {
                $examQuery->where('exam_subject_id', $examSubjectId);
            });
        }
    }
}
