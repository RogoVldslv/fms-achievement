<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ContactVisibility;
use App\Enums\MembershipType;
use App\Enums\ProfileStatus;
use App\Enums\ProfileVisibility;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = Hash::make('password');

        User::query()->firstOrCreate(
            ['email' => 'admin@fms.local'],
            [
                'role' => UserRole::Admin,
                'email_verified_at' => now(),
                'password' => $password,
                'first_name' => 'Администратор',
                'last_name' => 'Школы',
                'bio' => 'Модератор достижений учеников и выпускников.',
                'profile_visibility' => ProfileVisibility::Admins,
                'contact_visibility' => ContactVisibility::Private,
            ],
        );

        User::query()->firstOrCreate(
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
                'profile_visibility' => ProfileVisibility::Public,
                'contact_visibility' => ContactVisibility::OnRequest,
            ],
        );

        User::query()->firstOrCreate(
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
                'profile_visibility' => ProfileVisibility::Public,
                'contact_visibility' => ContactVisibility::Members,
            ],
        );

        User::query()->firstOrCreate(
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
                'profile_visibility' => ProfileVisibility::Members,
                'contact_visibility' => ContactVisibility::Private,
            ],
        );
    }
}
