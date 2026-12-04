<?php

namespace App\Http\Requests;

use App\Models\StockIn;
use Illuminate\Foundation\Http\FormRequest;

class StoreStockInRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->can('create', StockIn::class); }

    public function rules(): array
    {
        return [
            'warehouse_id'        => [$this->user()->isStaff() ? 'nullable' : 'required', 'integer', 'exists:warehouses,id'],
            'supplier_id'         => ['nullable', 'integer', 'exists:suppliers,id'],
            'transaction_date'    => ['required', 'date', 'before_or_equal:today'],
            'notes'               => ['nullable', 'string', 'max:500'],
            'items'               => ['required', 'array', 'min:1', 'max:100'],
            'items.*.item_id'     => ['required', 'integer', 'distinct', 'exists:items,id,is_active,1,deleted_at,NULL'],
            'items.*.quantity'    => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.location_id' => ['nullable', 'integer', 'exists:warehouse_locations,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'warehouse_id.required'     => 'Gudang tujuan wajib dipilih.',
            'transaction_date.required' => 'Tanggal transaksi wajib diisi.',
            'transaction_date.before_or_equal' => 'Tanggal tidak boleh melebihi hari ini.',
            'items.required'            => 'Minimal satu barang harus diisi.',
            'items.*.item_id.required'  => 'Barang pada setiap baris wajib dipilih.',
            'items.*.item_id.distinct'  => 'Barang yang sama tidak boleh muncul dua kali.',
            'items.*.quantity.min'      => 'Jumlah minimal 1.',
        ];
    }
}
