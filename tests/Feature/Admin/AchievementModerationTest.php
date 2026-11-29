<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\AchievementModerationStatus;
use App\Filament\Admin\Resources\AchievementResource\Pages\ListAchievements;
use App\Models\Achievement;
use App\Models\AchievementDetail;
use App\Models\AchievementEvidence;
use App\Models\User;
use App\Services\AchievementModerationService;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AchievementModerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Filament::setCurrentPanel('admin');
    }

    public function test_non_admin_cannot_access_moderation_panel_or_service(): void
    {
        $pupil = User::factory()->pupil()->create();
        $achievement = Achievement::factory()->olympiad()->for($pupil)->create();

        $this->actingAs($pupil)
            ->get('/admin')
            ->assertForbidden();

        $this->expectException(AuthorizationException::class);
        app(AchievementModerationService::class)->approve($pupil, $achievement);
    }

    public function test_admin_sees_tabs_in_exact_order_and_can_approve_with_confirmation(): void
    {
        $admin = User::factory()->admin()->create();
        $pupil = User::factory()->pupil()->create();

        $pending = Achievement::factory()->olympiad()->for($pupil)->create([
            'title' => 'Олимпиада на проверке',
            'moderation_status' => AchievementModerationStatus::Pending,
        ]);
        AchievementDetail::factory()->forAchievement($pending)->create([
            'result' => 'Призёр по математике',
        ]);
        AchievementEvidence::factory()->for($pending)->create([
            'url' => 'https://olymp.example.org/proof',
            'file_path' => 'achievement-evidence/diploma.pdf',
        ]);

        $rejected = Achievement::factory()->project()->rejected($admin, 'Нет ссылки')->for($pupil)->create([
            'title' => 'Отклонённый проект',
        ]);
        $approved = Achievement::factory()->certificate()->verified($admin)->for($pupil)->create([
            'title' => 'Принятый сертификат',
        ]);

        $this->actingAs($admin);

        $this->get('/admin')
            ->assertOk()
            ->assertDontSee('Dashboard')
            ->assertSeeInOrder(['Нужно принять', 'Отклонённые', 'Принятые']);

        Livewire::test(ListAchievements::class)
            ->assertSet('activeTab', 'pending')
            ->assertCanSeeTableRecords([$pending])
            ->assertCanNotSeeTableRecords([$rejected, $approved])
            ->mountTableAction('view', $pending)
            ->assertMountedActionModalSee('https://olymp.example.org/proof')
            ->assertMountedActionModalSee('diploma.pdf')
            ->unmountTableAction()
            ->mountTableAction('approve', $pending)
            ->assertMountedActionModalSee('Вы уверены, что хотите подтвердить это достижение?')
            ->unmountTableAction()
            ->callTableAction('approve', $pending)
            ->assertHasNoTableActionErrors()
            ->assertCanNotSeeTableRecords([$pending])
            ->set('activeTab', 'approved')
            ->assertCanSeeTableRecords([$pending, $approved]);

        $pending->refresh();
        $this->assertSame(AchievementModerationStatus::Approved, $pending->moderation_status);
        $this->assertSame($admin->id, $pending->verified_by_admin_id);
        $this->assertNotNull($pending->verified_at);
        $this->assertNull($pending->rejected_at);
        $this->assertNull($pending->rejection_reason);
    }

    public function test_admin_can_reject_achievement_with_reason_and_it_moves_to_rejected_tab(): void
    {
        $admin = User::factory()->admin()->create();
        $pupil = User::factory()->pupil()->create();

        $pending = Achievement::factory()->project()->for($pupil)->create([
            'title' => 'Проект без пруфов',
            'moderation_status' => AchievementModerationStatus::Pending,
        ]);

        $this->actingAs($admin);

        Livewire::test(ListAchievements::class)
            ->assertSet('activeTab', 'pending')
            ->assertCanSeeTableRecords([$pending])
            ->callTableAction('reject', $pending, [
                'rejection_reason' => 'Приложите ссылку на репозиторий или диплом.',
            ])
            ->assertHasNoTableActionErrors()
            ->assertCanNotSeeTableRecords([$pending])
            ->set('activeTab', 'rejected')
            ->assertCanSeeTableRecords([$pending]);

        $pending->refresh();
        $this->assertSame(AchievementModerationStatus::Rejected, $pending->moderation_status);
        $this->assertSame($admin->id, $pending->rejected_by_admin_id);
        $this->assertSame('Приложите ссылку на репозиторий или диплом.', $pending->rejection_reason);
        $this->assertNotNull($pending->rejected_at);
        $this->assertNull($pending->verified_at);
    }
}
