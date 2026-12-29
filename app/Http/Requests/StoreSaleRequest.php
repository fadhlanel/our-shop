<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.product_unit_id' => 'nullable|integer|exists:product_units,id',
            'items.*.quantity' => 'required|numeric|gt:0',
            'paid' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string|in:cash,qris,transfer,debt',
            'customer_name' => 'required_if:payment_method,debt|nullable|string|max:255',
            'due_date' => 'nullable|date|after_or_equal:today',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Keranjang masih kosong.',
            'items.min' => 'Keranjang masih kosong.',
            'items.*.quantity.gt' => 'Jumlah item minimal 1.',
        ];
    }
}
