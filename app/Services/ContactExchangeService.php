<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ContactRequestStatus;
use App\Models\ContactRequest;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ContactExchangeService
{
    /**
     * @throws AuthorizationException
     */
    public function accept(User $actor, ContactRequest $request): ContactRequest
    {
        if ($request->to_user_id !== $actor->id) {
            throw new AuthorizationException('Принять запрос может только получатель.');
        }

        return DB::transaction(function () use ($request): ContactRequest {
            $locked = ContactRequest::query()->lockForUpdate()->findOrFail($request->id);

            if ($locked->status !== ContactRequestStatus::Pending) {
                throw new InvalidArgumentException('Можно принять только ожидающий запрос.');
            }

            $locked->update([
                'status' => ContactRequestStatus::Accepted,
                'responded_at' => now(),
            ]);

            return $locked->refresh();
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function decline(User $actor, ContactRequest $request): ContactRequest
    {
        if ($request->to_user_id !== $actor->id) {
            throw new AuthorizationException('Отклонить запрос может только получатель.');
        }

        return DB::transaction(function () use ($request): ContactRequest {
            $locked = ContactRequest::query()->lockForUpdate()->findOrFail($request->id);

            if ($locked->status !== ContactRequestStatus::Pending) {
                throw new InvalidArgumentException('Можно отклонить только ожидающий запрос.');
            }

            $locked->update([
                'status' => ContactRequestStatus::Declined,
                'responded_at' => now(),
            ]);

            return $locked->refresh();
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function cancel(User $actor, ContactRequest $request): ContactRequest
    {
        if ($request->from_user_id !== $actor->id) {
            throw new AuthorizationException('Отменить запрос может только отправитель.');
        }

        return DB::transaction(function () use ($request): ContactRequest {
            $locked = ContactRequest::query()->lockForUpdate()->findOrFail($request->id);

            if ($locked->status !== ContactRequestStatus::Pending) {
                throw new InvalidArgumentException('Можно отменить только ожидающий запрос.');
            }

            $locked->update([
                'status' => ContactRequestStatus::Cancelled,
                'responded_at' => now(),
            ]);

            return $locked->refresh();
        });
    }

    /**
     * @throws AuthorizationException
     */
    public function revoke(User $actor, ContactRequest $request): ContactRequest
    {
        if ($request->from_user_id !== $actor->id && $request->to_user_id !== $actor->id) {
            throw new AuthorizationException('Отозвать доступ могут только участники обмена.');
        }

        return DB::transaction(function () use ($request): ContactRequest {
            $locked = ContactRequest::query()->lockForUpdate()->findOrFail($request->id);

            if ($locked->status !== ContactRequestStatus::Accepted) {
                throw new InvalidArgumentException('Отозвать можно только принятый обмен контактами.');
            }

            $locked->update([
                'status' => ContactRequestStatus::Revoked,
                'revoked_at' => now(),
            ]);

            return $locked->refresh();
        });
    }
}
