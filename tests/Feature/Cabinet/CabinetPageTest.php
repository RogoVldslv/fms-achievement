<?php

declare(strict_types=1);

namespace Tests\Feature\Cabinet;

use App\Enums\AchievementKind;
use App\Enums\AchievementModerationStatus;
use App\Enums\ContactRequestStatus;
use App\Enums\ContactVisibility;
use App\Enums\EducationKind;
use App\Enums\EducationStatus;
use App\Enums\ProfileVisibility;
use App\Filament\Cabinet\Pages\CabinetPage;
use App\Models\Achievement;
use App\Models\AchievementDetail;
use App\Models\ContactRequest;
use App\Models\ContactType;
use App\Models\ExamResult;
use App\Models\ExamSubject;
use App\Models\User;
use App\Models\UserContact;
use App\Repositories\ContactRequestRepository;
use App\Services\EducationService;
use Database\Seeders\ContactTypeSeeder;
use Database\Seeders\ExamSubjectSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CabinetPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed([ExamSubjectSeeder::class, ContactTypeSeeder::class]);
    }

    public function test_pupil_cabinet_renders_visibility_contacts_and_exam_grid(): void
    {
        $admin = User::factory()->admin()->create();
        $pupil = User::factory()->pupil()->create([
            'first_name' => 'Александр',
            'last_name' => 'Смирнов',
            'school_graduation_year' => 2026,
            'bio' => 'Учусь в 11 физмат-классе ФМШ.',
            'profile_visibility' => ProfileVisibility::Public,
            'contact_visibility' => ContactVisibility::OnRequest,
        ]);

        $telegramType = ContactType::query()->where('code', 'telegram')->firstOrFail();
        UserContact::factory()->create([
            'user_id' => $pupil->id,
            'contact_type_id' => $telegramType->id,
            'value' => 'asmirnov_fms',
        ]);

        $math = ExamSubject::query()->where('code', 'mathematics')->firstOrFail();
        $russian = ExamSubject::query()->where('code', 'russian')->firstOrFail();
        $informatics = ExamSubject::query()->where('code', 'informatics')->firstOrFail();

        foreach ([[$math, 96], [$russian, 98], [$informatics, 73]] as [$subject, $score]) {
            ExamResult::factory()->create([
                'user_id' => $pupil->id,
                'exam_subject_id' => $subject->id,
                'score' => $score,
            ]);
        }

        $olympiad = Achievement::factory()->olympiad()->verified($admin)->for($pupil)->create([
            'title' => 'Всесибирская олимпиада школьников',
            'year' => 2026,
        ]);
        AchievementDetail::factory()->forAchievement($olympiad)->create([
            'result' => 'Призёр всероссийского этапа ВСОШ',
        ]);

        $pending = Achievement::factory()->project()->for($pupil)->create([
            'title' => 'Проект на проверке',
            'moderation_status' => AchievementModerationStatus::Pending,
        ]);
        $rejected = Achievement::factory()->project()->rejected($admin, 'Нужен скан диплома')->for($pupil)->create([
            'title' => 'Отклонённый проект',
        ]);

        $this->actingAs($pupil);

        Livewire::test(CabinetPage::class)
            ->assertOk()
            ->assertSee('Смирнов Александр')
            ->assertSee('СА')
            ->assertSee('Ученик · Выпуск 2026')
            ->assertSee('@asmirnov_fms')
            ->assertSee('Сумма баллов')
            ->assertSee('267')
            ->assertSee('Всесибирская олимпиада школьников')
            ->assertSee('Призёр всероссийского этапа ВСОШ')
            ->assertDontSee('Образование')
            ->assertSet('profileVisibility', ProfileVisibility::Public->value)
            ->assertSet('contactVisibility', ContactVisibility::OnRequest->value)
            ->set('profileVisibility', ProfileVisibility::Members->value)
            ->set('contactVisibility', ContactVisibility::Private->value)
            ->call('setActiveTab', 'moderation')
            ->assertSee($pending->title)
            ->assertSee($rejected->title)
            ->assertSee('Нужен скан диплома');

        $pupil->refresh();
        $this->assertSame(ProfileVisibility::Members, $pupil->profile_visibility);
        $this->assertSame(ContactVisibility::Private, $pupil->contact_visibility);
    }

    public function test_edit_contacts_validates_contact_values_by_type(): void
    {
        $pupil = User::factory()->pupil()->create();
        $email = ContactType::query()->where('code', 'email')->firstOrFail();
        $phone = ContactType::query()->where('code', 'phone')->firstOrFail();
        $telegram = ContactType::query()->where('code', 'telegram')->firstOrFail();
        $github = ContactType::query()->where('code', 'github')->firstOrFail();

        $this->actingAs($pupil);

        Livewire::test(CabinetPage::class)
            ->callAction('editContacts', [
                'contacts' => [
                    ['contact_type_id' => $email->id, 'value' => 'bad-email'],
                    ['contact_type_id' => $phone->id, 'value' => '123'],
                    ['contact_type_id' => $telegram->id, 'value' => '@ab'],
                    ['contact_type_id' => $github->id, 'value' => 'not-a-url'],
                ],
            ])
            ->assertHasActionErrors([
                'contacts.0.value',
                'contacts.1.value',
                'contacts.2.value',
                'contacts.3.value',
            ]);
    }

    public function test_exam_grid_column_spans_match_subject_count_rules(): void
    {
        $page = new CabinetPage;

        // 3 blocks total (2 subjects + sum): all 3 in one row (col-span-2 each)
        $this->assertSame('sm:col-span-2', $page->examSubjectColSpanClass(0, 2));
        $this->assertSame('sm:col-span-2', $page->examSubjectColSpanClass(1, 2));
        $this->assertSame('sm:col-span-2', $page->examSumColSpanClass(2));

        // 4 blocks total (3 subjects + sum): 3 on first row, sum full width on second row
        $this->assertSame('sm:col-span-2', $page->examSubjectColSpanClass(0, 3));
        $this->assertSame('sm:col-span-2', $page->examSubjectColSpanClass(1, 3));
        $this->assertSame('sm:col-span-2', $page->examSubjectColSpanClass(2, 3));
        $this->assertSame('sm:col-span-6', $page->examSumColSpanClass(3));

        // 5 blocks total (4 subjects + sum): 3 on first row, 4th + sum share second row
        $this->assertSame('sm:col-span-2', $page->examSubjectColSpanClass(2, 4));
        $this->assertSame('sm:col-span-3', $page->examSubjectColSpanClass(3, 4));
        $this->assertSame('sm:col-span-3', $page->examSumColSpanClass(4));

        // 6 blocks total (5 subjects + sum): 3 on first row, 2 subjects + sum on second row
        $this->assertSame('sm:col-span-2', $page->examSubjectColSpanClass(0, 5));
        $this->assertSame('sm:col-span-2', $page->examSubjectColSpanClass(3, 5));
        $this->assertSame('sm:col-span-2', $page->examSubjectColSpanClass(4, 5));
        $this->assertSame('sm:col-span-2', $page->examSumColSpanClass(5));
    }

    public function test_pupil_editing_contacts_and_achievements_follows_moderation_rules(): void
    {
        $admin = User::factory()->admin()->create();
        $pupil = User::factory()->pupil()->create();
        $telegram = ContactType::query()->where('code', 'telegram')->firstOrFail();

        $approved = Achievement::factory()->olympiad()->verified($admin)->for($pupil)->create([
            'title' => 'Старая олимпиада',
            'year' => 2025,
        ]);
        AchievementDetail::factory()->forAchievement($approved)->create([
            'result' => 'Призёр',
        ]);

        $this->actingAs($pupil);

        Livewire::test(CabinetPage::class)
            ->callAction('editContacts', [
                'contacts' => [
                    [
                        'contact_type_id' => $telegram->id,
                        'value' => '@new_handle',
                    ],
                ],
            ])
            ->assertHasNoActionErrors()
            ->callAction('createAchievement', [
                'kind' => AchievementKind::Olympiad->value,
                'title' => 'Новая олимпиада',
                'result' => 'Победитель по физике',
                'year' => 2026,
                'description' => 'Финал олимпиады.',
                'evidence' => [
                    ['url' => 'https://example.org/diploma', 'file_path' => null],
                ],
            ])
            ->assertHasNoActionErrors()
            ->callAction('editAchievement', [
                'kind' => AchievementKind::Olympiad->value,
                'title' => 'Обновлённая олимпиада',
                'result' => 'Победитель',
                'year' => 2026,
                'description' => 'Обновлено',
                'evidence' => [],
            ], ['achievement' => $approved->id])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('user_contacts', [
            'user_id' => $pupil->id,
            'contact_type_id' => $telegram->id,
            'value' => 'new_handle',
        ]);

        $created = Achievement::query()->where('title', 'Новая олимпиада')->firstOrFail();
        $this->assertSame(AchievementModerationStatus::Pending, $created->moderation_status);
        $this->assertSame('Победитель по физике', $created->detail?->result);

        $approved->refresh();
        $this->assertSame('Обновлённая олимпиада', $approved->title);
        $this->assertSame(AchievementModerationStatus::Pending, $approved->moderation_status);
        $this->assertNull($approved->verified_at);
        $this->assertNull($approved->verified_by_admin_id);
    }

    public function test_alumnus_can_manage_education_and_publish_without_premoderation(): void
    {
        $alumnus = User::factory()->alumnus()->create();

        $this->actingAs($alumnus);

        Livewire::test(CabinetPage::class)
            ->callAction('editProfile', [
                'bio' => 'Выпускник ФМШ, учусь на ФКН.',
                'educations' => [
                    [
                        'id' => null,
                        'kind' => EducationKind::University->value,
                        'organization_name' => 'НИУ ВШЭ',
                        'program_name' => 'Прикладная математика',
                        'status' => EducationStatus::InProgress->value,
                        'start_date' => '2024-09-01',
                        'end_date' => '2028-06-30',
                        'description' => 'Учусь на бюджетном отделении',
                    ],
                ],
            ])
            ->assertHasNoActionErrors()
            ->callAction('createAchievement', [
                'kind' => AchievementKind::Certificate->value,
                'title' => 'Сертификат ментора',
                'result' => 'Ментор летней школы',
                'year' => 2025,
                'description' => null,
                'evidence' => [],
            ])
            ->assertHasNoActionErrors()
            ->assertSee('НИУ ВШЭ')
            ->assertSee('2024–2028 (ожидается)')
            ->assertSee('Учусь на бюджетном отделении')
            ->assertSee('Сертификат ментора')
            ->assertDontSee('Редактировать образование')
            ->assertDontSee('Баллы ЕГЭ')
            ->assertDontSee('На проверке / Отклонённые')
            ->call('setActiveTab', 'moderation')
            ->assertSet('activeTab', 'portfolio');

        $alumnus->refresh();
        $this->assertSame('Выпускник ФМШ, учусь на ФКН.', $alumnus->bio);
        $this->assertDatabaseHas('education', [
            'user_id' => $alumnus->id,
            'organization_name' => 'НИУ ВШЭ',
        ]);
        $this->assertDatabaseHas('achievements', [
            'user_id' => $alumnus->id,
            'title' => 'Сертификат ментора',
            'moderation_status' => AchievementModerationStatus::Approved->value,
        ]);
    }

    public function test_pupil_cannot_add_education(): void
    {
        $pupil = User::factory()->pupil()->create();

        $this->expectException(AuthorizationException::class);
        app(EducationService::class)->syncForAlumnus($pupil, [
            [
                'kind' => EducationKind::University->value,
                'organization_name' => 'МГУ',
                'status' => EducationStatus::InProgress->value,
                'start_date' => '2026-09-01',
            ],
        ]);
    }

    public function test_user_can_manage_incoming_outgoing_and_accepted_contact_requests(): void
    {
        $receiver = User::factory()->pupil()->create();
        $sender = User::factory()->alumnus()->create();
        $thirdUser = User::factory()->alumnus()->create();
        $privateSender = User::factory()->alumnus()->withProfileVisibility(ProfileVisibility::Private)->create([
            'last_name' => 'СкрытыйОтправитель',
            'first_name' => 'Олег',
        ]);

        $telegram = ContactType::query()->where('code', 'telegram')->firstOrFail();
        UserContact::factory()->create([
            'user_id' => $sender->id,
            'contact_type_id' => $telegram->id,
            'value' => 'sender_tg',
        ]);

        $incoming = ContactRequest::factory()->create([
            'from_user_id' => $sender->id,
            'to_user_id' => $receiver->id,
            'status' => ContactRequestStatus::Pending,
        ]);

        ContactRequest::factory()->create([
            'from_user_id' => $privateSender->id,
            'to_user_id' => $receiver->id,
            'status' => ContactRequestStatus::Pending,
        ]);

        $outgoing = ContactRequest::factory()->create([
            'from_user_id' => $receiver->id,
            'to_user_id' => $thirdUser->id,
            'status' => ContactRequestStatus::Pending,
        ]);

        $this->actingAs($receiver);

        Livewire::test(CabinetPage::class)
            ->call('setActiveTab', 'requests')
            ->assertSee(route('profiles.show', $sender))
            ->assertSee(route('profiles.show', $thirdUser))
            ->assertSee($privateSender->fullName())
            ->assertDontSee(route('profiles.show', $privateSender))
            ->call('acceptContactRequest', $incoming->id)
            ->assertSee('@sender_tg')
            ->call('cancelContactRequest', $outgoing->id)
            ->callAction('revokeContactRequest', [], ['request' => $incoming->id]);

        $incoming->refresh();
        $outgoing->refresh();

        $this->assertSame(ContactRequestStatus::Revoked, $incoming->status);
        $this->assertNotNull($incoming->revoked_at);
        $this->assertSame(ContactRequestStatus::Cancelled, $outgoing->status);
    }

    public function test_cancelled_incoming_contact_request_is_hidden_from_recipient(): void
    {
        $recipient = User::factory()->pupil()->create();
        $cancelledSender = User::factory()->alumnus()->create([
            'last_name' => 'Отменивший',
            'first_name' => 'Иван',
        ]);
        $pendingSender = User::factory()->alumnus()->create([
            'last_name' => 'Ожидающий',
            'first_name' => 'Пётр',
        ]);

        $cancelled = ContactRequest::factory()->cancelled()->create([
            'from_user_id' => $cancelledSender->id,
            'to_user_id' => $recipient->id,
        ]);
        $pending = ContactRequest::factory()->create([
            'from_user_id' => $pendingSender->id,
            'to_user_id' => $recipient->id,
            'status' => ContactRequestStatus::Pending,
        ]);

        $incomingIds = app(ContactRequestRepository::class)
            ->incomingForUser($recipient)
            ->pluck('id')
            ->all();

        $this->assertSame([$pending->id], $incomingIds);
        $this->assertNotContains($cancelled->id, $incomingIds);

        $this->actingAs($recipient);

        Livewire::test(CabinetPage::class)
            ->call('setActiveTab', 'requests')
            ->assertSee($pendingSender->fullName())
            ->assertDontSee($cancelledSender->fullName());
    }

    public function test_user_cannot_delete_foreign_achievement(): void
    {
        $owner = User::factory()->alumnus()->create();
        $other = User::factory()->pupil()->create();
        $achievement = Achievement::factory()->project()->for($owner)->create();

        $this->actingAs($other);

        Livewire::test(CabinetPage::class)
            ->callAction('deleteAchievement', [], ['achievement' => $achievement->id])
            ->assertForbidden();

        $this->assertDatabaseHas('achievements', ['id' => $achievement->id]);
    }

    public function test_exam_results_are_read_only_in_cabinet(): void
    {
        $pupil = User::factory()->pupil()->create();
        $math = ExamSubject::query()->where('code', 'mathematics')->firstOrFail();

        ExamResult::factory()->create([
            'user_id' => $pupil->id,
            'exam_subject_id' => $math->id,
            'score' => 94,
        ]);

        $this->actingAs($pupil);

        Livewire::test(CabinetPage::class)
            ->assertSee('Баллы ЕГЭ')
            ->assertSee('Математика')
            ->assertSee('94')
            ->assertDontSee('+ Балл ЕГЭ');
    }

    public function test_user_can_upload_valid_avatar_and_invalid_photos_are_rejected(): void
    {
        Storage::fake('public');

        $pupil = User::factory()->pupil()->create();
        $this->actingAs($pupil);

        $validAvatar = UploadedFile::fake()->image('avatar.jpg', 300, 300);

        Livewire::test(CabinetPage::class)
            ->assertSee('Загрузить фото')
            ->callAction('uploadAvatar', [
                'avatar_path' => $validAvatar,
            ])
            ->assertHasNoActionErrors();

        $pupil->refresh();
        $this->assertNotNull($pupil->avatar_path);
        $this->assertSame($pupil->avatarUrl(), $pupil->getFilamentAvatarUrl());
        $this->assertStringStartsWith('avatars/', $pupil->avatar_path);
        Storage::disk('public')->assertExists($pupil->avatar_path);

        $tooSmall = UploadedFile::fake()->image('small.png', 50, 50);
        $wrongType = UploadedFile::fake()->create('avatar.svg', 10, 'image/svg+xml');
        $tooBig = UploadedFile::fake()->image('huge.jpg', 300, 300)->size(4500);

        Livewire::test(CabinetPage::class)
            ->callAction('uploadAvatar', ['avatar_path' => $tooSmall])
            ->assertHasActionErrors(['avatar_path']);

        Livewire::test(CabinetPage::class)
            ->callAction('uploadAvatar', ['avatar_path' => $wrongType])
            ->assertHasActionErrors(['avatar_path']);

        Livewire::test(CabinetPage::class)
            ->callAction('uploadAvatar', ['avatar_path' => $tooBig])
            ->assertHasActionErrors(['avatar_path']);
    }

    public function test_seeded_static_avatar_is_preserved_on_bio_edit_and_not_deleted_when_replaced_or_removed(): void
    {
        Storage::fake('public');

        $staticPath = 'images/avatars/pupils/pupil-1.jpg';
        $this->assertFileExists(public_path($staticPath));

        $pupil = User::factory()->pupil()->create([
            'avatar_path' => $staticPath,
            'bio' => 'Исходное описание',
        ]);
        $this->actingAs($pupil);

        Livewire::test(CabinetPage::class)
            ->callAction('editProfile', [
                'bio' => 'Обновлённое описание',
                'avatar_path' => null,
            ])
            ->assertHasNoActionErrors();

        $pupil->refresh();
        $this->assertSame($staticPath, $pupil->avatar_path);
        $this->assertSame('Обновлённое описание', $pupil->bio);

        $newAvatar = UploadedFile::fake()->image('new.jpg', 300, 300);

        Livewire::test(CabinetPage::class)
            ->callAction('uploadAvatar', [
                'avatar_path' => $newAvatar,
            ])
            ->assertHasNoActionErrors();

        $pupil->refresh();
        $this->assertNotNull($pupil->avatar_path);
        $this->assertStringStartsWith('avatars/', $pupil->avatar_path);
        $this->assertFileExists(public_path($staticPath));

        $pupil->update(['avatar_path' => $staticPath]);

        Livewire::test(CabinetPage::class)
            ->callAction('uploadAvatar', [
                'avatar_path' => null,
            ])
            ->assertHasNoActionErrors();

        $pupil->refresh();
        $this->assertNull($pupil->avatar_path);
        $this->assertFileExists(public_path($staticPath));
    }
}
