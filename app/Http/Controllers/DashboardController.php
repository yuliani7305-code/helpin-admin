<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Worker;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // KPI Cards
        $totalUsers    = User::count();
        $newUsersMonth = User::whereMonth('created_at', now()->month)->count();
        $totalWorkers  = Worker::count();
        $newWorkers    = Worker::whereMonth('created_at', now()->month)->count();
        $activeOrders  = Order::whereIn('status', ['confirmed','on_the_way','in_progress'])->count();
        $urgentOrders  = Order::where('status','waiting')->where('created_at','<',now()->subHours(2))->count();
        $monthRevenue  = Transaction::success()->thisMonth()->sum('amount');
        $lastMonthRev  = Transaction::success()
            ->whereMonth('created_at', now()->subMonth()->month)
            ->whereYear('created_at', now()->subMonth()->year)
            ->sum('amount');
        $revenueGrowth = $lastMonthRev > 0 ? round((($monthRevenue - $lastMonthRev) / $lastMonthRev) * 100, 1) : 0;

        // Recent orders
        $recentOrders = Order::with(['customer','worker.user','category'])
            ->latest()->limit(5)->get();

        // Pending workers
        $pendingWorkers = Worker::with(['user','category'])
            ->where('verification_status','pending')
            ->latest()->limit(5)->get();

        // Activity logs
        $activities = ActivityLog::with('user')->latest()->limit(8)->get();

        // Chart data: last 30 days orders & revenue
        $chartData = $this->getChartData(30);

        // Category donut data
        $categoryData = Order::select('category_id', DB::raw('count(*) as total'))
            ->whereNotNull('category_id')
            ->groupBy('category_id')
            ->with('category')
            ->get();

        return view('dashboard.index', compact(
            'totalUsers','newUsersMonth','totalWorkers','newWorkers',
            'activeOrders','urgentOrders','monthRevenue','revenueGrowth',
            'recentOrders','pendingWorkers','activities','chartData','categoryData'
        ));
    }

    private function getChartData(int $days): array
    {
        $labels   = [];
        $orders   = [];
        $revenues = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $labels[] = now()->subDays($i)->format('d M');

            $orders[] = Order::whereDate('created_at', $date)->count();

            $revenues[] = Transaction::success()
                ->whereDate('created_at', $date)
                ->sum('amount');
        }

        return compact('labels', 'orders', 'revenues');
    }

    public function chartData(Request $request)
    {
        $period = $request->get('period', '30');
        $days   = match($period) {
            '7'   => 7,
            '90'  => 90,
            '365' => 365,
            default => 30,
        };
        return response()->json($this->getChartData($days));
    }
}
