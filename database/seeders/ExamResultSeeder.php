<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\MembershipType;
use App\Models\ExamResult;
use App\Models\ExamSubject;
use App\Models\User;
use Illuminate\Database\Seeder;

class ExamResultSeeder extends Seeder
{
    private const int EXAMS_PER_ALUMNUS = 3;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $alumni = User::query()
            ->where('membership_type', MembershipType::Alumnus)
            ->get();

        foreach ($alumni as $alumnus) {
            $existingSubjectIds = $alumnus->examResults()
                ->pluck('exam_subject_id')
                ->all();

            $needed = self::EXAMS_PER_ALUMNUS - count($existingSubjectIds);

            if ($needed <= 0) {
                continue;
            }

            $subjects = ExamSubject::query()
                ->when($existingSubjectIds !== [], fn ($query) => $query->whereNotIn('id', $existingSubjectIds))
                ->inRandomOrder()
                ->limit($needed)
                ->get();

            foreach ($subjects as $subject) {
                ExamResult::query()->create([
                    'user_id' => $alumnus->id,
                    'exam_subject_id' => $subject->id,
                    'score' => random_int(70, 100),
                ]);
            }
        }
    }
}
