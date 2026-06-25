<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (! $this->googleConfigured()) {
            return redirect()
                ->route('register')
                ->with('error', 'Google sign-in is not configured yet. Please contact the administrator.');
        }

        return Socialite::driver('google')
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    public function callback(): RedirectResponse
    {
        if (! $this->googleConfigured()) {
            return redirect()
                ->route('register')
                ->with('error', 'Google sign-in is not configured yet. Please contact the administrator.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()
                ->route('login')
                ->with('error', 'Google authentication failed. Please try again.');
        }

        $email = strtolower(trim((string) $googleUser->getEmail()));
        $googleId = trim((string) $googleUser->getId());

        if ($email === '' || $googleId === '') {
            return redirect()
                ->route('register')
                ->with('error', 'Google account email is required for registration.');
        }

        $avatar = (string) ($googleUser->getAvatar() ?? '');
        $name = trim((string) $googleUser->getName());
        if ($name === '') {
            $name = Str::before($email, '@');
        }

        $user = User::query()->where('email', $email)->first();

        if ($user) {
            $user->forceFill([
                'google_id' => $googleId,
                'google_avatar' => $avatar !== '' ? $avatar : $user->google_avatar,
            ])->save();
        } else {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => Str::random(40),
                'role' => User::ROLE_GUARD,
                'google_id' => $googleId,
                'google_avatar' => $avatar !== '' ? $avatar : null,
                'email_verified_at' => now(),
            ]);
        }

        Auth::login($user, true);
        request()->session()->regenerate();

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    private function googleConfigured(): bool
    {
        return (string) config('services.google.client_id') !== ''
            && (string) config('services.google.client_secret') !== ''
            && (string) config('services.google.redirect') !== '';
    }
}

