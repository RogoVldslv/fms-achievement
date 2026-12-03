<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Filament\AvatarProviders\InitialsAvatarProvider;
use App\Models\User;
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
}
