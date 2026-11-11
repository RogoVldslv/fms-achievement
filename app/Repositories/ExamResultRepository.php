<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\ExamResult;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class ExamResultRepository
{
    /**
     * @return Collection<int, ExamResult>
     */
    public function forUser(User $user): Collection
    {
        return ExamResult::query()
            ->where('user_id', $user->id)
            ->with('examSubject')
            ->orderBy('id')
            ->get();
    }

    public function sumScoreForUser(User $user): int
    {
        return (int) ExamResult::query()
            ->where('user_id', $user->id)
            ->sum('score');
    }
}
