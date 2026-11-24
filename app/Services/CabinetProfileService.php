<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ContactVisibility;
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
    private const int MAX_AVATAR_BYTES = 4 * 1024 * 1024;

    /**
     * @var list<string>
     */
    private const array ALLOWED_AVATAR_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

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

    public function updateAvatar(User $user, ?string $avatarPath): User
    {
        $oldAvatar = $user->avatar_path;
        $newAvatar = $this->resolveValidatedAvatarPath($oldAvatar, $avatarPath);

        $user->update([
            'avatar_path' => $newAvatar,
        ]);

        $this->deleteOldLocalAvatar($oldAvatar, $newAvatar);

        return $user->refresh();
    }

    /**
     * @param  array{bio?: ?string, avatar_path?: ?string}  $data
     */
    public function updateProfile(User $user, array $data): User
    {
        $oldAvatar = $user->avatar_path;
        $newAvatar = array_key_exists('avatar_path', $data)
            ? $this->resolveValidatedAvatarPath($oldAvatar, $data['avatar_path'])
            : $oldAvatar;

        $bio = array_key_exists('bio', $data)
            ? (filled($data['bio']) ? trim((string) $data['bio']) : null)
            : $user->bio;

        $user->update([
            'bio' => $bio,
            'avatar_path' => $newAvatar,
        ]);

        $this->deleteOldLocalAvatar($oldAvatar, $newAvatar);

        return $user->refresh();
    }

    private function resolveValidatedAvatarPath(?string $oldAvatar, ?string $candidate): ?string
    {
        $normalized = filled($candidate) ? trim((string) $candidate) : null;

        if ($normalized === null || $normalized === $oldAvatar) {
            return $normalized;
        }

        if (str_starts_with($normalized, 'http://') || str_starts_with($normalized, 'https://')) {
            return $normalized;
        }

        if (str_contains($normalized, '..') || ! str_starts_with($normalized, 'avatars/')) {
            throw new InvalidArgumentException('Некорректный путь к файлу аватара.');
        }

        $disk = Storage::disk('public');

        if ($disk->exists($normalized)) {
            $mime = $disk->mimeType($normalized);
            $size = $disk->size($normalized);

            if (! is_string($mime) || ! in_array($mime, self::ALLOWED_AVATAR_MIMES, true)) {
                $disk->delete($normalized);

                throw new InvalidArgumentException('Допустимы только изображения в формате JPG, PNG или WebP.');
            }

            if ($size > self::MAX_AVATAR_BYTES) {
                $disk->delete($normalized);

                throw new InvalidArgumentException('Размер фотографии не должен превышать 4 МБ.');
            }
        }

        return $normalized;
    }

    private function deleteOldLocalAvatar(?string $oldAvatar, ?string $newAvatar): void
    {
        if (
            filled($oldAvatar)
            && $oldAvatar !== $newAvatar
            && ! str_starts_with($oldAvatar, 'http://')
            && ! str_starts_with($oldAvatar, 'https://')
        ) {
            Storage::disk('public')->delete($oldAvatar);
        }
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
