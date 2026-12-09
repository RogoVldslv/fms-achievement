<?php

declare(strict_types=1);

namespace Tests\Feature\Score;

use App\Enums\AchievementKind;
use App\Enums\AchievementModerationStatus;
use App\Enums\ProfileVisibility;
use App\Enums\UserRole;
use App\Models\Achievement;
use App\Models\ExamResult;
use App\Models\ExamSubject;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\AchievementModerationService;
use App\Services\AchievementService;
use App\Services\ExamResultService;
use App\Services\UserScoreService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserScoreServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_formula_calculates_score_from_exam_average_approved_achievements_and_graduation_year(): void
    {
        $this->assertSame(2023, UserScoreService::FIRST_GRADUATION_YEAR);
        $this->assertSame(1.0, UserScoreService::EXAM_AVERAGE_WEIGHT);
        $this->assertSame(40, UserScoreService::ACHIEVEMENT_WEIGHT);
        $this->assertSame(20, UserScoreService::GRADUATION_YEAR_WEIGHT);

        $admin = User::factory()->admin()->create();
        $alumnus = User::factory()->alumnus()->create([
            'school_graduation_year' => 2025,
        ]);

        $subjectOne = ExamSubject::factory()->create();
        $subjectTwo = ExamSubject::factory()->create();

        ExamResult::factory()->create([
            'user_id' => $alumnus->id,
            'exam_subject_id' => $subjectOne->id,
            'score' => 98,
        ]);
        ExamResult::factory()->create([
            'user_id' => $alumnus->id,
            'exam_subject_id' => $subjectTwo->id,
            'score' => 95,
        ]);

        Achievement::factory()->olympiad()->verified($admin)->for($alumnus)->count(2)->create();
        Achievement::factory()->project()->for($alumnus)->create([
            'moderation_status' => AchievementModerationStatus::Pending,
        ]);
        Achievement::factory()->certificate()->rejected($admin, 'Нет файла')->for($alumnus)->create();

        $score = app(UserScoreService::class)->calculate($alumnus);

        // avg(98, 95) * 1.0 + 2 * 40 + (2025 - 2023) * 20 = 96.5 + 80 + 40 = 216.5
        $this->assertSame(216.5, $score);
    }

    public function test_formula_handles_missing_exams_achievements_and_null_graduation_year(): void
    {
        $admin = User::factory()->admin()->create([
            'school_graduation_year' => null,
        ]);

        $score = app(UserScoreService::class)->calculate($admin);

        $this->assertSame(0.0, $score);
    }

    public function test_formula_handles_graduation_year_before_first_graduation_year(): void
    {
        $alumnus = User::factory()->alumnus()->create([
            'school_graduation_year' => 2020,
        ]);

        $updated = app(UserScoreService::class)->recalculate($alumnus);

        $this->assertSame(-60.0, $updated->score);
        $this->assertDatabaseHas('users', [
            'id' => $alumnus->id,
            'score' => -60.0,
        ]);
    }

    public function test_alumnus_creating_and_deleting_achievement_recalculates_score(): void
    {
        $alumnus = User::factory()->alumnus()->create([
            'school_graduation_year' => 2024,
        ]);

        $achievementService = app(AchievementService::class);

        $achievement = $achievementService->create($alumnus, [
            'kind' => AchievementKind::Olympiad,
            'title' => 'Олимпиада Физтех',
        ]);

        $this->assertSame(AchievementModerationStatus::Approved, $achievement->moderation_status);
        $this->assertSame(60.0, $alumnus->refresh()->score);

        $achievementService->delete($alumnus, $achievement);

        $this->assertSame(20.0, $alumnus->refresh()->score);
    }

    public function test_pupil_moderation_approve_reject_approve_is_idempotent_and_deducts_on_reject(): void
    {
        $admin = User::factory()->admin()->create();
        $pupil = User::factory()->pupil()->create([
            'school_graduation_year' => 2027,
        ]);

        $achievement = app(AchievementService::class)->create($pupil, [
            'kind' => AchievementKind::Olympiad,
            'title' => 'Всероссийская олимпиада',
        ]);

        $this->assertSame(AchievementModerationStatus::Pending, $achievement->moderation_status);
        $this->assertSame(80.0, $pupil->refresh()->score);

        $moderationService = app(AchievementModerationService::class);

        $moderationService->approve($admin, $achievement);
        $this->assertSame(120.0, $pupil->refresh()->score);

        $moderationService->reject($admin, $achievement, 'Приложите диплом');
        $this->assertSame(80.0, $pupil->refresh()->score);

        $moderationService->approve($admin, $achievement);
        $this->assertSame(120.0, $pupil->refresh()->score);

        $moderationService->approve($admin, $achievement);
        $this->assertSame(120.0, $pupil->refresh()->score);
    }

    public function test_pupil_editing_approved_achievement_deducts_score_until_reapproved(): void
    {
        $admin = User::factory()->admin()->create();
        $pupil = User::factory()->pupil()->create([
            'school_graduation_year' => 2027,
        ]);

        $achievementService = app(AchievementService::class);
        $moderationService = app(AchievementModerationService::class);

        $achievement = $achievementService->create($pupil, [
            'kind' => AchievementKind::Project,
            'title' => 'Исследовательский проект',
        ]);

        $moderationService->approve($admin, $achievement);
        $this->assertSame(120.0, $pupil->refresh()->score);

        $updated = $achievementService->update($pupil, $achievement, [
            'title' => 'Обновлённый проект',
        ]);

        $this->assertSame(AchievementModerationStatus::Pending, $updated->moderation_status);
        $this->assertSame(80.0, $pupil->refresh()->score);

        $moderationService->approve($admin, $updated);
        $this->assertSame(120.0, $pupil->refresh()->score);
    }

    public function test_exam_result_create_and_delete_recalculates_score(): void
    {
        $alumnus = User::factory()->alumnus()->create([
            'school_graduation_year' => 2023,
        ]);

        $subjectOne = ExamSubject::factory()->create();
        $subjectTwo = ExamSubject::factory()->create();

        $examResultService = app(ExamResultService::class);

        $firstExam = $examResultService->create($alumnus, [
            'exam_subject_id' => $subjectOne->id,
            'score' => 90,
        ]);
        $this->assertSame(90.0, $alumnus->refresh()->score);

        $examResultService->create($alumnus, [
            'exam_subject_id' => $subjectTwo->id,
            'score' => 100,
        ]);
        $this->assertSame(95.0, $alumnus->refresh()->score);

        $examResultService->delete($alumnus, $firstExam);
        $this->assertSame(100.0, $alumnus->refresh()->score);
    }

    public function test_calculate_all_updates_all_users_matching_individual_calculation(): void
    {
        $admin = User::factory()->admin()->create([
            'school_graduation_year' => null,
            'score' => 50.0,
        ]);

        $alumnus = User::factory()->alumnus()->create([
            'school_graduation_year' => 2025,
            'score' => null,
        ]);
        $subject = ExamSubject::factory()->create();
        ExamResult::factory()->create([
            'user_id' => $alumnus->id,
            'exam_subject_id' => $subject->id,
            'score' => 94,
        ]);
        Achievement::factory()->olympiad()->verified($admin)->for($alumnus)->create();

        $pupil = User::factory()->pupil()->create([
            'school_graduation_year' => 2028,
            'score' => null,
        ]);
        Achievement::factory()->project()->verified($admin)->for($pupil)->create();
        Achievement::factory()->certificate()->for($pupil)->create([
            'moderation_status' => AchievementModerationStatus::Pending,
        ]);

        $olderAlumnus = User::factory()->alumnus()->create([
            'school_graduation_year' => 2020,
            'score' => null,
        ]);

        $scoreService = app(UserScoreService::class);
        $scoreService->calculateAll();

        $this->assertNull($admin->refresh()->score);

        foreach ([$alumnus, $pupil, $olderAlumnus] as $user) {
            $fresh = $user->refresh();
            $this->assertNotNull($fresh->score);
            $this->assertSame($scoreService->calculate($fresh), $fresh->score);
        }
    }

    public function test_catalog_orders_users_by_score_descending_and_excludes_null_score_and_admins(): void
    {
        $userHigh = User::factory()->alumnus()->withProfileVisibility(ProfileVisibility::Public)->create([
            'school_graduation_year' => 2023,
            'score' => 250.0,
        ]);
        $userMid = User::factory()->pupil()->withProfileVisibility(ProfileVisibility::Public)->create([
            'school_graduation_year' => 2024,
            'score' => 120.5,
        ]);
        $userNeg = User::factory()->alumnus()->withProfileVisibility(ProfileVisibility::Public)->create([
            'school_graduation_year' => 2022,
            'score' => -20.0,
        ]);
        User::factory()->pupil()->withProfileVisibility(ProfileVisibility::Public)->create([
            'school_graduation_year' => 2030,
            'score' => null,
        ]);
        User::factory()->admin()->withProfileVisibility(ProfileVisibility::Public)->create([
            'score' => 999.0,
        ]);
        $adminViewer = User::factory()->admin()->withProfileVisibility(ProfileVisibility::Public)->create([
            'score' => null,
        ]);

        $repository = app(UserRepository::class);

        $this->assertSame(
            [$userHigh->id, $userMid->id, $userNeg->id],
            $repository->paginateCatalogForViewer(null)->pluck('id')->all(),
        );
        $this->assertSame(
            [$userHigh->id, $userMid->id, $userNeg->id],
            $repository->paginateCatalogForViewer($adminViewer)->pluck('id')->all(),
        );
    }

    public function test_database_seeder_calculates_scores_for_all_users_idempotently(): void
    {
        $this->seed(DatabaseSeeder::class);

        $firstRunScores = User::query()->orderBy('id')->pluck('score', 'id')->all();

        $this->assertGreaterThan(0, count($firstRunScores));
        $this->assertSame(0, User::query()->where('role', UserRole::Member)->whereNull('score')->count());
        $this->assertSame(0, User::query()->where('role', UserRole::Admin)->whereNotNull('score')->count());

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(0, User::query()->where('role', UserRole::Member)->whereNull('score')->count());
        $this->assertSame(0, User::query()->where('role', UserRole::Admin)->whereNotNull('score')->count());
        $this->assertSame($firstRunScores, User::query()->orderBy('id')->pluck('score', 'id')->all());
    }
}
