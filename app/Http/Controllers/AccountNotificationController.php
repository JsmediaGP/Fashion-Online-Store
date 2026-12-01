<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\NotificationLink;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountNotificationController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('account.notifications.index', [
            'notifications' => $user->notifications()->paginate(20),
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->unreadNotifications()->update(['read_at' => now()]);

        return to_route('account.notifications.index')
            ->with('status', 'All notifications marked as read.');
    }

    public function open(Request $request, string $notification, NotificationLink $links): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $record = $user->notifications()->whereKey($notification)->firstOrFail();
        $record->markAsRead();

        return redirect($links->path($record->data) ?? route('account.notifications.index'));
    }
}
