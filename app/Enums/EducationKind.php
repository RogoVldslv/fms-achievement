<?php

declare(strict_types=1);

namespace App\Enums;

enum EducationKind: int
{
    case University = 1;
    case Course = 2;

    public function label(): string
    {
        return match ($this) {
            self::University => 'Вуз',
            self::Course => 'Курс',
        };
    }
}
