<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AchievementKind;
use App\Enums\AchievementModerationStatus;
use App\Models\Achievement;
use App\Models\AchievementDetail;
use App\Models\AchievementEvidence;
use App\Models\User;
use Illuminate\Database\Seeder;

class AchievementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@fms.local')->first();
        $pupil = User::query()->where('email', 'pupil@fms.local')->first();
        $alumnusWorking = User::query()->where('email', 'dmitry@fms.local')->first();

        if (! $admin instanceof User) {
            return;
        }

        if ($pupil instanceof User) {
            $olympiad = Achievement::query()->firstOrCreate(
                [
                    'user_id' => $pupil->id,
                    'kind' => AchievementKind::Olympiad,
                    'title' => 'Всероссийская олимпиада школьников по информатике (региональный этап)',
                ],
                [
                    'description' => 'Выступление на региональном этапе среди 10 классов.',
                    'year' => 2026,
                    'moderation_status' => AchievementModerationStatus::Approved,
                    'verified_at' => now(),
                    'verified_by_admin_id' => $admin->id,
                ],
            );

            AchievementDetail::query()->firstOrCreate(
                ['achievement_id' => $olympiad->id],
                [
                    'achievement_kind' => $olympiad->kind,
                    'result' => 'Призёр',
                ],
            );

            AchievementEvidence::query()->firstOrCreate(
                [
                    'achievement_id' => $olympiad->id,
                    'url' => 'https://olymp.example.org/results/2026',
                ],
            );

            $project = Achievement::query()->firstOrCreate(
                [
                    'user_id' => $pupil->id,
                    'kind' => AchievementKind::Project,
                    'title' => 'Школьный бот расписания уроков',
                ],
                [
                    'description' => 'Telegram-бот для быстрого поиска замен и расписания классов.',
                    'year' => 2026,
                    'moderation_status' => AchievementModerationStatus::Pending,
                    'verified_at' => null,
                    'verified_by_admin_id' => null,
                ],
            );

            AchievementDetail::query()->firstOrCreate(
                ['achievement_id' => $project->id],
                [
                    'achievement_kind' => $project->kind,
                    'result' => 'Автор и разработчик',
                ],
            );
        }

        if ($alumnusWorking instanceof User) {
            $certificate = Achievement::query()->firstOrCreate(
                [
                    'user_id' => $alumnusWorking->id,
                    'kind' => AchievementKind::Certificate,
                    'title' => 'Сертификат ментора летней школы',
                ],
                [
                    'description' => 'Проведение проектной смены для школьников 9-11 классов.',
                    'year' => 2025,
                    'moderation_status' => AchievementModerationStatus::Approved,
                    'verified_at' => now(),
                    'verified_by_admin_id' => $admin->id,
                ],
            );

            AchievementDetail::query()->firstOrCreate(
                ['achievement_id' => $certificate->id],
                [
                    'achievement_kind' => $certificate->kind,
                    'result' => null,
                ],
            );
        }
    }
}
