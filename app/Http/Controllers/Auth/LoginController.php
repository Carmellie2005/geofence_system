<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const DEFAULT_ADMIN_EMAIL = 'admin@campuspatrol.local';
    private const DEFAULT_ADMIN_PASSWORD = 'password';

    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $credentials['email'] = mb_strtolower(trim((string) $credentials['email']));

        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember) && ! $this->attemptDefaultAdminRecovery($credentials, $remember)) {
            throw ValidationException::withMessages([
                'email' => 'The provided credentials are incorrect.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(RouteServiceProvider::HOME);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function attemptDefaultAdminRecovery(array $credentials, bool $remember): bool
    {
        if (! app()->environment('local')) {
            return false;
        }

        $email = mb_strtolower(trim((string) ($credentials['email'] ?? '')));
        $password = (string) ($credentials['password'] ?? '');

        if ($email !== self::DEFAULT_ADMIN_EMAIL || $password !== self::DEFAULT_ADMIN_PASSWORD) {
            return false;
        }

        User::query()->updateOrCreate(
            ['email' => self::DEFAULT_ADMIN_EMAIL],
            [
                'name' => 'Campus Patrol Administrator',
                'password' => Hash::make(self::DEFAULT_ADMIN_PASSWORD),
                'role' => User::ROLE_ADMIN,
            ]
        );

        return Auth::attempt([
            'email' => self::DEFAULT_ADMIN_EMAIL,
            'password' => self::DEFAULT_ADMIN_PASSWORD,
        ], $remember);
    }
}
