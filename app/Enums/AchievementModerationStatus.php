<?php

declare(strict_types=1);

namespace App\Enums;

enum AchievementModerationStatus: int
{
    case Pending = 1;
    case Approved = 2;
    case Rejected = 3;

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'На проверке',
            self::Approved => 'Одобрено',
            self::Rejected => 'Отклонено',
        };
    }
}
