<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->hasPermission('notifications.view'), 403);

        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->latest()->paginate(25),
        ]);
    }

    public function read(Request $request, string $notification): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('notifications.view'), 403);
        $record = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $record->markAsRead();
        $url = $record->data['url'] ?? route('notifications.index');
        abort_unless(
            parse_url($url, PHP_URL_HOST) === $request->getHost(),
            422,
            'This notification contains an invalid destination.',
        );

        return redirect()->to($url);
    }

    public function readAll(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('notifications.view'), 403);
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'Notifications marked as read.');
    }
}
