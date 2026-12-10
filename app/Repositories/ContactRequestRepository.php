<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\ContactRequestStatus;
use App\Models\ContactRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ContactRequestRepository
{
    public function findActiveBetween(User $first, User $second, bool $lockForUpdate = false): ?ContactRequest
    {
        $query = $this->betweenUsersQuery($first, $second)
            ->whereIn('status', [
                ContactRequestStatus::Pending,
                ContactRequestStatus::Accepted,
            ])
            ->orderByDesc('id');

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->first();
    }

    public function hasAcceptedBetween(User $first, User $second): bool
    {
        return $this->betweenUsersQuery($first, $second)
            ->where('status', ContactRequestStatus::Accepted)
            ->exists();
    }

    /**
     * @return Builder<ContactRequest>
     */
    private function betweenUsersQuery(User $first, User $second): Builder
    {
        return ContactRequest::query()->where(function (Builder $query) use ($first, $second): void {
            $query
                ->where(fn (Builder $pair): Builder => $pair
                    ->where('from_user_id', $first->id)
                    ->where('to_user_id', $second->id))
                ->orWhere(fn (Builder $pair): Builder => $pair
                    ->where('from_user_id', $second->id)
                    ->where('to_user_id', $first->id));
        });
    }

    /**
     * @return Collection<int, ContactRequest>
     */
    public function incomingForUser(User $user): Collection
    {
        return ContactRequest::query()
            ->where('to_user_id', $user->id)
            ->where('status', '!=', ContactRequestStatus::Cancelled)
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
