<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\AchievementModerationStatus;
use App\Models\Achievement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class AchievementRepository
{
    /**
     * @return Collection<int, Achievement>
     */
    public function approvedPortfolioAchievementsForUser(User $user): Collection
    {
        return Achievement::query()
            ->where('user_id', $user->id)
            ->where('moderation_status', AchievementModerationStatus::Approved)
            ->with(['detail', 'evidence'])
            ->orderByDesc('year')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return Collection<int, Achievement>
     */
    public function moderationQueueForUser(User $user): Collection
    {
        return Achievement::query()
            ->where('user_id', $user->id)
            ->whereIn('moderation_status', [
                AchievementModerationStatus::Pending,
                AchievementModerationStatus::Rejected,
            ])
            ->with(['detail', 'evidence'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();
    }

    public function countModerationQueueForUser(User $user): int
    {
        return Achievement::query()
            ->where('user_id', $user->id)
            ->whereIn('moderation_status', [
                AchievementModerationStatus::Pending,
                AchievementModerationStatus::Rejected,
            ])
            ->count();
    }

    /**
     * @return Builder<Achievement>
     */
    public function adminModerationBaseQuery(): Builder
    {
        return Achievement::query()
            ->with(['user', 'detail', 'evidence', 'verifiedByAdmin', 'rejectedByAdmin'])
            ->withCount('evidence')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');
    }

    /**
     * @return array{pending: int, rejected: int, approved: int}
     */
    public function moderationTabCounts(): array
    {
        $counts = Achievement::query()
            ->selectRaw('moderation_status, COUNT(*) as total')
            ->groupBy('moderation_status')
            ->pluck('total', 'moderation_status');

        return [
            'pending' => (int) ($counts[AchievementModerationStatus::Pending->value] ?? 0),
            'rejected' => (int) ($counts[AchievementModerationStatus::Rejected->value] ?? 0),
            'approved' => (int) ($counts[AchievementModerationStatus::Approved->value] ?? 0),
        ];
    }
}
