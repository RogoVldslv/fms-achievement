<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CookieAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_protected_panels_to_single_login_page(): void
    {
        $this->withoutVite();

        $this->get('/cabinet')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('login'));

        $this->get('/login')
            ->assertOk()
            ->assertSee('Вход в аккаунт')
            ->assertSee('Запомнить меня');
    }

    public function test_member_is_redirected_to_cabinet_and_forbidden_from_admin(): void
    {
        $this->withoutVite();

        $member = User::factory()->pupil()->create([
            'email' => 'pupil@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'pupil@example.com',
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/cabinet');
        $this->assertAuthenticatedAs($member);

        $this->get('/cabinet')->assertOk();
        $this->get('/admin')->assertForbidden();
    }

    public function test_admin_is_redirected_to_admin_panel(): void
    {
        $this->withoutVite();

        $admin = User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ]);

        $response->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);

        $this->get('/admin')->assertOk();
    }

    public function test_remember_me_sets_remember_cookie_and_updates_token(): void
    {
        $this->withoutVite();

        $user = User::factory()->alumnus()->create([
            'email' => 'alumnus@example.com',
            'password' => Hash::make('secret123'),
            'remember_token' => null,
        ]);

        $response = $this->post('/login', [
            'email' => 'alumnus@example.com',
            'password' => 'secret123',
            'remember' => '1',
        ]);

        $response->assertRedirect('/cabinet');
        $response->assertCookie(Auth::guard('web')->getRecallerName());

        $user->refresh();
        $this->assertNotNull($user->remember_token);
    }

    public function test_login_is_rate_limited_after_too_many_failed_attempts(): void
    {
        $this->withoutVite();

        User::factory()->pupil()->create([
            'email' => 'locked@example.com',
            'password' => Hash::make('correct-password'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')
                ->post('/login', [
                    'email' => 'locked@example.com',
                    'password' => 'wrong-password',
                ])
                ->assertSessionHasErrors('email');
        }

        $this->from('/login')
            ->post('/login', [
                'email' => 'locked@example.com',
                'password' => 'correct-password',
            ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_logout_invalidates_session_and_redirects_to_login(): void
    {
        $this->withoutVite();

        $user = User::factory()->pupil()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
