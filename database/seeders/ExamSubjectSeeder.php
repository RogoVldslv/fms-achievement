<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ExamSubject;
use Illuminate\Database\Seeder;

class ExamSubjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $subjects = [
            ['code' => 'informatics', 'name' => 'Информатика'],
            ['code' => 'mathematics', 'name' => 'Математика'],
            ['code' => 'physics', 'name' => 'Физика'],
            ['code' => 'russian', 'name' => 'Русский язык'],
            ['code' => 'chemistry', 'name' => 'Химия'],
            ['code' => 'biology', 'name' => 'Биология'],
            ['code' => 'english', 'name' => 'Английский язык'],
            ['code' => 'social_studies', 'name' => 'Обществознание'],
            ['code' => 'history', 'name' => 'История'],
            ['code' => 'literature', 'name' => 'Литература'],
        ];

        foreach ($subjects as $subject) {
            ExamSubject::query()->updateOrCreate(
                ['code' => $subject['code']],
                ['name' => $subject['name']],
            );
        }
    }
}
