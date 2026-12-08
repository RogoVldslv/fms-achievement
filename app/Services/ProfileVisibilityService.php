<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ContactVisibility;
use App\Enums\ProfileVisibility;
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
        if ($viewer instanceof User && $viewer->id === $target->id) {
            return true;
        }

        $visibility = $target->profile_visibility ?? ProfileVisibility::Public;

        return match ($visibility) {
            ProfileVisibility::Public => true,
            ProfileVisibility::Members => $viewer instanceof User,
            ProfileVisibility::Admins => $viewer instanceof User && $viewer->isAdmin(),
            ProfileVisibility::Private => false,
        };
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function applyVisibleProfilesScope(Builder $query, ?User $viewer): Builder
    {
        if (! $viewer instanceof User) {
            return $query->where('profile_visibility', ProfileVisibility::Public);
        }

        $allowedVisibilities = $viewer->isAdmin()
            ? [ProfileVisibility::Public, ProfileVisibility::Members, ProfileVisibility::Admins]
            : [ProfileVisibility::Public, ProfileVisibility::Members];

        return $query->where(static function (Builder $sub) use ($allowedVisibilities, $viewer): void {
            $sub->whereIn('profile_visibility', $allowedVisibilities)
                ->orWhere('id', $viewer->id);
        });
    }

    public function canViewContacts(?User $viewer, User $target): bool
    {
        if (! $this->canViewProfile($viewer, $target)) {
            return false;
        }

        if ($viewer instanceof User && $viewer->id === $target->id) {
            return true;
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
}
