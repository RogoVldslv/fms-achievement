<?php

declare(strict_types=1);

namespace App\Enums;

enum AchievementKind: int
{
    case ExamResult = 1;
    case Olympiad = 2;
    case Certificate = 3;
    case Project = 4;

    public function label(): string
    {
        return match ($this) {
            self::ExamResult => 'Результат экзамена',
            self::Olympiad => 'Олимпиада',
            self::Certificate => 'Сертификат',
            self::Project => 'Проект',
        };
    }
}
