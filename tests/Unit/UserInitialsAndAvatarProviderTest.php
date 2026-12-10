<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserInitialsAndAvatarProviderTest extends TestCase
{
    public function test_user_initials_are_built_from_last_name_then_first_name(): void
    {
        $user = User::factory()->make([
            'last_name' => 'Смирнов',
            'first_name' => 'Александр',
            'middle_name' => 'Иванович',
        ]);

        $this->assertSame('СА', $user->initials());
    }

    public function test_avatar_provider_generates_local_svg_with_last_first_initials_when_no_avatar(): void
    {
        $user = User::factory()->make([
            'last_name' => 'Петров',
            'first_name' => 'Иван',
            'avatar_path' => null,
        ]);

        $url = (new InitialsAvatarProvider)->get($user);

        $this->assertStringStartsWith('data:image/svg+xml,', $url);
        $this->assertStringNotContainsString('ui-avatars.com', $url);
        $this->assertStringContainsString('ПИ', rawurldecode($url));
    }

    public function test_avatar_provider_returns_user_avatar_url_when_present(): void
    {
        $user = User::factory()->make([
            'avatar_path' => 'https://example.org/avatar.jpg',
        ]);

        $url = (new InitialsAvatarProvider)->get($user);

        $this->assertSame('https://example.org/avatar.jpg', $url);
    }

    public function test_user_avatar_url_resolves_static_public_images_via_asset_helper(): void
    {
        $user = User::factory()->make([
            'avatar_path' => 'images/avatars/pupils/pupil-1.jpg',
        ]);

        $url = $user->avatarUrl();

        $this->assertIsString($url);
        $this->assertSame(asset('images/avatars/pupils/pupil-1.jpg'), $url);
        $this->assertStringNotContainsString('/storage/', $url);
        $this->assertSame($url, (new InitialsAvatarProvider)->get($user));
    }

    public function test_user_avatar_url_resolves_uploaded_storage_avatars_via_public_disk(): void
    {
        $user = User::factory()->make([
            'avatar_path' => 'avatars/custom.jpg',
        ]);

        $this->assertSame(Storage::disk('public')->url('avatars/custom.jpg'), $user->avatarUrl());
    }
}
