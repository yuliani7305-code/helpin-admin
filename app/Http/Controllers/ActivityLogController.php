<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $query = ActivityLog::with('user');

        if ($search = $request->search) {
            $query->where('description', 'like', "%{$search}%")
                  ->orWhere('action', 'like', "%{$search}%");
        }

        if ($type   = $request->type)   $query->where('type', $type);
        if ($action = $request->action) $query->where('action', 'like', "%{$action}%");
        if ($from   = $request->from)   $query->whereDate('created_at', '>=', $from);
        if ($to     = $request->to)     $query->whereDate('created_at', '<=', $to);

        $logs = $query->latest()->paginate(25)->withQueryString();

        $stats = [
            'total'   => ActivityLog::count(),
            'today'   => ActivityLog::whereDate('created_at', today())->count(),
            'errors'  => ActivityLog::where('type', 'error')->whereDate('created_at', today())->count(),
            'warnings'=> ActivityLog::where('type', 'warning')->whereDate('created_at', today())->count(),
        ];

        return view('activity-log.index', compact('logs', 'stats'));
    }

    public function destroy(Request $request)
    {
        // Only super admin can clear logs
        if ($request->older_than_days) {
            ActivityLog::where('created_at', '<', now()->subDays($request->older_than_days))->delete();
            return response()->json(['success' => true, 'message' => 'Log lama berhasil dihapus.']);
        }

        return response()->json(['success' => false, 'message' => 'Parameter tidak valid.'], 422);
    }
}
