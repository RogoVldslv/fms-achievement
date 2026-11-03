<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ContactType;
use App\Models\User;
use App\Models\UserContact;
use Illuminate\Database\Seeder;

class UserContactSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $pupil = User::query()->where('email', 'pupil@fms.local')->first();
        $alumnusStudent = User::query()->where('email', 'anna@fms.local')->first();
        $alumnusWorking = User::query()->where('email', 'dmitry@fms.local')->first();

        $telegram = ContactType::query()->where('code', 'telegram')->first();
        $github = ContactType::query()->where('code', 'github')->first();
        $email = ContactType::query()->where('code', 'email')->first();

        if ($telegram instanceof ContactType) {
            if ($pupil instanceof User) {
                UserContact::query()->firstOrCreate([
                    'user_id' => $pupil->id,
                    'contact_type_id' => $telegram->id,
                    'value' => 'ivan_fms',
                ]);
            }

            if ($alumnusStudent instanceof User) {
                UserContact::query()->firstOrCreate([
                    'user_id' => $alumnusStudent->id,
                    'contact_type_id' => $telegram->id,
                    'value' => 'anna_fms',
                ]);
            }
        }

        if ($github instanceof ContactType && $alumnusStudent instanceof User) {
            UserContact::query()->firstOrCreate([
                'user_id' => $alumnusStudent->id,
                'contact_type_id' => $github->id,
                'value' => 'https://github.com/anna-fms',
            ]);
        }

        if ($email instanceof ContactType && $alumnusWorking instanceof User) {
            UserContact::query()->firstOrCreate([
                'user_id' => $alumnusWorking->id,
                'contact_type_id' => $email->id,
                'value' => 'dmitry.work@example.com',
            ]);
        }
    }
}
