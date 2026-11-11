<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\ContactRequestStatus;
use App\Models\ContactRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class ContactRequestRepository
{
    /**
     * @return Collection<int, ContactRequest>
     */
    public function incomingForUser(User $user): Collection
    {
        return ContactRequest::query()
            ->where('to_user_id', $user->id)
            ->with(['fromUser.contacts.contactType'])
            ->orderByRaw('CASE WHEN status = ? THEN 0 WHEN status = ? THEN 1 ELSE 2 END', [
                ContactRequestStatus::Pending->value,
                ContactRequestStatus::Accepted->value,
            ])
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return Collection<int, ContactRequest>
     */
    public function outgoingForUser(User $user): Collection
    {
        return ContactRequest::query()
            ->where('from_user_id', $user->id)
            ->with(['toUser.contacts.contactType'])
            ->orderByRaw('CASE WHEN status = ? THEN 0 WHEN status = ? THEN 1 ELSE 2 END', [
                ContactRequestStatus::Pending->value,
                ContactRequestStatus::Accepted->value,
            ])
            ->orderByDesc('id')
            ->get();
    }

    public function countPendingIncomingForUser(User $user): int
    {
        return ContactRequest::query()
            ->where('to_user_id', $user->id)
            ->where('status', ContactRequestStatus::Pending)
            ->count();
    }
}
