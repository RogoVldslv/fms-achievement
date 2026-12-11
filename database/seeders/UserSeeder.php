<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ContactVisibility;
use App\Enums\MembershipType;
use App\Enums\ProfileVisibility;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    private const int TARGET_ALUMNI_COUNT = 140;

    private const int TARGET_PUPIL_COUNT = 60;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = Hash::make('password');

        $adminAttributes = [
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
            'password' => $password,
            'first_name' => 'Администратор',
            'last_name' => 'Школы',
            'bio' => 'Модератор достижений учеников и выпускников.',
            'profile_visibility' => ProfileVisibility::Private,
            'contact_visibility' => ContactVisibility::Private,
        ];

        User::query()->firstOrCreate(['email' => 'admin@fms.local'], $adminAttributes);

        $demoMembers = [
            'pupil@fms.local' => [
                'role' => UserRole::Member,
                'email_verified_at' => now(),
                'password' => $password,
                'first_name' => 'Иван',
                'last_name' => 'Соколов',
                'avatar_path' => UserAvatarSeeder::randomAvatarFor(MembershipType::Pupil),
                'bio' => 'Ученик профильного класса ФМШ, увлекаюсь алгоритмами и олимпиадным программированием.',
                'membership_type' => MembershipType::Pupil,
                'school_graduation_year' => 2027,
                'profile_visibility' => ProfileVisibility::Public,
                'contact_visibility' => ContactVisibility::OnRequest,
            ],
            'anna@fms.local' => [
                'role' => UserRole::Member,
                'email_verified_at' => now(),
                'password' => $password,
                'first_name' => 'Анна',
                'last_name' => 'Смирнова',
                'avatar_path' => UserAvatarSeeder::randomAvatarFor(MembershipType::Alumnus),
                'bio' => 'Выпускница ФМШ, студентка факультета ВМК МГУ.',
                'membership_type' => MembershipType::Alumnus,
                'school_graduation_year' => 2024,
                'profile_visibility' => ProfileVisibility::Public,
                'contact_visibility' => ContactVisibility::Members,
            ],
            'dmitry@fms.local' => [
                'role' => UserRole::Member,
                'email_verified_at' => now(),
                'password' => $password,
                'first_name' => 'Дмитрий',
                'last_name' => 'Ковалёв',
                'avatar_path' => UserAvatarSeeder::randomAvatarFor(MembershipType::Alumnus),
                'bio' => 'Выпускник ФМШ, инженер-разработчик и ментор летней школы.',
                'membership_type' => MembershipType::Alumnus,
                'school_graduation_year' => 2020,
                'profile_visibility' => ProfileVisibility::Public,
                'contact_visibility' => ContactVisibility::OnRequest,
            ],
        ];

        foreach ($demoMembers as $email => $attributes) {
            User::query()->firstOrCreate(['email' => $email], $attributes);
        }

        $memberTargets = [
            [MembershipType::Alumnus, self::TARGET_ALUMNI_COUNT],
            [MembershipType::Pupil, self::TARGET_PUPIL_COUNT],
        ];

        foreach ($memberTargets as [$membershipType, $targetCount]) {
            $toCreate = $targetCount - User::query()
                ->where('role', UserRole::Member)
                ->where('membership_type', $membershipType)
                ->count();

            if ($toCreate <= 0) {
                continue;
            }

            $factory = $membershipType === MembershipType::Alumnus
                ? User::factory()->alumnus()
                : User::factory()->pupil();

            $factory
                ->count($toCreate)
                ->state(fn (): array => [
                    'password' => $password,
                    'avatar_path' => UserAvatarSeeder::randomAvatarFor($membershipType),
                    'profile_visibility' => fake()->randomElement([
                        ProfileVisibility::Public,
                        ProfileVisibility::Public,
                        ProfileVisibility::Public,
                        ProfileVisibility::Members,
                        ProfileVisibility::Private,
                    ]),
                    'contact_visibility' => fake()->randomElement(ContactVisibility::cases()),
                ])
                ->create();
        }
    }
}
