<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Enums\AchievementModerationStatus;
use App\Enums\ContactVisibility;
use App\Enums\EducationKind;
use App\Enums\ProfileVisibility;
use App\Livewire\CatalogPage;
use App\Models\Achievement;
use App\Models\AchievementDetail;
use App\Models\ContactType;
use App\Models\Education;
use App\Models\ExamResult;
use App\Models\ExamSubject;
use App\Models\User;
use App\Models\UserContact;
use Database\Seeders\ContactTypeSeeder;
use Database\Seeders\ExamSubjectSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogAndVisibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed([ExamSubjectSeeder::class, ContactTypeSeeder::class]);
    }

    public function test_catalog_enforces_profile_visibility_for_guest_member_and_admin(): void
    {
        $publicUser = User::factory()->alumnus()->withProfileVisibility(ProfileVisibility::Public)->create([
            'last_name' => 'Публичный',
            'first_name' => 'Иван',
        ]);
        $membersUser = User::factory()->pupil()->withProfileVisibility(ProfileVisibility::Members)->create([
            'last_name' => 'Участников',
            'first_name' => 'Пётр',
        ]);
        $privateUser = User::factory()->pupil()->withProfileVisibility(ProfileVisibility::Private)->create([
            'last_name' => 'Скрытый',
            'first_name' => 'Олег',
        ]);
        $adminPublic = User::factory()->admin()->withProfileVisibility(ProfileVisibility::Public)->create([
            'last_name' => 'ПубличныйАдмин',
            'first_name' => 'Олег',
        ]);

        // Guest sees only Public members (never Members, Private, or Admins)
        $this->get(route('home'))
            ->assertOk()
            ->assertSee($publicUser->fullName())
            ->assertDontSee($membersUser->fullName())
            ->assertDontSee($privateUser->fullName())
            ->assertDontSee($adminPublic->fullName());

        // Public authenticated user sees Public + Members of others, never self, Private, or Admins
        $this->actingAs($publicUser)
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('member-card-'.$publicUser->id)
            ->assertDontSee(route('profiles.show', $publicUser))
            ->assertSee($membersUser->fullName())
            ->assertDontSee($privateUser->fullName())
            ->assertDontSee($adminPublic->fullName());

        // Members-only authenticated user sees Public + other Members, never self, Private, or Admins
        $this->actingAs($membersUser)
            ->get(route('home'))
            ->assertOk()
            ->assertSee($publicUser->fullName())
            ->assertDontSee('member-card-'.$membersUser->id)
            ->assertDontSee(route('profiles.show', $membersUser))
            ->assertDontSee($privateUser->fullName())
            ->assertDontSee($adminPublic->fullName());

        // Private authenticated user sees Public + Members, never self (Private) or Admins
        $this->actingAs($privateUser)
            ->get(route('home'))
            ->assertOk()
            ->assertSee($publicUser->fullName())
            ->assertSee($membersUser->fullName())
            ->assertDontSee('member-card-'.$privateUser->id)
            ->assertDontSee(route('profiles.show', $privateUser))
            ->assertDontSee($adminPublic->fullName());

        // Admin sees Public + Members of members, never Private or any Admin
        $adminViewer = User::factory()->admin()->withProfileVisibility(ProfileVisibility::Private)->create([
            'last_name' => 'Смотрящий',
            'first_name' => 'Админ',
        ]);

        $this->actingAs($adminViewer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee($publicUser->fullName())
            ->assertSee($membersUser->fullName())
            ->assertDontSee('member-card-'.$adminViewer->id)
            ->assertDontSee(route('profiles.show', $adminViewer))
            ->assertDontSee($adminPublic->fullName())
            ->assertDontSee(route('profiles.show', $adminPublic))
            ->assertDontSee($privateUser->fullName());
    }

    public function test_catalog_cards_render_alumnus_and_pupil_preview_and_only_approved_achievements(): void
    {
        $admin = User::factory()->admin()->withProfileVisibility(ProfileVisibility::Private)->create();

        $alumnus = User::factory()->alumnus()->withProfileVisibility(ProfileVisibility::Public)->create([
            'last_name' => 'Смирнова',
            'first_name' => 'Анна',
            'school_graduation_year' => 2024,
            'avatar_path' => 'https://example.org/anna-closeup.jpg',
        ]);

        Education::factory()->for($alumnus)->create([
            'kind' => EducationKind::University,
            'organization_name' => 'МГУ имени М.В. Ломоносова',
            'program_name' => 'Прикладная математика',
        ]);

        $math = ExamSubject::query()->where('code', 'mathematics')->firstOrFail();
        $russian = ExamSubject::query()->where('code', 'russian')->firstOrFail();

        ExamResult::factory()->create(['user_id' => $alumnus->id, 'exam_subject_id' => $math->id, 'score' => 98]);
        ExamResult::factory()->create(['user_id' => $alumnus->id, 'exam_subject_id' => $russian->id, 'score' => 94]);

        $pupil = User::factory()->pupil()->withProfileVisibility(ProfileVisibility::Public)->create([
            'last_name' => 'Петров',
            'first_name' => 'Иван',
            'school_graduation_year' => 2028,
        ]);

        $approved = Achievement::factory()->olympiad()->verified($admin)->for($pupil)->create([
            'title' => 'Одобренная олимпиада ФМШ',
            'year' => 2026,
        ]);
        AchievementDetail::factory()->forAchievement($approved)->create([
            'result' => 'Победитель финала',
        ]);

        Achievement::factory()->project()->for($pupil)->create([
            'title' => 'Секретный черновик на проверке',
            'moderation_status' => AchievementModerationStatus::Pending,
        ]);
        Achievement::factory()->certificate()->rejected($admin, 'Нет подписи')->for($pupil)->create([
            'title' => 'Отклонённый сертификат',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('https://example.org/anna-closeup.jpg')
            ->assertSee('Выпускник · Выпуск 2024')
            ->assertSee('МГУ имени М.В. Ломоносова')
            ->assertSee('Математика')
            ->assertSee('98')
            ->assertSee('Сумма: 192')
            ->assertSee('Ученик · Выпуск 2028')
            ->assertSee('Одобренная олимпиада ФМШ')
            ->assertSee('Победитель финала')
            ->assertDontSee('Секретный черновик на проверке')
            ->assertDontSee('Отклонённый сертификат');
    }

    public function test_catalog_filters_by_search_graduation_year_and_exam_subject(): void
    {
        $admin = User::factory()->admin()->withProfileVisibility(ProfileVisibility::Private)->create();
        $math = ExamSubject::query()->where('code', 'mathematics')->firstOrFail();
        $physics = ExamSubject::query()->where('code', 'physics')->firstOrFail();

        $alumnus2023 = User::factory()->alumnus()->withProfileVisibility(ProfileVisibility::Public)->create([
            'last_name' => 'Волкова',
            'first_name' => 'Елена',
            'school_graduation_year' => 2023,
        ]);
        Education::factory()->for($alumnus2023)->create([
            'kind' => EducationKind::University,
            'organization_name' => 'МФТИ',
        ]);
        ExamResult::factory()->create(['user_id' => $alumnus2023->id, 'exam_subject_id' => $math->id, 'score' => 96]);

        $pupil2028 = User::factory()->pupil()->withProfileVisibility(ProfileVisibility::Public)->create([
            'last_name' => 'Кузнецов',
            'first_name' => 'Артём',
            'school_graduation_year' => 2028,
        ]);
        $approvedAchievement = Achievement::factory()->olympiad()->verified($admin)->for($pupil2028)->create([
            'title' => 'Турнир Ломоносова',
        ]);
        AchievementDetail::factory()->forAchievement($approvedAchievement)->create([
            'result' => 'Диплом первой степени',
        ]);

        $pendingAchievement = Achievement::factory()->project()->for($pupil2028)->create([
            'title' => 'Неодобренный проект',
            'moderation_status' => AchievementModerationStatus::Pending,
        ]);
        AchievementDetail::factory()->forAchievement($pendingAchievement)->create([
            'result' => 'Скрытый результат на проверке',
        ]);

        $pupilPhysics = User::factory()->pupil()->withProfileVisibility(ProfileVisibility::Public)->create([
            'last_name' => 'Морозов',
            'first_name' => 'Никита',
            'school_graduation_year' => 2027,
        ]);
        ExamResult::factory()->create(['user_id' => $pupilPhysics->id, 'exam_subject_id' => $physics->id, 'score' => 65]);

        // Filter by graduation_year
        $this->get(route('home', ['graduation_year' => 2028]))
            ->assertOk()
            ->assertSee($pupil2028->fullName())
            ->assertDontSee($alumnus2023->fullName());

        // Filter by exam_subject_id
        $this->get(route('home', ['exam_subject_id' => $math->id]))
            ->assertOk()
            ->assertSee($alumnus2023->fullName())
            ->assertDontSee($pupil2028->fullName())
            ->assertDontSee($pupilPhysics->fullName());

        // Search by name, approved achievement title, and approved achievement result
        $this->get(route('home', ['search' => 'Волкова']))
            ->assertOk()
            ->assertSee($alumnus2023->fullName())
            ->assertDontSee($pupil2028->fullName());

        $this->get(route('home', ['search' => 'Турнир Ломоносова']))
            ->assertOk()
            ->assertSee($pupil2028->fullName())
            ->assertDontSee($alumnus2023->fullName());

        $this->get(route('home', ['search' => 'Диплом первой степени']))
            ->assertOk()
            ->assertSee($pupil2028->fullName())
            ->assertDontSee($alumnus2023->fullName());

        // Search does NOT match pending achievement title or result
        $this->get(route('home', ['search' => 'Неодобренный']))
            ->assertOk()
            ->assertDontSee($pupil2028->fullName());

        $this->get(route('home', ['search' => 'Скрытый результат']))
            ->assertOk()
            ->assertDontSee($pupil2028->fullName());

        // Livewire reactive filtering and resetFilters
        Livewire::test(CatalogPage::class)
            ->set('search', 'Волкова')
            ->assertSee($alumnus2023->fullName())
            ->assertDontSee($pupil2028->fullName())
            ->call('resetFilters')
            ->assertSet('search', '')
            ->assertSee($alumnus2023->fullName())
            ->assertSee($pupil2028->fullName());
    }

    public function test_catalog_cards_show_alumnus_latest_achievement_and_overflow_peek_for_alumnus_and_pupil(): void
    {
        $admin = User::factory()->admin()->withProfileVisibility(ProfileVisibility::Private)->create();

        $alumnusMany = User::factory()->alumnus()->withProfileVisibility(ProfileVisibility::Public)->create([
            'school_graduation_year' => 2025,
            'score' => 200.0,
        ]);
        Achievement::factory()->olympiad()->verified($admin)->for($alumnusMany)->create([
            'title' => 'Ачивка Выпускника 2024',
            'year' => 2024,
        ]);
        Achievement::factory()->olympiad()->verified($admin)->for($alumnusMany)->create([
            'title' => 'Ачивка Выпускника 2025',
            'year' => 2025,
        ]);
        Achievement::factory()->olympiad()->verified($admin)->for($alumnusMany)->create([
            'title' => 'Ачивка Выпускника 2026',
            'year' => 2026,
        ]);
        Achievement::factory()->project()->for($alumnusMany)->create([
            'title' => 'Ожидающая Ачивка Выпускника',
            'year' => 2026,
            'moderation_status' => AchievementModerationStatus::Pending,
        ]);

        $pupilMany = User::factory()->pupil()->withProfileVisibility(ProfileVisibility::Public)->create([
            'school_graduation_year' => 2027,
            'score' => 150.0,
        ]);
        Achievement::factory()->project()->verified($admin)->for($pupilMany)->create([
            'title' => 'Ачивка Ученика 2024',
            'year' => 2024,
        ]);
        Achievement::factory()->project()->verified($admin)->for($pupilMany)->create([
            'title' => 'Ачивка Ученика 2025',
            'year' => 2025,
        ]);
        Achievement::factory()->project()->verified($admin)->for($pupilMany)->create([
            'title' => 'Ачивка Ученика 2026',
            'year' => 2026,
        ]);

        $alumnusSingle = User::factory()->alumnus()->withProfileVisibility(ProfileVisibility::Public)->create([
            'school_graduation_year' => 2023,
            'score' => 100.0,
        ]);
        Achievement::factory()->certificate()->verified($admin)->for($alumnusSingle)->create([
            'title' => 'Единственное достижение выпускника',
            'year' => 2023,
        ]);

        $pupilTwo = User::factory()->pupil()->withProfileVisibility(ProfileVisibility::Public)->create([
            'school_graduation_year' => 2028,
            'score' => 90.0,
        ]);
        Achievement::factory()->certificate()->verified($admin)->for($pupilTwo)->create([
            'title' => 'Первая ачивка ученика',
            'year' => 2025,
        ]);
        Achievement::factory()->certificate()->verified($admin)->for($pupilTwo)->create([
            'title' => 'Вторая ачивка ученика',
            'year' => 2026,
        ]);

        $this->get(route('home', ['graduation_year' => 2025]))
            ->assertOk()
            ->assertSee('Ачивка Выпускника 2026')
            ->assertSee('Ачивка Выпускника 2025')
            ->assertSee('… ещё 2')
            ->assertDontSee('Ачивка Выпускника 2024')
            ->assertDontSee('Ожидающая Ачивка Выпускника');

        $this->get(route('home', ['graduation_year' => 2027]))
            ->assertOk()
            ->assertSee('Ачивка Ученика 2026')
            ->assertSee('Ачивка Ученика 2025')
            ->assertSee('Ачивка Ученика 2024')
            ->assertSee('… ещё 1');

        $this->get(route('home', ['graduation_year' => 2023]))
            ->assertOk()
            ->assertSee('Единственное достижение выпускника')
            ->assertDontSee('… ещё');

        $this->get(route('home', ['graduation_year' => 2028]))
            ->assertOk()
            ->assertSee('Вторая ачивка ученика')
            ->assertSee('Первая ачивка ученика')
            ->assertDontSee('… ещё');
    }

    public function test_catalog_search_prioritizes_matching_achievement_first_on_alumnus_and_pupil_cards(): void
    {
        $admin = User::factory()->admin()->withProfileVisibility(ProfileVisibility::Private)->create();

        $alumnus = User::factory()->alumnus()->withProfileVisibility(ProfileVisibility::Public)->create([
            'school_graduation_year' => 2025,
            'score' => 200.0,
        ]);
        $alumnusMatch = Achievement::factory()->olympiad()->verified($admin)->for($alumnus)->create([
            'title' => 'Турнир Ломоносова',
            'year' => 2024,
        ]);
        AchievementDetail::factory()->forAchievement($alumnusMatch)->create([
            'result' => 'Призёр',
        ]);
        Achievement::factory()->olympiad()->verified($admin)->for($alumnus)->create([
            'title' => 'Всероссийская олимпиада',
            'year' => 2026,
        ]);

        $pupil = User::factory()->pupil()->withProfileVisibility(ProfileVisibility::Public)->create([
            'school_graduation_year' => 2027,
            'score' => 150.0,
        ]);
        $pupilMatch = Achievement::factory()->olympiad()->verified($admin)->for($pupil)->create([
            'title' => 'Олимпиада школьников',
            'year' => 2023,
        ]);
        AchievementDetail::factory()->forAchievement($pupilMatch)->create([
            'result' => 'Диплом турнира Ломоносова',
        ]);
        Achievement::factory()->project()->verified($admin)->for($pupil)->create([
            'title' => 'Олимпиада Физтех',
            'year' => 2025,
        ]);
        Achievement::factory()->project()->verified($admin)->for($pupil)->create([
            'title' => 'Московская олимпиада',
            'year' => 2026,
        ]);

        $withoutSearch = Livewire::test(CatalogPage::class)
            ->assertSeeInOrder(['Всероссийская олимпиада', 'Турнир Ломоносова'])
            ->assertSeeInOrder(['Московская олимпиада', 'Олимпиада Физтех', 'Олимпиада школьников']);

        $alumnus->load([
            'achievements' => static fn ($relation) => $relation->with('detail')->orderByDesc('year')->orderByDesc('id'),
        ]);
        $pupil->load([
            'achievements' => static fn ($relation) => $relation->with('detail')->orderByDesc('year')->orderByDesc('id'),
        ]);

        $this->assertSame(
            ['Всероссийская олимпиада'],
            $withoutSearch->instance()->cardAchievementsFor($alumnus)['visible']->pluck('title')->all(),
        );
        $this->assertSame(
            ['Московская олимпиада', 'Олимпиада Физтех'],
            $withoutSearch->instance()->cardAchievementsFor($pupil)['visible']->pluck('title')->all(),
        );

        $this->get(route('home', ['search' => 'ломоносова']))
            ->assertOk()
            ->assertSeeInOrder(['Турнир Ломоносова', 'Всероссийская олимпиада'])
            ->assertSeeInOrder(['Олимпиада школьников', 'Московская олимпиада', 'Олимпиада Физтех']);

        $withSearch = Livewire::test(CatalogPage::class)
            ->set('search', 'ломоносова');

        $this->assertSame(
            ['Турнир Ломоносова'],
            $withSearch->instance()->cardAchievementsFor($alumnus)['visible']->pluck('title')->all(),
        );
        $this->assertSame(
            ['Олимпиада школьников', 'Московская олимпиада'],
            $withSearch->instance()->cardAchievementsFor($pupil)['visible']->pluck('title')->all(),
        );
    }

    public function test_profile_page_enforces_profile_visibility_and_shows_only_approved_achievements(): void
    {
        $admin = User::factory()->admin()->withProfileVisibility(ProfileVisibility::Public)->create();
        $member = User::factory()->pupil()->withProfileVisibility(ProfileVisibility::Members)->create();
        $publicTarget = User::factory()->pupil()->withProfileVisibility(ProfileVisibility::Public)->create();
        $privateTarget = User::factory()->pupil()->withProfileVisibility(ProfileVisibility::Private)->create();

        Achievement::factory()->olympiad()->verified($admin)->for($publicTarget)->create([
            'title' => 'Подтверждённая олимпиада',
        ]);
        Achievement::factory()->project()->for($publicTarget)->create([
            'title' => 'Ожидающий проект',
            'moderation_status' => AchievementModerationStatus::Pending,
        ]);
        Achievement::factory()->certificate()->rejected($admin, 'Ошибка')->for($publicTarget)->create([
            'title' => 'Отклонённый сертификат',
        ]);

        // Guest access
        $this->get(route('profiles.show', $publicTarget))
            ->assertOk()
            ->assertSee('Подтверждённая олимпиада')
            ->assertDontSee('Ожидающий проект')
            ->assertDontSee('Отклонённый сертификат');

        $this->get(route('profiles.show', $member))->assertForbidden();
        $this->get(route('profiles.show', $admin))->assertForbidden();
        $this->get(route('profiles.show', $privateTarget))->assertForbidden();

        // Member access (cannot view own /users/{self} regardless of profile visibility)
        $this->actingAs($member)->get(route('profiles.show', $publicTarget))->assertOk();
        $this->actingAs($member)->get(route('profiles.show', $member))->assertForbidden();
        $this->actingAs($member)->get(route('profiles.show', $admin))->assertForbidden();
        $this->actingAs($member)->get(route('profiles.show', $privateTarget))->assertForbidden();
        $this->actingAs($publicTarget)->get(route('profiles.show', $publicTarget))->assertForbidden();

        // Admin access (also sees only approved achievements on public profile view, never admin or private profiles)
        $this->actingAs($admin)
            ->get(route('profiles.show', $publicTarget))
            ->assertOk()
            ->assertSee('Подтверждённая олимпиада')
            ->assertDontSee('Ожидающий проект')
            ->assertDontSee('Отклонённый сертификат');

        $this->actingAs($admin)->get(route('profiles.show', $member))->assertOk();
        $this->actingAs($admin)->get(route('profiles.show', $admin))->assertForbidden();
        $this->actingAs($admin)->get(route('profiles.show', $privateTarget))->assertForbidden();

        // Owner access to own Private profile is also forbidden on /users/{id}
        $this->actingAs($privateTarget)->get(route('profiles.show', $privateTarget))->assertForbidden();
    }

    public function test_profile_page_enforces_contact_visibility_for_guest_member_and_admin(): void
    {
        $telegram = ContactType::query()->where('code', 'telegram')->firstOrFail();

        $admin = User::factory()->admin()->create();
        $member = User::factory()->pupil()->create();

        $publicContactsUser = User::factory()
            ->alumnus()
            ->withProfileVisibility(ProfileVisibility::Public)
            ->withContactVisibility(ContactVisibility::Public)
            ->create();
        UserContact::factory()->create([
            'user_id' => $publicContactsUser->id,
            'contact_type_id' => $telegram->id,
            'value' => 'public_tg_user',
        ]);

        $membersContactsUser = User::factory()
            ->alumnus()
            ->withProfileVisibility(ProfileVisibility::Public)
            ->withContactVisibility(ContactVisibility::Members)
            ->create();
        UserContact::factory()->create([
            'user_id' => $membersContactsUser->id,
            'contact_type_id' => $telegram->id,
            'value' => 'members_tg_user',
        ]);

        $onRequestContactsUser = User::factory()
            ->alumnus()
            ->withProfileVisibility(ProfileVisibility::Public)
            ->withContactVisibility(ContactVisibility::OnRequest)
            ->create();
        UserContact::factory()->create([
            'user_id' => $onRequestContactsUser->id,
            'contact_type_id' => $telegram->id,
            'value' => 'onrequest_tg_user',
        ]);

        $privateContactsUser = User::factory()
            ->alumnus()
            ->withProfileVisibility(ProfileVisibility::Public)
            ->withContactVisibility(ContactVisibility::Private)
            ->create();
        UserContact::factory()->create([
            'user_id' => $privateContactsUser->id,
            'contact_type_id' => $telegram->id,
            'value' => 'private_tg_user',
        ]);

        // Guest: sees only Public contacts
        $this->get(route('profiles.show', $publicContactsUser))->assertOk()->assertSee('@public_tg_user');
        $this->get(route('profiles.show', $membersContactsUser))->assertOk()->assertDontSee('@members_tg_user');
        $this->get(route('profiles.show', $onRequestContactsUser))->assertOk()->assertDontSee('@onrequest_tg_user');
        $this->get(route('profiles.show', $privateContactsUser))->assertOk()->assertDontSee('@private_tg_user');

        // Member: sees Public + Members, OnRequest shows request button, Private hides button and shows privacy notice
        $this->actingAs($member)->get(route('profiles.show', $publicContactsUser))->assertOk()->assertSee('@public_tg_user');
        $this->actingAs($member)->get(route('profiles.show', $membersContactsUser))->assertOk()->assertSee('@members_tg_user');
        $this->actingAs($member)
            ->get(route('profiles.show', $onRequestContactsUser))
            ->assertOk()
            ->assertDontSee('@onrequest_tg_user')
            ->assertSee('Отправить запрос на контакты');
        $this->actingAs($member)
            ->get(route('profiles.show', $privateContactsUser))
            ->assertOk()
            ->assertDontSee('@private_tg_user')
            ->assertDontSee('Отправить запрос на контакты')
            ->assertSee('Участник скрыл контакты настройками приватности.');

        // Admin: sees Public + Members, NOT OnRequest or Private
        $this->actingAs($admin)->get(route('profiles.show', $publicContactsUser))->assertOk()->assertSee('@public_tg_user');
        $this->actingAs($admin)->get(route('profiles.show', $membersContactsUser))->assertOk()->assertSee('@members_tg_user');
        $this->actingAs($admin)
            ->get(route('profiles.show', $onRequestContactsUser))
            ->assertOk()
            ->assertDontSee('@onrequest_tg_user')
            ->assertSee('Отправить запрос на контакты');
        $this->actingAs($admin)
            ->get(route('profiles.show', $privateContactsUser))
            ->assertOk()
            ->assertDontSee('@private_tg_user')
            ->assertDontSee('Отправить запрос на контакты')
            ->assertSee('Участник скрыл контакты настройками приватности.');

        // Own /users/{self} page is forbidden even for Private/OnRequest owners
        $this->actingAs($onRequestContactsUser)->get(route('profiles.show', $onRequestContactsUser))->assertForbidden();
        $this->actingAs($privateContactsUser)->get(route('profiles.show', $privateContactsUser))->assertForbidden();
    }

    public function test_catalog_pagination_renders_custom_russian_paginator_and_supports_page_jump(): void
    {
        User::factory()
            ->count(75)
            ->alumnus()
            ->withProfileVisibility(ProfileVisibility::Public)
            ->create();

        Livewire::test(CatalogPage::class)
            ->assertOk()
            ->assertSee('Показано')
            ->assertSee('из')
            ->assertSee('75')
            ->assertSee('Перейти')
            ->set('jumpToPage', '4')
            ->call('goToInputPage', 7)
            ->assertSet('jumpToPage', '')
            ->assertSee('Страница 4 из 7');
    }
}
