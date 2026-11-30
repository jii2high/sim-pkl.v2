<?php

namespace App\Http\Controllers\Notifications;

use App\Http\Controllers\Controller;
use App\Services\Notifications\NotificationPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Notification panel page (DESIGN -> Notifikasi). The bell reads the deferred
 * `notifications` shared prop; this page shows the full paginated list.
 */
final class NotificationController extends Controller
{
    public function index(Request $request, NotificationPresenter $presenter): Response
    {
        $user = $request->user();

        abort_if($user === null, 403);

        $notifications = $user->notifications()
            ->latest()
            ->paginate(15)
            ->through(fn (DatabaseNotification $notification): array => $presenter->present($notification));

        return Inertia::render('notifications/index', [
            'notifications' => $notifications,
            'unread' => $user->unreadNotifications()->count(),
        ]);
    }

    public function readAll(Request $request): RedirectResponse
    {
        $user = $request->user();

        abort_if($user === null, 403);

        $marked = $user->unreadNotifications()->update(['read_at' => now()]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $marked === 0
                ? 'Tidak ada notifikasi yang belum dibaca.'
                : 'Semua notifikasi ditandai sudah dibaca.',
        ]);

        return back();
    }

    public function read(Request $request, DatabaseNotification $notification): RedirectResponse
    {
        $user = $request->user();

        abort_if($user === null, 403);

        abort_unless(
            $user->notifications()->whereKey($notification->getKey())->exists(),
            403,
        );

        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        // Only follow links inside the app; an unknown target stays put.
        if (is_string($url) && str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return redirect()->to($url);
        }

        return back();
    }
}
