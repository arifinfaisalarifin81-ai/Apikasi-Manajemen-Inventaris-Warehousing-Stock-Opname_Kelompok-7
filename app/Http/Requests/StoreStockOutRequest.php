<?php

namespace App\Http\Requests;

use App\Models\StockOut;
use Illuminate\Foundation\Http\FormRequest;

class StoreStockOutRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->can('create', StockOut::class); }

    public function rules(): array
    {
        return [
            'warehouse_id'     => [$this->user()->isStaff() ? 'nullable' : 'required', 'integer', 'exists:warehouses,id'],
            'destination'      => ['required', 'string', 'max:150'],
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'notes'            => ['nullable', 'string', 'max:500'],
            'items'            => ['required', 'array', 'min:1', 'max:100'],
            'items.*.item_id'  => ['required', 'integer', 'distinct', 'exists:items,id,is_active,1,deleted_at,NULL'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'destination.required' => 'Tujuan / keterangan pengeluaran wajib diisi.',
            'items.required'       => 'Minimal satu barang harus diisi.',
            'items.*.item_id.distinct' => 'Barang yang sama tidak boleh muncul dua kali.',
        ];
    }
}
