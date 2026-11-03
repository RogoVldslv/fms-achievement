<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ContactRequestStatus;
use App\Models\ContactRequest;
use App\Models\User;
use Illuminate\Database\Seeder;

class ContactRequestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $pupil = User::query()->where('email', 'pupil@fms.local')->first();
        $alumnusStudent = User::query()->where('email', 'anna@fms.local')->first();
        $alumnusWorking = User::query()->where('email', 'dmitry@fms.local')->first();

        if ($pupil instanceof User && $alumnusStudent instanceof User) {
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
        }

        if ($pupil instanceof User && $alumnusWorking instanceof User) {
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
}
