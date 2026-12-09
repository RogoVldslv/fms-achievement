<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AchievementModerationStatus;
use App\Models\Achievement;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class AchievementModerationService
{
    public function __construct(
        private readonly UserScoreService $userScoreService,
    ) {}

    /**
     * @throws AuthorizationException
     */
    public function approve(User $admin, Achievement $achievement): Achievement
    {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Подтверждать достижения может только администратор.');
        }

        return DB::transaction(function () use ($admin, $achievement): Achievement {
            $locked = Achievement::query()->lockForUpdate()->findOrFail($achievement->id);

            $locked->update([
                'moderation_status' => AchievementModerationStatus::Approved,
                'verified_at' => now(),
                'verified_by_admin_id' => $admin->id,
                'rejected_at' => null,
                'rejected_by_admin_id' => null,
                'rejection_reason' => null,
            ]);

            $this->recalculateOwnerScore($locked);

            return $locked->fresh(['user', 'detail', 'evidence', 'verifiedByAdmin', 'rejectedByAdmin']) ?? $locked;
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function reject(User $admin, Achievement $achievement, string $reason): Achievement
    {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Отклонять достижения может только администратор.');
        }

        return DB::transaction(function () use ($admin, $achievement, $reason): Achievement {
            $locked = Achievement::query()->lockForUpdate()->findOrFail($achievement->id);

            $locked->update([
                'moderation_status' => AchievementModerationStatus::Rejected,
                'rejected_at' => now(),
                'rejected_by_admin_id' => $admin->id,
                'rejection_reason' => trim($reason),
                'verified_at' => null,
                'verified_by_admin_id' => null,
            ]);

            $this->recalculateOwnerScore($locked);

            return $locked->fresh(['user', 'detail', 'evidence', 'verifiedByAdmin', 'rejectedByAdmin']) ?? $locked;
        });
    }

    private function recalculateOwnerScore(Achievement $achievement): void
    {
        $owner = $achievement->user;

        if ($owner instanceof User) {
            $this->userScoreService->recalculate($owner);
        }
    }
}
