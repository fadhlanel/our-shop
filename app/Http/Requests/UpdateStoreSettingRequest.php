<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStoreSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'address_contact' => 'nullable|string|max:500',
            'receipt_footer' => 'nullable|string|max:255',
            'logo' => 'nullable|image|max:2048',
            'qris' => 'nullable|image|max:2048',
        ];
    }

    public function messages(): array
    {
        return ['name.required' => 'Nama toko wajib diisi.'];
    }
}
