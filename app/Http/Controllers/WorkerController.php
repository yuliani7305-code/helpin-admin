<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Worker;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;

class WorkerController extends Controller
{
    public function index(Request $request)
    {
        $query = Worker::with(['user','category','serviceCategories']);

        if ($search = $request->search) {
            $query->whereHas('user', fn($q) => $q->where('name','like',"%{$search}%")
                                                   ->orWhere('email','like',"%{$search}%"));
        }
        if ($cat = $request->category) {
            $query->where(function ($q) use ($cat) {
                $q->where('category_id', $cat)
                    ->orWhereHas('serviceCategories', fn ($skillQuery) => $skillQuery->where('service_categories.id', $cat));
            });
        }
        if ($status = $request->status)       $query->whereHas('user', fn($q) => $q->where('status',$status));
        if ($verify = $request->verification) $query->where('verification_status', $verify);

        $workers = $query->latest()->paginate(10)->withQueryString();
        $categories = ServiceCategory::where('is_active',true)->get();

        $stats = [
            'total'      => Worker::count(),
            'verified'   => Worker::where('verification_status','verified')->count(),
            'pending'    => Worker::where('verification_status','pending')->count(),
            'available'  => Worker::where('availability','available')->count(),
            'inactive'   => Worker::whereHas('user', fn($q) => $q->where('status','inactive'))->count(),
        ];

        return view('workers.index', compact('workers','categories','stats'));
    }

    public function show(Worker $worker)
    {
        $worker->load(['user', 'category', 'serviceCategories', 'orders.customer', 'reviews.reviewer', 'transactions']);

        return response()->json(['worker' => $worker]);
    }

    public function verify(Worker $worker)
    {
        $worker->update([
            'verification_status' => 'verified',
            'verified_at'         => now(),
            'rejection_reason'    => null,
        ]);

        ActivityLog::log('worker.verify', "Pekerja diverifikasi: {$worker->user->name}", ['worker_id'=>$worker->id], 'success');

        return response()->json(['success' => true]);
    }

    public function reject(Request $request, Worker $worker)
    {
        $request->validate(['reason' => 'required|string|max:500']);

        $worker->update([
            'verification_status' => 'rejected',
            'rejection_reason'    => $request->reason,
        ]);

        ActivityLog::log('worker.reject', "Pekerja ditolak: {$worker->user->name}", ['worker_id'=>$worker->id,'reason'=>$request->reason], 'warning');

        return response()->json(['success' => true]);
    }

    public function update(Request $request, Worker $worker)
    {
        $data = $request->validate([
            'bio'          => 'nullable|string|max:1000',
            'availability' => 'required|in:available,busy,offline',
            'category_id'  => 'required|exists:service_categories,id',
        ]);

        $worker->update($data);
        $worker->user->update($request->only(['name','phone','status']));

        ActivityLog::log('worker.update', "Data pekerja diperbarui: {$worker->user->name}", ['worker_id'=>$worker->id], 'info');

        return response()->json(['success' => true]);
    }

    public function export()
    {
        $workers = Worker::with(['user','category'])->get();

        $csv = "ID,Nama,Email,Kategori,Rating,Total Pesanan,Total Pendapatan,Status Verifikasi\n";
        foreach ($workers as $w) {
            $csv .= implode(',', [
                $w->id,
                "\"{$w->user->name}\"",
                $w->user->email,
                $w->category?->name ?? '-',
                $w->rating,
                $w->total_orders,
                $w->total_earnings,
                $w->verification_label,
            ]) . "\n";
        }

        return response($csv, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="workers_' . now()->format('Ymd') . '.csv"',
        ]);
    }
}
