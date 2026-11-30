<?php

namespace App\Http\Middleware;

use App\Services\Notifications\NotificationPresenter;
use App\Services\Shell\Navigation;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $role = $user === null ? null : (string) $request->session()->get('active_role');
        $navigation = app(Navigation::class);

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
                'roles' => $user?->getRoleNames()->all() ?? [],
                'activeRole' => $role,
            ],
            'navigation' => [
                'items' => $navigation->items($role),
                'bottom' => $navigation->bottom($role),
            ],
            // Deferred so the shell paints first; the badge is still computed
            // on every internal visit (TRD 12.3) with an indexed read count.
            'notifications' => Inertia::defer(function () use ($user): ?array {
                if ($user === null) {
                    return null;
                }

                $presenter = app(NotificationPresenter::class);

                return [
                    'unread' => $user->unreadNotifications()->count(),
                    'items' => $user->notifications()
                        ->latest()
                        ->take(6)
                        ->get()
                        ->map(fn (DatabaseNotification $notification): array => $presenter->present($notification))
                        ->all(),
                ];
            }),
            // The client warns 60 seconds before this instant and can call
            // POST /sesi/perpanjang to push it forward (BR-64, AC-49).
            'session' => [
                'expiresAt' => now()->addMinutes((int) config('session.lifetime'))->getTimestampMs(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
