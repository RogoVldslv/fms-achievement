<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const int MAX_LOGIN_ATTEMPTS = 5;

    private const int LOGIN_LOCKOUT_SECONDS = 60;

    public function show(Request $request, AuthService $authService): View|RedirectResponse
    {
        $user = $request->user();
        if ($user instanceof User) {
            return redirect()->to($authService->redirectPathForUser($user));
        }

        return view('auth.login');
    }

    /**
     * @throws ValidationException
     */
    public function store(LoginRequest $request, AuthService $authService): RedirectResponse
    {
        $email = $request->string('email')->toString();
        $throttleKey = Str::transliterate(Str::lower(trim($email)).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => 'Слишком много попыток входа. Повторите через '.self::LOGIN_LOCKOUT_SECONDS.' сек.',
            ]);
        }

        $user = $authService->attemptLogin(
            email: $email,
            password: $request->string('password')->toString(),
            remember: $request->boolean('remember'),
        );

        if (! $user instanceof User) {
            RateLimiter::hit($throttleKey, self::LOGIN_LOCKOUT_SECONDS);

            throw ValidationException::withMessages([
                'email' => 'Неверный email или пароль.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $defaultTarget = $authService->redirectPathForUser($user);
        $intended = $request->session()->pull('url.intended');

        if (is_string($intended) && $intended !== '') {
            if (! $user->isAdmin() && str_contains($intended, '/admin')) {
                return redirect()->to($defaultTarget);
            }

            return redirect()->to($intended);
        }

        return redirect()->to($defaultTarget);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
