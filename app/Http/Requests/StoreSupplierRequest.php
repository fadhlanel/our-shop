<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:40',
            'address' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return ['name.required' => 'Nama sumber belanja wajib diisi.'];
    }
}
