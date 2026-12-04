<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Dipakai untuk keputusan Kepala Gudang (setujui/tolak) & pembatalan: catatan/alasan. */
class ReviewRequest extends FormRequest
{
    public function authorize(): bool { return $this->user() !== null; }

    public function rules(): array
    {
        return [
            'decision'     => ['sometimes', 'in:approve,reject'],
            'notes'        => ['nullable', 'string', 'max:500'],
            'review_notes' => ['nullable', 'string', 'max:500'],
            'reason'       => ['nullable', 'string', 'min:5', 'max:300'],
        ];
    }
}
