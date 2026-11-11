<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ExamResult;
use App\Models\User;

class ExamResultPolicy
{
    public function view(User $user, ExamResult $examResult): bool
    {
        return $examResult->user_id === $user->id || $user->isAdmin();
    }

    public function delete(User $user, ExamResult $examResult): bool
    {
        return $user->isAdmin();
    }
}
