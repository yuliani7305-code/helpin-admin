<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'category_id'    => 'required|exists:service_categories,id',
            'description'    => 'required|string|min:10|max:1000',
            'location'       => 'required|string|max:500',
            'payment_method' => 'required|in:cash,wallet,gopay,ovo,dana,qris,bca,mandiri,shopeepay',
            'scheduled_at'   => 'nullable|date|after:now',
            'notes'          => 'nullable|string|max:500',
            'promo_code'     => 'nullable|string|max:20',
            'total_amount'   => 'required|numeric|min:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required'    => 'Kategori layanan wajib dipilih.',
            'category_id.exists'      => 'Kategori tidak valid.',
            'description.required'    => 'Deskripsi pesanan wajib diisi.',
            'description.min'         => 'Deskripsi minimal 10 karakter.',
            'location.required'       => 'Lokasi wajib diisi.',
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            'payment_method.in'       => 'Metode pembayaran tidak valid.',
            'total_amount.required'   => 'Total harga wajib diisi.',
            'total_amount.min'        => 'Total harga minimal Rp 1.000.',
        ];
    }
}
