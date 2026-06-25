<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    public function read(DatabaseNotification $notification, Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $notification->notifiable_id === $user->id
            && $notification->notifiable_type === User::class,
            403
        );

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        $redirect = trim((string) $request->query('redirect', ''));
        if ($redirect !== '' && str_starts_with($redirect, url('/'))) {
            return redirect()->to($redirect);
        }

        return redirect()->route('dashboard');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }
}

