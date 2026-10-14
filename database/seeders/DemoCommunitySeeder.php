<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\AchievementKind;
use App\Enums\ContactRequestStatus;
use App\Enums\ContactVisibility;
use App\Enums\EducationKind;
use App\Enums\EducationStatus;
use App\Enums\MembershipType;
use App\Enums\ProfileStatus;
use App\Enums\UserRole;
use App\Models\Achievement;
use App\Models\AchievementDetail;
use App\Models\AchievementEvidence;
use App\Models\AchievementExamResult;
use App\Models\ContactRequest;
use App\Models\ContactType;
use App\Models\Education;
use App\Models\ExamSubject;
use App\Models\User;
use App\Models\UserContact;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoCommunitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = Hash::make('password');

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@fms.local'],
            [
                'role' => UserRole::Admin,
                'email_verified_at' => now(),
                'password' => $password,
                'first_name' => 'Администратор',
                'last_name' => 'Школы',
                'bio' => 'Модератор достижений учеников и выпускников.',
                'contact_visibility' => ContactVisibility::Private,
            ],
        );

        $pupil = User::query()->firstOrCreate(
            ['email' => 'pupil@fms.local'],
            [
                'role' => UserRole::Member,
                'email_verified_at' => now(),
                'password' => $password,
                'first_name' => 'Иван',
                'last_name' => 'Петров',
                'middle_name' => 'Сергеевич',
                'bio' => 'Учусь в 10 классе, увлекаюсь олимпиадной математикой и программированием.',
                'profile_status' => ProfileStatus::Pupil,
                'membership_type' => MembershipType::Pupil,
                'school_graduation_year' => 2028,
                'contact_visibility' => ContactVisibility::OnRequest,
            ],
        );

        $alumnusStudent = User::query()->firstOrCreate(
            ['email' => 'anna@fms.local'],
            [
                'role' => UserRole::Member,
                'email_verified_at' => now(),
                'password' => $password,
                'first_name' => 'Анна',
                'last_name' => 'Смирнова',
                'middle_name' => 'Алексеевна',
                'bio' => 'Выпускница ФМШ, студентка факультета компьютерных наук.',
                'profile_status' => ProfileStatus::Student,
                'membership_type' => MembershipType::Alumnus,
                'school_graduation_year' => 2024,
                'contact_visibility' => ContactVisibility::Members,
            ],
        );

        $alumnusWorking = User::query()->firstOrCreate(
            ['email' => 'dmitry@fms.local'],
            [
                'role' => UserRole::Member,
                'email_verified_at' => now(),
                'password' => $password,
                'first_name' => 'Дмитрий',
                'last_name' => 'Соколов',
                'bio' => 'Выпускник 2020 года, backend-разработчик.',
                'profile_status' => ProfileStatus::Working,
                'membership_type' => MembershipType::Alumnus,
                'school_graduation_year' => 2020,
                'contact_visibility' => ContactVisibility::Private,
            ],
        );

        $this->seedEducation($pupil, $alumnusStudent, $alumnusWorking);
        $this->seedAchievements($admin, $pupil, $alumnusStudent, $alumnusWorking);
        $this->seedContacts($pupil, $alumnusStudent, $alumnusWorking);
    }

    private function seedEducation(User $pupil, User $alumnusStudent, User $alumnusWorking): void
    {
        Education::query()->firstOrCreate(
            [
                'user_id' => $pupil->id,
                'organization_name' => 'Школа программирования ФМШ',
                'program_name' => 'Алгоритмы и структуры данных',
            ],
            [
                'kind' => EducationKind::Course,
                'status' => EducationStatus::InProgress,
                'start_date' => '2025-09-01',
                'end_date' => null,
                'description' => 'Годовой углублённый курс по олимпиадному программированию.',
            ],
        );

        Education::query()->firstOrCreate(
            [
                'user_id' => $alumnusStudent->id,
                'organization_name' => 'МГУ имени М.В. Ломоносова',
                'program_name' => 'Прикладная математика и информатика',
            ],
            [
                'kind' => EducationKind::University,
                'status' => EducationStatus::InProgress,
                'start_date' => '2024-09-01',
                'end_date' => null,
                'description' => 'Бакалавриат, факультет ВМК.',
            ],
        );

        Education::query()->firstOrCreate(
            [
                'user_id' => $alumnusWorking->id,
                'organization_name' => 'СПбГУ',
                'program_name' => 'Программная инженерия',
            ],
            [
                'kind' => EducationKind::University,
                'status' => EducationStatus::Completed,
                'start_date' => '2020-09-01',
                'end_date' => '2024-06-30',
                'description' => 'Диплом с отличием.',
            ],
        );
    }

    private function seedAchievements(User $admin, User $pupil, User $alumnusStudent, User $alumnusWorking): void
    {
        $olympiad = Achievement::query()->firstOrCreate(
            [
                'user_id' => $pupil->id,
                'kind' => AchievementKind::Olympiad,
                'title' => 'Всероссийская олимпиада школьников по информатике (региональный этап)',
            ],
            [
                'description' => 'Выступление на региональном этапе среди 10 классов.',
                'year' => 2026,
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

        $informatics = ExamSubject::query()->where('code', 'informatics')->first();

        if ($informatics !== null) {
            $exam = Achievement::query()->firstOrCreate(
                [
                    'user_id' => $alumnusStudent->id,
                    'kind' => AchievementKind::ExamResult,
                    'title' => 'ЕГЭ по информатике',
                ],
                [
                    'description' => 'Итоговый результат выпускного экзамена.',
                    'year' => 2024,
                    'verified_at' => now(),
                    'verified_by_admin_id' => $admin->id,
                ],
            );

            AchievementExamResult::query()->firstOrCreate(
                ['achievement_id' => $exam->id],
                [
                    'exam_subject_id' => $informatics->id,
                    'score' => 96,
                ],
            );
        }

        $certificate = Achievement::query()->firstOrCreate(
            [
                'user_id' => $alumnusWorking->id,
                'kind' => AchievementKind::Certificate,
                'title' => 'Сертификат ментора летней школы',
            ],
            [
                'description' => 'Проведение проектной смены для школьников 9-11 классов.',
                'year' => 2025,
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

    private function seedContacts(User $pupil, User $alumnusStudent, User $alumnusWorking): void
    {
        $telegram = ContactType::query()->where('code', 'telegram')->first();
        $github = ContactType::query()->where('code', 'github')->first();
        $email = ContactType::query()->where('code', 'email')->first();

        if ($telegram !== null) {
            UserContact::query()->firstOrCreate([
                'user_id' => $pupil->id,
                'contact_type_id' => $telegram->id,
                'value' => 'ivan_fms',
            ]);

            UserContact::query()->firstOrCreate([
                'user_id' => $alumnusStudent->id,
                'contact_type_id' => $telegram->id,
                'value' => 'anna_fms',
            ]);
        }

        if ($github !== null) {
            UserContact::query()->firstOrCreate([
                'user_id' => $alumnusStudent->id,
                'contact_type_id' => $github->id,
                'value' => 'https://github.com/anna-fms',
            ]);
        }

        if ($email !== null) {
            UserContact::query()->firstOrCreate([
                'user_id' => $alumnusWorking->id,
                'contact_type_id' => $email->id,
                'value' => 'dmitry.work@example.com',
            ]);
        }

        ContactRequest::query()->firstOrCreate(
            [
                'from_user_id' => $alumnusStudent->id,
                'to_user_id' => $pupil->id,
            ],
            [
                'status' => ContactRequestStatus::Accepted,
                'responded_at' => now()->subDay(),
                'revoked_at' => null,
            ],
        );

        ContactRequest::query()->firstOrCreate(
            [
                'from_user_id' => $pupil->id,
                'to_user_id' => $alumnusWorking->id,
            ],
            [
                'status' => ContactRequestStatus::Pending,
                'responded_at' => null,
                'revoked_at' => null,
            ],
        );
    }
}
