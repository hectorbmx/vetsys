<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\TenantNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;

        $notifications = TenantNotification::query()
            ->where('tenant_id', $tenantId)
            ->latest()
            ->paginate(20);

        if ($request->header('X-Row-Removal-Fragment') === '1') {
            return response()->view('client.notifications.removal-fragment', compact('notifications'))
                ->header('Cache-Control', 'private, no-store');
        }

        return view('client.notifications.index', compact('notifications'));
    }

    public function open(TenantNotification $notification)
    {
        abort_unless($notification->tenant_id === auth()->user()->tenant_id, 404);

        $notification->markAsRead();

        return redirect()->to($notification->url ?: route('client.notifications.index'));
    }

    public function markRead(TenantNotification $notification)
    {
        abort_unless($notification->tenant_id === auth()->user()->tenant_id, 404);

        $notification->markAsRead();

        return back()->with('success', 'Notificacion marcada como leida.');
    }

    public function destroy(Request $request, TenantNotification $notification)
    {
        abort_unless($notification->tenant_id === auth()->user()->tenant_id, 404);

        $notification->delete();

        $message = 'Notificación eliminada.';

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true, 'message' => $message]);
        }

        return back()->with('success', $message);
    }
}
