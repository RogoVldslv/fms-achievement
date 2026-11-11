<?php

declare(strict_types=1);

namespace App\Enums;

enum ProfileVisibility: int
{
    case Private = 1;
    case Admins = 2;
    case Members = 3;
    case Public = 4;

    public function label(): string
    {
        return match ($this) {
            self::Private => 'Скрытый',
            self::Admins => 'Только сотрудники',
            self::Members => 'Внутреннее комьюнити',
            self::Public => 'Публичный',
        };
    }
}
