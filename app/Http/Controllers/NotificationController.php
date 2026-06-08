<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AdminNotification;
use App\Models\User;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = AdminNotification::with('sentBy')
            ->latest()
            ->paginate(15);

        $stats = [
            'total'     => AdminNotification::count(),
            'this_week' => AdminNotification::where('created_at', '>=', now()->startOfWeek())->count(),
        ];

        return view('notifications.index', compact('notifications', 'stats'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'      => 'required|string|max:255',
            'message'    => 'required|string|max:1000',
            'target'     => 'required|in:all,customers,workers,specific',
            'target_ids' => 'nullable|array',
            'target_ids.*' => 'exists:users,id',
        ]);

        $admin = auth('admin')->user();

        $notif = AdminNotification::create([
            'title'      => $data['title'],
            'message'    => $data['message'],
            'target'     => $data['target'],
            'target_ids' => $data['target_ids'] ?? null,
            'sent_by'    => $admin->id,
            'sent_at'    => now(),
        ]);

        ActivityLog::log(
            'notification.send',
            "Notifikasi '{$notif->title}' dikirim ke {$notif->target}",
            ['notification_id' => $notif->id],
            'info'
        );

        return response()->json(['success' => true, 'notification' => $notif]);
    }

    public function destroy(AdminNotification $adminNotification)
    {
        $adminNotification->delete();
        return response()->json(['success' => true]);
    }

    // API: get user's notifications (mobile app)
    public function apiIndex(Request $request)
    {
        $user = $request->user();
        $targets = ['all'];

        if (in_array($user->role, ['customer', 'both'], true)) {
            $targets[] = 'customers';
        }

        if (in_array($user->role, ['worker', 'both'], true)) {
            $targets[] = 'workers';
        }

        $notifications = AdminNotification::where(function ($q) use ($user, $targets) {
            $q->whereIn('target', $targets)
              ->orWhere(function ($q2) use ($user) {
                  $q2->where('target', 'specific')
                     ->whereJsonContains('target_ids', $user->id);
              });
        })
        ->latest('sent_at')
        ->paginate(20);

        return response()->json(['success' => true, 'data' => $notifications]);
    }
}
