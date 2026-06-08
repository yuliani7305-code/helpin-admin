<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\ServiceCategory;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceController extends Controller
{
    public function index(Request $request)
    {
        $month = $request->get('month', now()->month);
        $year  = $request->get('year', now()->year);

        // Summary cards
        $grossRevenue = Transaction::success()
            ->whereMonth('created_at', $month)->whereYear('created_at', $year)->sum('amount');
        $totalFee = Transaction::success()
            ->whereMonth('created_at', $month)->whereYear('created_at', $year)->sum('platform_fee');
        $totalRefund = Transaction::where('status','refunded')
            ->whereMonth('created_at', $month)->whereYear('created_at', $year)->sum('amount');
        $netRevenue = $grossRevenue - $totalRefund;

        // Last month for growth comparison
        $lastGross = Transaction::success()
            ->whereMonth('created_at', now()->subMonth()->month)
            ->whereYear('created_at', now()->subMonth()->year)->sum('amount');

        $growth = $lastGross > 0 ? round((($grossRevenue - $lastGross) / $lastGross) * 100, 1) : 0;

        // Monthly bar chart (12 months of year)
        $monthlyData = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyData[] = [
                'month'   => \Carbon\Carbon::create()->month($m)->format('M'),
                'revenue' => Transaction::success()->whereMonth('created_at',$m)->whereYear('created_at',$year)->sum('amount'),
            ];
        }

        // Payment method pie
        $paymentData = Transaction::success()
            ->whereYear('created_at', $year)
            ->select('payment_method', DB::raw('sum(amount) as total'), DB::raw('count(*) as count'))
            ->groupBy('payment_method')
            ->get();

        // Category revenue
        $categoryRevenue = ServiceCategory::withCount('orders')
            ->withSum(['orders as gross_revenue' => function($q) use ($year) {
                $q->where('status','completed')->whereYear('created_at',$year);
            }], 'total_amount')
            ->withSum(['orders as fee_total' => function($q) use ($year) {
                $q->where('status','completed')->whereYear('created_at',$year);
            }], 'platform_fee')
            ->get()
            ->map(function($cat) use ($grossRevenue) {
                $cat->net = ($cat->gross_revenue ?? 0) - ($cat->fee_total ?? 0);
                $cat->pct = $grossRevenue > 0 ? round(($cat->gross_revenue / $grossRevenue) * 100, 1) : 0;
                return $cat;
            })
            ->sortByDesc('gross_revenue');

        return view('finance.index', compact(
            'grossRevenue','totalFee','totalRefund','netRevenue','growth',
            'monthlyData','paymentData','categoryRevenue','month','year'
        ));
    }
}
