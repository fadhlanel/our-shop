<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'supplier_id' => 'nullable|integer|exists:suppliers,id',
            'supplier_name' => 'nullable|string|max:255',
            'purchased_at' => 'nullable|date',
            'note' => 'nullable|string|max:500',
            'discount' => 'nullable|numeric|min:0',
            'extra_cost' => 'nullable|numeric|min:0',
            'extra_cost_in_stock' => 'nullable|boolean',
            'receipt_path' => 'nullable|string|max:255',
            'source' => 'nullable|string|in:supplier,market,receipt,manual',

            'items' => 'required_without:product_id|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.product_unit_id' => 'nullable|integer|exists:product_units,id',
            'items.*.quantity' => 'required|numeric|gt:0',
            'items.*.buy_price' => 'nullable|numeric|min:0',
            'items.*.rack_count' => 'nullable|integer|min:0',
            'items.*.piece_count' => 'nullable|integer|min:1',

            // Legacy single-item payload.
            'product_id' => 'required_without:items|integer|exists:products,id',
            'product_unit_id' => 'nullable|integer|exists:product_units,id',
            'quantity' => 'required_without:items|numeric|gt:0',
        ];
    }

    public function messages(): array
    {
        return [
            'items.required_without' => 'Tambahkan minimal satu barang pembelian.',
            'items.min' => 'Tambahkan minimal satu barang pembelian.',
            'product_id.required_without' => 'Pilih produk yang dibeli.',
            'quantity.required_without' => 'Jumlah pembelian wajib diisi.',
            'quantity.gt' => 'Jumlah pembelian minimal 1.',
            'items.*.quantity.gt' => 'Jumlah pembelian minimal 1.',
            'items.*.piece_count.min' => 'Jumlah biji minimal 1.',
            'supplier_id.exists' => 'Supplier tidak ditemukan.',
        ];
    }
}
