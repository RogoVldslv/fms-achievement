<?php

declare(strict_types=1);

namespace App\Enums;

enum ContactValueType: int
{
    case Email = 1;
    case Phone = 2;
    case Telegram = 3;
    case Url = 4;

    public function label(): string
    {
        return match ($this) {
            self::Email => 'Email',
            self::Phone => 'Телефон',
            self::Telegram => 'Telegram',
            self::Url => 'Ссылка',
        };
    }
}
