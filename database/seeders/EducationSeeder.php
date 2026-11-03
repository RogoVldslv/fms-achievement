<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\EducationKind;
use App\Enums\EducationStatus;
use App\Models\Education;
use App\Models\User;
use Illuminate\Database\Seeder;

class EducationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $pupil = User::query()->where('email', 'pupil@fms.local')->first();
        $alumnusStudent = User::query()->where('email', 'anna@fms.local')->first();
        $alumnusWorking = User::query()->where('email', 'dmitry@fms.local')->first();

        if ($pupil instanceof User) {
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
        }

        if ($alumnusStudent instanceof User) {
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
        }

        if ($alumnusWorking instanceof User) {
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
    }
}
