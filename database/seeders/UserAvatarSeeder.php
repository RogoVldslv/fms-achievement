<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\MembershipType;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class UserAvatarSeeder extends Seeder
{
    private const int AVATAR_PROBABILITY_NUMERATOR = 2;

    private const int AVATAR_PROBABILITY_DENOMINATOR = 3;

    private const string PUPILS_DIRECTORY = 'images/avatars/pupils';

    private const string ALUMNI_DIRECTORY = 'images/avatars/alumni';

    /**
     * @var list<string>
     */
    private const array ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    /**
     * @var array<int, list<string>>
     */
    private static array $cachedPaths = [];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $alreadySeeded = User::query()
            ->where('role', UserRole::Member)
            ->whereNotNull('avatar_path')
            ->exists();

        if ($alreadySeeded) {
            return;
        }

        User::query()
            ->where('role', UserRole::Member)
            ->whereNotNull('membership_type')
            ->chunkById(100, function ($users): void {
                foreach ($users as $user) {
                    if (! $user->membership_type instanceof MembershipType) {
                        continue;
                    }

                    $avatarPath = self::randomAvatarFor($user->membership_type);
                    if ($avatarPath === null) {
                        continue;
                    }

                    $user->update(['avatar_path' => $avatarPath]);
                }
            });
    }

    public static function randomAvatarFor(MembershipType $membershipType): ?string
    {
        if (random_int(1, self::AVATAR_PROBABILITY_DENOMINATOR) > self::AVATAR_PROBABILITY_NUMERATOR) {
            return null;
        }

        $paths = self::availablePathsFor($membershipType);
        if ($paths === []) {
            return null;
        }

        return $paths[random_int(0, count($paths) - 1)];
    }

    /**
     * @return list<string>
     */
    public static function availablePathsFor(MembershipType $membershipType): array
    {
        $key = $membershipType->value;

        if (isset(self::$cachedPaths[$key])) {
            return self::$cachedPaths[$key];
        }

        $relativeDir = match ($membershipType) {
            MembershipType::Pupil => self::PUPILS_DIRECTORY,
            MembershipType::Alumnus => self::ALUMNI_DIRECTORY,
        };

        $absoluteDir = public_path($relativeDir);
        if (! File::isDirectory($absoluteDir)) {
            return self::$cachedPaths[$key] = [];
        }

        $paths = [];
        foreach (File::files($absoluteDir) as $file) {
            $extension = strtolower($file->getExtension());
            if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
                continue;
            }

            $paths[] = $relativeDir.'/'.$file->getFilename();
        }

        sort($paths);

        return self::$cachedPaths[$key] = $paths;
    }
}
