<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\UserScoreService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            ExamSubjectSeeder::class,
            ContactTypeSeeder::class,
            UserSeeder::class,
            UserAvatarSeeder::class,
            EducationSeeder::class,
            AchievementSeeder::class,
            ExamResultSeeder::class,
            UserContactSeeder::class,
            ContactRequestSeeder::class,
        ]);

        app(UserScoreService::class)->calculateAll();
    }
}
