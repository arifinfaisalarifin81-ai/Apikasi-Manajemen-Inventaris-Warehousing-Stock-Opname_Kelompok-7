<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveOpnameRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->can('hitung opname'); }

    public function rules(): array
    {
        return [
            'action'          => ['nullable', 'in:save,submit'],
            'rows'            => ['required', 'array'],
            'rows.*.physical' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'rows.*.note'     => ['nullable', 'string', 'max:300'],
        ];
    }

    public function messages(): array
    {
        return ['rows.*.physical.integer' => 'Jumlah fisik harus berupa angka bulat.', 'rows.*.physical.min' => 'Jumlah fisik tidak boleh negatif.'];
    }
}
