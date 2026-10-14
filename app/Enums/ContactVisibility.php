<?php

declare(strict_types=1);

namespace App\Enums;

enum ContactVisibility: int
{
    case Private = 1;
    case Members = 2;
    case OnRequest = 3;
    case Public = 4;

    public function label(): string
    {
        return match ($this) {
            self::Private => 'Только владелец',
            self::Members => 'Ученики и выпускники',
            self::OnRequest => 'По запросу',
            self::Public => 'Все посетители',
        };
    }
}
