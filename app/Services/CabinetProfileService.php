<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ContactVisibility;
use App\Enums\ProfileStatus;
use App\Enums\ProfileVisibility;
use App\Models\ContactType;
use App\Models\User;
use App\Models\UserContact;
use App\Validators\ContactValueValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class CabinetProfileService
{
    public function __construct(
        private readonly ContactValueValidator $contactValidator,
    ) {}

    public function updateProfileVisibility(User $user, ProfileVisibility $visibility): User
    {
        $user->update([
            'profile_visibility' => $visibility,
        ]);

        return $user->refresh();
    }

    public function updateContactVisibility(User $user, ContactVisibility $visibility): User
    {
        $user->update([
            'contact_visibility' => $visibility,
        ]);

        return $user->refresh();
    }

    /**
     * @param  array{bio?: ?string, avatar_path?: ?string, profile_status?: ProfileStatus|int|null}  $data
     */
    public function updateProfile(User $user, array $data): User
    {
        $oldAvatar = $user->avatar_path;
        $newAvatar = array_key_exists('avatar_path', $data) ? $data['avatar_path'] : $oldAvatar;

        $profileStatus = $user->profile_status;
        if (array_key_exists('profile_status', $data) && $data['profile_status'] !== null) {
            $candidate = $data['profile_status'] instanceof ProfileStatus
                ? $data['profile_status']
                : ProfileStatus::from((int) $data['profile_status']);

            if ($user->isPupil() && $candidate !== ProfileStatus::Pupil) {
                throw new InvalidArgumentException('Ученик может иметь только статус «Школьник».');
            }

            $profileStatus = $candidate;
        }

        $bio = array_key_exists('bio', $data)
            ? (filled($data['bio']) ? trim((string) $data['bio']) : null)
            : $user->bio;

        $user->update([
            'bio' => $bio,
            'avatar_path' => $newAvatar,
            'profile_status' => $profileStatus,
        ]);

        if (
            filled($oldAvatar)
            && $oldAvatar !== $newAvatar
            && ! str_starts_with($oldAvatar, 'http://')
            && ! str_starts_with($oldAvatar, 'https://')
        ) {
            Storage::disk('public')->delete($oldAvatar);
        }

        return $user->refresh();
    }

    /**
     * @param  array<int, array{contact_type_id: int|string, value: ?string}>  $contacts
     */
    public function syncContacts(User $user, array $contacts): void
    {
        $types = ContactType::query()->get()->keyBy('id');

        DB::transaction(function () use ($user, $contacts, $types): void {
            $normalized = [];

            foreach ($contacts as $item) {
                $typeId = (int) ($item['contact_type_id'] ?? 0);
                $rawValue = trim((string) ($item['value'] ?? ''));

                if ($typeId <= 0 || $rawValue === '') {
                    continue;
                }

                $type = $types->get($typeId);
                if (! $type instanceof ContactType) {
                    continue;
                }

                $error = $this->contactValidator->validate($type->value_type, $rawValue);
                if ($error !== null) {
                    throw new InvalidArgumentException($error);
                }

                $value = $this->contactValidator->normalize($type->value_type, $rawValue);
                $uniqueKey = $typeId.'::'.mb_strtolower($value);

                $normalized[$uniqueKey] = [
                    'contact_type_id' => $typeId,
                    'value' => $value,
                ];
            }

            UserContact::query()->where('user_id', $user->id)->delete();

            foreach ($normalized as $entry) {
                UserContact::query()->create([
                    'user_id' => $user->id,
                    'contact_type_id' => $entry['contact_type_id'],
                    'value' => $entry['value'],
                ]);
            }
        });
    }
}
