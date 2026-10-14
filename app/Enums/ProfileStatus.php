<?php

declare(strict_types=1);

namespace App\Enums;

enum ProfileStatus: int
{
    case Pupil = 1;
    case Student = 2;
    case Working = 3;

    public function label(): string
    {
        return match ($this) {
            self::Pupil => 'Школьник',
            self::Student => 'Студент',
            self::Working => 'Работает',
        };
    }
}
