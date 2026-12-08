<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Services\ProfileVisibilityService;

class UserPolicy
{
    public function __construct(
        private readonly ProfileVisibilityService $profileVisibilityService,
    ) {}

    public function view(?User $viewer, User $profile): bool
    {
        return $this->profileVisibilityService->canViewProfile($viewer, $profile);
    }

    public function viewContacts(?User $viewer, User $profile): bool
    {
        return $this->profileVisibilityService->canViewContacts($viewer, $profile);
    }

    public function requestContacts(User $viewer, User $profile): bool
    {
        if ($viewer->id === $profile->id) {
            return false;
        }

        return $this->profileVisibilityService->canViewProfile($viewer, $profile);
    }
}
