<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ContactValueType;
use App\Models\ContactType;
use Illuminate\Database\Seeder;

class ContactTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            [
                'code' => 'telegram',
                'label' => 'Telegram',
                'value_type' => ContactValueType::Telegram,
                'url_prefix' => 'https://t.me/',
                'is_active' => true,
            ],
            [
                'code' => 'email',
                'label' => 'Email',
                'value_type' => ContactValueType::Email,
                'url_prefix' => null,
                'is_active' => true,
            ],
            [
                'code' => 'phone',
                'label' => 'Телефон',
                'value_type' => ContactValueType::Phone,
                'url_prefix' => null,
                'is_active' => true,
            ],
            [
                'code' => 'vk',
                'label' => 'ВКонтакте',
                'value_type' => ContactValueType::Url,
                'url_prefix' => null,
                'is_active' => true,
            ],
            [
                'code' => 'github',
                'label' => 'GitHub',
                'value_type' => ContactValueType::Url,
                'url_prefix' => null,
                'is_active' => true,
            ],
            [
                'code' => 'website',
                'label' => 'Личный сайт',
                'value_type' => ContactValueType::Url,
                'url_prefix' => null,
                'is_active' => true,
            ],
        ];

        foreach ($types as $type) {
            ContactType::query()->updateOrCreate(
                ['code' => $type['code']],
                [
                    'label' => $type['label'],
                    'value_type' => $type['value_type'],
                    'url_prefix' => $type['url_prefix'],
                    'is_active' => $type['is_active'],
                ],
            );
        }
    }
}
