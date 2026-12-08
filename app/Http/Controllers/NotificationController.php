<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Every query goes through the signed-in user, so nobody can touch another user's notifications. */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $unreadOnly = $request->query('filter') === 'unread';
        $user = $request->user();

        return view('app.notifications', [
            'notifications' => ($unreadOnly ? $user->unreadNotifications() : $user->notifications())
                ->paginate(15)
                ->withQueryString(),
            'unreadOnly' => $unreadOnly,
            'unread' => $user->unreadNotifications()->count(),
        ]);
    }

    /** Mark one as read and go to what it is about. */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->findOrFail($notification);
        $item->markAsRead();

        return redirect($item->data['url'] ?? route('notifications', [], false));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }

    public function destroy(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->findOrFail($notification)->delete();

        return back()->with('status', 'Notification removed.');
    }
}
