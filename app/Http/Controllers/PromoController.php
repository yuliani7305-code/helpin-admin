<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Promo;
use Illuminate\Http\Request;

class PromoController extends Controller
{
    public function index(Request $request)
    {
        $query = Promo::query();

        if ($search = $request->search) {
            $query->where('code','like',"%{$search}%")->orWhere('description','like',"%{$search}%");
        }
        if ($status = $request->status) {
            match($status) {
                'active'   => $query->where('is_active',true)->where('end_date','>=',now())->whereColumn('used_count','<','quota'),
                'inactive' => $query->where('is_active',false),
                'expired'  => $query->where('end_date','<',now()),
                default    => null,
            };
        }

        $promos = $query->latest()->paginate(10)->withQueryString();
        return view('promos.index', compact('promos'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code'            => 'required|string|max:20|unique:promos',
            'description'     => 'required|string|max:255',
            'discount_type'   => 'required|in:percentage,flat',
            'discount_value'  => 'required|numeric|min:0',
            'max_discount'    => 'nullable|numeric|min:0',
            'min_transaction' => 'required|numeric|min:0',
            'quota'           => 'required|integer|min:1',
            'start_date'      => 'required|date',
            'end_date'        => 'required|date|after:start_date',
            'is_active'       => 'boolean',
        ]);

        $data['code'] = strtoupper($data['code']);
        $promo = Promo::create($data);
        ActivityLog::log('promo.create', "Promo {$promo->code} dibuat", [], 'success');

        return response()->json(['success' => true, 'promo' => $promo]);
    }

    public function update(Request $request, Promo $promo)
    {
        $data = $request->validate([
            'code'            => 'required|string|max:20|unique:promos,code,' . $promo->id,
            'description'     => 'required|string|max:255',
            'discount_type'   => 'required|in:percentage,flat',
            'discount_value'  => 'required|numeric|min:0',
            'max_discount'    => 'nullable|numeric|min:0',
            'min_transaction' => 'required|numeric|min:0',
            'quota'           => 'required|integer|min:1',
            'start_date'      => 'required|date',
            'end_date'        => 'required|date|after:start_date',
            'is_active'       => 'boolean',
        ]);

        $promo->update($data);
        ActivityLog::log('promo.update', "Promo {$promo->code} diperbarui", [], 'info');

        return response()->json(['success' => true, 'promo' => $promo]);
    }

    public function destroy(Promo $promo)
    {
        ActivityLog::log('promo.delete', "Promo {$promo->code} dihapus", [], 'warning');
        $promo->delete();
        return response()->json(['success' => true]);
    }
}
