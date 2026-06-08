<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::with(['customer','worker.user','category','transaction']);

        if ($s = $request->search) {
            $query->where(function($q) use ($s) {
                $q->where('order_number','like',"%{$s}%")
                  ->orWhereHas('customer', fn($q2) => $q2->where('name','like',"%{$s}%"))
                  ->orWhereHas('worker.user', fn($q2) => $q2->where('name','like',"%{$s}%"));
            });
        }

        if ($status   = $request->status)   $query->where('status', $status);
        if ($category = $request->category) $query->where('category_id', $category);
        if ($from     = $request->from)     $query->whereDate('created_at', '>=', $from);
        if ($to       = $request->to)       $query->whereDate('created_at', '<=', $to);

        $orders     = $query->latest()->paginate(10)->withQueryString();
        $categories = ServiceCategory::where('is_active',true)->get();

        $stats = [
            'total'     => Order::count(),
            'waiting'   => Order::where('status','waiting')->count(),
            'active'    => Order::whereIn('status',['confirmed','on_the_way','in_progress'])->count(),
            'completed' => Order::where('status','completed')->count(),
            'cancelled' => Order::where('status','cancelled')->count(),
            'revenue'   => Order::where('status','completed')->thisMonth()->sum('total_amount'),
        ];

        return view('orders.index', compact('orders','categories','stats'));
    }

    public function show(Order $order)
    {
        $order->load(['customer', 'worker.user', 'category', 'transaction', 'review', 'promo']);

        return response()->json(['order' => $order]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $request->validate(['status' => 'required|in:waiting,confirmed,on_the_way,in_progress,completed,cancelled']);

        $old = $order->status;
        $order->update(['status' => $request->status]);

        if ($request->status === 'completed') {
            $order->update(['completed_at' => now()]);
        }

        ActivityLog::log('order.status', "Status pesanan {$order->order_number} diubah dari {$old} ke {$request->status}", ['order_id'=>$order->id], 'info');

        return response()->json(['success' => true, 'status_label' => $order->status_label]);
    }

    public function cancel(Request $request, Order $order)
    {
        $request->validate(['reason' => 'required|string|max:500']);

        $order->update(['status' => 'cancelled', 'cancellation_reason' => $request->reason]);
        ActivityLog::log('order.cancel', "Pesanan {$order->order_number} dibatalkan oleh admin", ['order_id'=>$order->id], 'warning');

        return response()->json(['success' => true]);
    }

    public function export(Request $request)
    {
        $orders = Order::with(['customer','worker.user','category'])
            ->when($request->status, fn($q,$v) => $q->where('status',$v))
            ->latest()->get();

        $csv = "Order ID,Pelanggan,Pekerja,Layanan,Total,Metode Bayar,Status,Tanggal\n";
        foreach ($orders as $o) {
            $csv .= implode(',', [
                $o->order_number,
                "\"{$o->customer->name}\"",
                "\"{$o->worker?->user?->name}\"",
                "\"{$o->category?->name}\"",
                $o->total_amount,
                $o->payment_method_label,
                $o->status_label,
                $o->created_at->format('d/m/Y'),
            ]) . "\n";
        }

        return response($csv, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="orders_' . now()->format('Ymd') . '.csv"',
        ]);
    }
}
