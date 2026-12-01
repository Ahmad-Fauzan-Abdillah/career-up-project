<?php

namespace App\Http\Controllers;

use App\Models\UserNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $tab = $request->query('tab') === 'unread' ? 'unread' : 'all';

        $baseQuery = $user->userNotifications();
        $totalCount = (clone $baseQuery)->count();
        $unreadCount = (clone $baseQuery)->where('is_read', false)->count();

        $notifications = (clone $baseQuery)
            ->when($tab === 'unread', fn ($query) => $query->where('is_read', false))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('pages.notifikasi', compact('notifications', 'tab', 'totalCount', 'unreadCount'));
    }

    public function markAllRead(): RedirectResponse
    {
        auth()->user()
            ->userNotifications()
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return redirect()->route('notifikasi.index')
            ->with('status', 'Semua notifikasi ditandai dibaca');
    }

    public function markRead(UserNotification $notification): RedirectResponse
    {
        Gate::authorize('update', $notification);

        if (! $notification->is_read) {
            $notification->update(['is_read' => true]);
        }

        $url = $notification->url;
        if (is_string($url) && str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return redirect($url)->with('status', 'Notifikasi ditandai dibaca');
        }
        if (is_string($url)
            && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)
            && parse_url($url, PHP_URL_HOST) === request()->getHost()) {
            return redirect($url)->with('status', 'Notifikasi ditandai dibaca');
        }

        return redirect()->route('notifikasi.index')->with('status', 'Notifikasi ditandai dibaca');
    }
}
