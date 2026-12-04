<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Form Request untuk CRUD master data (config/wms.php).
 * Aturan dibangun dari definisi field; hak "manage" diperiksa di authorize().
 */
class MasterRequest extends FormRequest
{
    public function config(): array
    {
        $c = config('wms.master.'.$this->route('resource'));
        abort_unless($c, 404);
        return $c;
    }

    public function authorize(): bool
    {
        return in_array($this->user()->roleSlug(), $this->config()['manage'], true);
    }

    public function rules(): array
    {
        $isNew = $this->isMethod('POST');
        $id = $isNew ? 'NULL' : (string) $this->route('id');
        $rules = [];
        foreach ($this->config()['fields'] as $f) {
            $n = $f['name'];
            $rules[$n] = match ($f['type']) {
                'password' => [$isNew ? 'required' : 'nullable', 'string', 'confirmed', Password::min(8)->letters()->mixedCase()->numbers()],
                'checkbox' => ['sometimes', 'boolean'],
                default    => str_replace('{id}', $id, $f['rules']),
            };
        }
        return $rules;
    }

    public function messages(): array
    {
        return [
            'required'  => ':attribute wajib diisi.',
            'unique'    => ':attribute sudah digunakan.',
            'confirmed' => 'Konfirmasi :attribute tidak cocok.',
            'exists'    => ':attribute tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return collect($this->config()['fields'])->mapWithKeys(fn ($f) => [$f['name'] => strtolower($f['label'])])->all();
    }
}
