<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $query = Transaction::with(['order','user','worker.user']);

        if ($from   = $request->from)   $query->whereDate('created_at','>=',$from);
        if ($to     = $request->to)     $query->whereDate('created_at','<=',$to);
        if ($method = $request->method) $query->where('payment_method',$method);
        if ($status = $request->status) $query->where('status',$status);

        $transactions = $query->latest()->paginate(10)->withQueryString();

        $stats = [
            'total_in'  => Transaction::success()->sum('amount'),
            'fee'       => Transaction::success()->sum('platform_fee'),
            'refund'    => Transaction::where('status','refunded')->sum('amount'),
            'net'       => Transaction::success()->sum('net_amount'),
        ];

        // Revenue chart data (last 30 days)
        $chartData = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = now()->subDays($i)->toDateString();
            $chartData[] = [
                'date'    => now()->subDays($i)->format('d M'),
                'total'   => Transaction::success()->whereDate('created_at',$date)->sum('amount'),
                'fee'     => Transaction::success()->whereDate('created_at',$date)->sum('platform_fee'),
            ];
        }

        return view('transactions.index', compact('transactions','stats','chartData'));
    }

    public function show(Transaction $transaction)
    {
        $transaction->load(['order.customer','order.worker.user','user','worker.user']);
        return response()->json($transaction);
    }

    public function confirm(Transaction $transaction)
    {
        $transaction->update(['status' => 'success', 'paid_at' => now()]);
        ActivityLog::log('transaction.confirm', "Transaksi {$transaction->transaction_number} dikonfirmasi manual", [], 'success');
        return response()->json(['success' => true]);
    }

    public function refund(Request $request, Transaction $transaction)
    {
        $request->validate(['reason' => 'required|string|max:500']);
        $transaction->update(['status' => 'refunded', 'refunded_at' => now(), 'refund_reason' => $request->reason]);
        ActivityLog::log('transaction.refund', "Refund diproses untuk {$transaction->transaction_number}", [], 'warning');
        return response()->json(['success' => true]);
    }

    public function exportCsv()
    {
        $transactions = Transaction::with(['order','user'])->latest()->get();
        $csv = "Trx ID,Order ID,Pengguna,Metode,Jumlah,Fee,Net,Status,Tanggal\n";
        foreach ($transactions as $t) {
            $csv .= implode(',', [
                $t->transaction_number, $t->order->order_number,
                "\"{$t->user->name}\"", $t->payment_method,
                $t->amount, $t->platform_fee, $t->net_amount,
                $t->status_label, $t->created_at->format('d/m/Y'),
            ]) . "\n";
        }
        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="transactions_' . now()->format('Ymd') . '.csv"',
        ]);
    }
}
