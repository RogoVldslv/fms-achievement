<?php

declare(strict_types=1);

namespace App\Enums;

enum AchievementKind: int
{
    case Olympiad = 1;
    case Certificate = 2;
    case Project = 3;

    public function label(): string
    {
        return match ($this) {
            self::Olympiad => 'Олимпиада',
            self::Certificate => 'Сертификат',
            self::Project => 'Проект',
        };
    }
}
