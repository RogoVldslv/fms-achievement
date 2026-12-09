<?php

declare(strict_types=1);

namespace App\Enums;

enum ProfileVisibility: int
{
    case Private = 1;
    case Members = 2;
    case Public = 3;

    public function label(): string
    {
        return match ($this) {
            self::Private => 'Скрытый',
            self::Members => 'Внутреннее комьюнити',
            self::Public => 'Публичный',
        };
    }
}
