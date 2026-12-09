<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AchievementModerationStatus;
use App\Enums\UserRole;
use App\Models\Achievement;
use App\Models\ExamResult;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class UserScoreService
{
    public const int FIRST_GRADUATION_YEAR = 2023;

    public const float EXAM_AVERAGE_WEIGHT = 1.0;

    public const int ACHIEVEMENT_WEIGHT = 40;

    public const int GRADUATION_YEAR_WEIGHT = 20;

    public function calculate(User $user): float
    {
        $averageExamScore = (float) (ExamResult::query()
            ->where('user_id', $user->id)
            ->avg('score') ?? 0.0);

        $approvedAchievementsCount = Achievement::query()
            ->where('user_id', $user->id)
            ->where('moderation_status', AchievementModerationStatus::Approved)
            ->count();

        return $this->computeScore(
            $averageExamScore,
            $approvedAchievementsCount,
            $user->school_graduation_year,
        );
    }

    public function recalculate(User $user): User
    {
        if ($user->isAdmin()) {
            $user->forceFill(['score' => null])->save();

            return $user->refresh();
        }

        $score = $this->calculate($user);

        $user->forceFill(['score' => $score])->save();

        return $user->refresh();
    }

    public function calculateAll(): void
    {
        User::query()
            ->where('role', UserRole::Admin)
            ->whereNotNull('score')
            ->update(['score' => null]);

        $examAverages = ExamResult::query()
            ->selectRaw('user_id, AVG(score) as avg_score')
            ->groupBy('user_id')
            ->pluck('avg_score', 'user_id');

        $approvedCounts = Achievement::query()
            ->selectRaw('user_id, COUNT(*) as total')
            ->where('moderation_status', AchievementModerationStatus::Approved)
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        User::query()
            ->select(['id', 'school_graduation_year'])
            ->where('role', UserRole::Member)
            ->chunkById(200, function (Collection $users) use ($examAverages, $approvedCounts): void {
                foreach ($users as $user) {
                    $score = $this->computeScore(
                        (float) ($examAverages[$user->id] ?? 0.0),
                        (int) ($approvedCounts[$user->id] ?? 0),
                        $user->school_graduation_year,
                    );

                    User::query()
                        ->whereKey($user->id)
                        ->update(['score' => $score]);
                }
            });
    }

    private function computeScore(float $averageExamScore, int $approvedAchievementsCount, ?int $graduationYear): float
    {
        $graduationYearBonus = $graduationYear !== null
            ? ($graduationYear - self::FIRST_GRADUATION_YEAR) * self::GRADUATION_YEAR_WEIGHT
            : 0;

        $score = ($averageExamScore * self::EXAM_AVERAGE_WEIGHT)
            + ($approvedAchievementsCount * self::ACHIEVEMENT_WEIGHT)
            + $graduationYearBonus;

        return round($score, 2);
    }
}
