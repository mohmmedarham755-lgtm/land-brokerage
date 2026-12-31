<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();

        $notifications = Notification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        $unreadCount = Notification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
        ]);
    }

    public function markAsRead(Request $request, string $locale, Notification $notification): RedirectResponse
    {
        $user = Auth::user();

        if ($notification->notifiable_type !== User::class || (int) $notification->notifiable_id !== (int) $user->id) {
            abort(403, __('ui.unauthorized_access'));
        }

        $notification->markAsRead();

        return redirect()
            ->route('notifications.index', ['locale' => $locale])
            ->with('success', __('ui.notification_marked_read'));
    }

    public function markAllAsRead(Request $request, string $locale): RedirectResponse
    {
        $user = Auth::user();

        Notification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return redirect()
            ->route('notifications.index', ['locale' => $locale])
            ->with('success', __('ui.notifications_marked_read'));
    }

    public function unreadCount(Request $request)
    {
        $user = Auth::user();

        $count = Notification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return response()->json(['unread_count' => $count]);
    }
}
