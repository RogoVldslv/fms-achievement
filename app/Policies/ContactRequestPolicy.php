<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ContactRequestStatus;
use App\Models\ContactRequest;
use App\Models\User;

class ContactRequestPolicy
{
    public function accept(User $user, ContactRequest $contactRequest): bool
    {
        return $contactRequest->to_user_id === $user->id
            && $contactRequest->status === ContactRequestStatus::Pending;
    }

    public function decline(User $user, ContactRequest $contactRequest): bool
    {
        return $contactRequest->to_user_id === $user->id
            && $contactRequest->status === ContactRequestStatus::Pending;
    }

    public function cancel(User $user, ContactRequest $contactRequest): bool
    {
        return $contactRequest->from_user_id === $user->id
            && $contactRequest->status === ContactRequestStatus::Pending;
    }

    public function revoke(User $user, ContactRequest $contactRequest): bool
    {
        $isParticipant = $contactRequest->from_user_id === $user->id
            || $contactRequest->to_user_id === $user->id;

        return $isParticipant && $contactRequest->status === ContactRequestStatus::Accepted;
    }
}
