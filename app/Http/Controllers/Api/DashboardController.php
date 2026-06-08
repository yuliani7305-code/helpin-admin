<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ServiceCategory;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function stats(): JsonResponse
    {
        return response()->json([
            'total_users'    => User::count(),
            'total_workers'  => Worker::count(),
            'active_orders'  => Order::whereIn('status',['confirmed','on_the_way','in_progress'])->count(),
            'month_revenue'  => Transaction::success()->thisMonth()->sum('amount'),
            'pending_verify' => Worker::where('verification_status','pending')->count(),
        ]);
    }
}
