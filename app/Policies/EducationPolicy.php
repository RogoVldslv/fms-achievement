<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Education;
use App\Models\User;

class EducationPolicy
{
    public function create(User $user): bool
    {
        return $user->isAlumnus();
    }

    public function update(User $user, Education $education): bool
    {
        return $user->isAlumnus() && $education->user_id === $user->id;
    }

    public function delete(User $user, Education $education): bool
    {
        return $user->isAlumnus() && $education->user_id === $user->id;
    }
}
