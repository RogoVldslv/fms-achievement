<?php

declare(strict_types=1);

namespace App\Enums;

enum MembershipType: int
{
    case Pupil = 1;
    case Alumnus = 2;

    public function label(): string
    {
        return match ($this) {
            self::Pupil => 'Ученик',
            self::Alumnus => 'Выпускник',
        };
    }
}
