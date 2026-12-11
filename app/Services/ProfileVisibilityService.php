<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ContactVisibility;
use App\Enums\ProfileVisibility;
use App\Enums\UserRole;
use App\Models\User;
use App\Repositories\ContactRequestRepository;
use Illuminate\Database\Eloquent\Builder;

class ProfileVisibilityService
{
    public function __construct(
        private readonly ContactRequestRepository $contactRequestRepository,
    ) {}

    public function canViewProfile(?User $viewer, User $target): bool
    {
        if ($target->isAdmin()) {
            return false;
        }

        if ($viewer instanceof User && $viewer->id === $target->id) {
            return false;
        }

        $visibility = $target->profile_visibility ?? ProfileVisibility::Public;

        return match ($visibility) {
            ProfileVisibility::Public => true,
            ProfileVisibility::Members => $viewer instanceof User,
            ProfileVisibility::Private => false,
        };
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function applyVisibleProfilesScope(Builder $query, ?User $viewer): Builder
    {
        $query->where('role', UserRole::Member);

        if (! $viewer instanceof User) {
            return $query->where('profile_visibility', ProfileVisibility::Public);
        }

        return $query
            ->where('id', '!=', $viewer->id)
            ->whereIn('profile_visibility', [
                ProfileVisibility::Public,
                ProfileVisibility::Members,
            ]);
    }

    public function canViewContacts(?User $viewer, User $target): bool
    {
        if (! $this->canViewProfile($viewer, $target)) {
            return false;
        }

        if ($viewer instanceof User && $this->contactRequestRepository->hasAcceptedBetween($viewer, $target)) {
            return true;
        }

        $visibility = $target->contact_visibility ?? ContactVisibility::Private;

        return match ($visibility) {
            ContactVisibility::Public => true,
            ContactVisibility::Members => $viewer instanceof User,
            ContactVisibility::OnRequest, ContactVisibility::Private => false,
        };
    }

    public function canRequestContacts(?User $viewer, User $target): bool
    {
        if (! $viewer instanceof User) {
            return false;
        }

        if (($viewer->profile_visibility ?? ProfileVisibility::Public) === ProfileVisibility::Private) {
            return false;
        }

        if (! $this->canViewProfile($viewer, $target)) {
            return false;
        }

        if ($this->canViewContacts($viewer, $target)) {
            return false;
        }

        return ($target->contact_visibility ?? ContactVisibility::Private) === ContactVisibility::OnRequest;
    }
}
