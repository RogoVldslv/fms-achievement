<?php

declare(strict_types=1);

namespace App\Enums;

enum ContactRequestStatus: int
{
    case Pending = 1;
    case Accepted = 2;
    case Declined = 3;
    case Cancelled = 4;
    case Revoked = 5;

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Ожидает ответа',
            self::Accepted => 'Принят',
            self::Declined => 'Отклонён',
            self::Cancelled => 'Отменён',
            self::Revoked => 'Отозван',
        };
    }
}
