<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\AchievementModerationStatus;
use App\Models\Achievement;
use App\Models\User;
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
}
