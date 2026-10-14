<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: int
{
    case Member = 1;
    case Admin = 2;

    public function label(): string
    {
        return match ($this) {
            self::Member => 'Участник',
            self::Admin => 'Администратор',
        };
    }
}
