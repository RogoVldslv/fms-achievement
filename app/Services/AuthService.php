<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AuthService
{
    public function attemptLogin(string $email, string $password, bool $remember): ?User
    {
        $authenticated = Auth::attempt([
            'email' => mb_strtolower(trim($email)),
            'password' => $password,
        ], $remember);

        if (! $authenticated) {
            return null;
        }

        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }

    public function redirectPathForUser(User $user): string
    {
        if ($user->isAdmin()) {
            return '/admin';
        }

        return '/cabinet';
    }
}
