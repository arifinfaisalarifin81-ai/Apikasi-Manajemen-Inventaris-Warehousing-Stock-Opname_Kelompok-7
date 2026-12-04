<?php

namespace App\Http\Requests;

use App\Models\StockTransfer;
use Illuminate\Foundation\Http\FormRequest;

class StoreTransferRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->can('create', StockTransfer::class); }

    public function rules(): array
    {
        return [
            'from_warehouse_id' => [$this->user()->isStaff() ? 'nullable' : 'required', 'integer', 'exists:warehouses,id'],
            'to_warehouse_id'   => ['required', 'integer', 'exists:warehouses,id'],
            'transfer_date'     => ['required', 'date', 'before_or_equal:today'],
            'notes'             => ['nullable', 'string', 'max:500'],
            'items'             => ['required', 'array', 'min:1', 'max:100'],
            'items.*.item_id'   => ['required', 'integer', 'distinct', 'exists:items,id,is_active,1,deleted_at,NULL'],
            'items.*.quantity'  => ['required', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'to_warehouse_id.required' => 'Gudang tujuan wajib dipilih.',
            'items.required'           => 'Minimal satu barang harus ditransfer.',
        ];
    }
}
