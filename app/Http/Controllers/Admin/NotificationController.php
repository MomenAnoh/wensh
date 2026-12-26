<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Notifications\AdminAlert;
use App\Support\AdminLayoutComposer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    private const PER_PAGE = 15;

    public function index(Request $request): View
    {
        $admin = $this->admin($request);
        $onlyUnread = $request->boolean('unread');

        return view('admin.notifications.index', [
            'notifications' => ($onlyUnread ? $admin->unreadNotifications() : $admin->notifications())
                ->paginate(self::PER_PAGE)
                ->withQueryString(),
            'onlyUnread' => $onlyUnread,
            'counts' => [
                'all' => $admin->notifications()->count(),
                'unread' => $admin->unreadNotifications()->count(),
            ],
        ]);
    }

    /**
     * Refreshes the bell menu and the sidebar counters without reloading the page.
     */
    public function feed(Request $request, AdminLayoutComposer $layout): JsonResponse
    {
        $admin = $this->admin($request);

        return response()->json([
            'counters' => $layout->counters($admin),
            'html' => view('admin.notifications.items', [
                'notifications' => $admin->notifications()->limit(AdminLayoutComposer::LATEST_NOTIFICATIONS)->get(),
            ])->render(),
        ]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $notification = $this->admin($request)->notifications()->findOrFail($notification);
        $notification->markAsRead();

        return redirect()->to(AdminAlert::targetUrl(
            (string) ($notification->data['kind'] ?? ''),
            (int) ($notification->data['subject_id'] ?? 0),
        ));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $this->admin($request)->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', __('admin.notifications.all_read'));
    }

    private function admin(Request $request): Admin
    {
        return $request->user('admin');
    }
}
