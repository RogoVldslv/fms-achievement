<?php

declare(strict_types=1);

namespace App\Enums;

enum EducationStatus: int
{
    case InProgress = 1;
    case Completed = 2;
    case Withdrawn = 3;

    public function label(): string
    {
        return match ($this) {
            self::InProgress => 'Продолжается',
            self::Completed => 'Завершено',
            self::Withdrawn => 'Прекращено',
        };
    }
}
