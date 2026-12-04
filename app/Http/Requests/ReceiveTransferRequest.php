<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReceiveTransferRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->can('terima transfer'); }

    public function rules(): array
    {
        return [
            'received'      => ['required', 'array'],
            'received.*'    => ['required', 'integer', 'min:0', 'max:1000000'],
            'receive_notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
