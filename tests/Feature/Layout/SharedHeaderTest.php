<?php

declare(strict_types=1);

namespace Tests\Feature\Layout;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SharedHeaderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_shared_header_shows_initials_and_cabinet_link_for_member_without_moderation_link(): void
    {
        $pupil = User::factory()->pupil()->create([
            'last_name' => 'Петров',
            'first_name' => 'Иван',
            'avatar_path' => null,
        ]);

        $this->actingAs($pupil);

        $this->get('/')
            ->assertOk()
            ->assertSee('ФМШ Достижения')
            ->assertSee('Лента')
            ->assertSee('Кабинет')
            ->assertSee('ПИ')
            ->assertSee('Петров Иван')
            ->assertDontSee('Модерация');

        $this->get('/cabinet')
            ->assertOk()
            ->assertSee('ФМШ Достижения')
            ->assertSee('Лента')
            ->assertSee('Кабинет')
            ->assertSee('ПИ')
            ->assertDontSee('Модерация');
    }

    public function test_shared_header_shows_moderation_link_and_initials_for_admin_on_all_surfaces(): void
    {
        $admin = User::factory()->admin()->create([
            'last_name' => 'Соколова',
            'first_name' => 'Анна',
            'avatar_path' => null,
        ]);

        $this->actingAs($admin);

        foreach (['/', '/cabinet', '/admin'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('ФМШ Достижения')
                ->assertSee('Лента')
                ->assertSee('Кабинет')
                ->assertSee('Модерация')
                ->assertSee('СА')
                ->assertSee('Соколова Анна');
        }
    }
}
