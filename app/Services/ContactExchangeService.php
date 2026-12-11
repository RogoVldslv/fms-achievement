<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ContactRequestStatus;
use App\Enums\ContactVisibility;
use App\Enums\ProfileVisibility;
use App\Models\ContactRequest;
use App\Models\User;
use App\Repositories\ContactRequestRepository;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ContactExchangeService
{
    public function __construct(
        private readonly ProfileVisibilityService $profileVisibilityService,
        private readonly ContactRequestRepository $contactRequestRepository,
    ) {}

    /**
     * @throws AuthorizationException
     */
    public function send(User $actor, User $recipient): ContactRequest
    {
        if ($actor->id === $recipient->id) {
            throw new InvalidArgumentException('Нельзя отправить запрос на обмен контактами самому себе.');
        }

        if (! $this->profileVisibilityService->canViewProfile($actor, $recipient)) {
            throw new AuthorizationException('Профиль участника недоступен для отправки запроса.');
        }

        if (($actor->profile_visibility ?? ProfileVisibility::Public) === ProfileVisibility::Private) {
            throw new AuthorizationException('Чтобы отправлять запросы на обмен контактами, переведите видимость профиля в «Внутреннее комьюнити» или «Публичный».');
        }

        if (($recipient->contact_visibility ?? ContactVisibility::Private) !== ContactVisibility::OnRequest) {
            throw new AuthorizationException('Участник скрыл контакты настройками приватности.');
        }

        return DB::transaction(function () use ($actor, $recipient): ContactRequest {
            // Блокируем существующие строки обоих пользователей в порядке возрастания id:
            // это выстраивает параллельные запросы между парой в очередь (даже если в contact_requests ещё пусто)
            // и исключает deadlock при встречной отправке друг другу.
            User::query()
                ->whereIn('id', [$actor->id, $recipient->id])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // Проверяем, нет ли уже активного (Pending/Accepted) запроса между этой парой.
            $existing = $this->contactRequestRepository->findActiveBetween($actor, $recipient, lockForUpdate: true);

            if ($existing instanceof ContactRequest) {
                if ($existing->status === ContactRequestStatus::Accepted) {
                    throw new InvalidArgumentException('Обмен контактами с этим участником уже открыт.');
                }

                if ($existing->from_user_id === $actor->id) {
                    throw new InvalidArgumentException('Запрос на обмен контактами уже отправлен и ожидает ответа.');
                }

                throw new InvalidArgumentException('Этот участник уже отправил вам входящий запрос.');
            }

            return ContactRequest::query()->create([
                'from_user_id' => $actor->id,
                'to_user_id' => $recipient->id,
                'status' => ContactRequestStatus::Pending,
            ]);
        });
    }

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
