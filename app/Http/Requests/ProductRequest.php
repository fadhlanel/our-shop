<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $product = $this->route('product');
        $productId = is_object($product) ? $product->id : $product;

        return [
            'name' => 'required|string|max:255',
            'sku' => ['required', 'string', 'max:60', Rule::unique('products', 'sku')->ignore($productId)],
            'barcode' => ['nullable', 'string', 'max:60', Rule::unique('products', 'barcode')->ignore($productId)],
            'category_id' => 'nullable|integer|exists:categories,id',
            'unit' => 'required|string|max:30',
            'buy_price' => 'required|numeric|min:0',
            'sell_price' => 'required|numeric|min:0',
            'stock' => $productId ? 'nullable|integer|min:0' : 'required|integer|min:0',
            'minimum_stock' => 'required|integer|min:0',
            'is_active' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama produk wajib diisi.',
            'sku.required' => 'SKU wajib diisi.',
            'sku.unique' => 'SKU sudah digunakan oleh produk lain.',
            'barcode.unique' => 'Barcode sudah digunakan oleh produk lain.',
            'unit.required' => 'Satuan wajib diisi.',
            'buy_price.required' => 'Harga modal wajib diisi.',
            'sell_price.required' => 'Harga jual wajib diisi.',
            'buy_price.min' => 'Harga modal tidak boleh negatif.',
            'sell_price.min' => 'Harga jual tidak boleh negatif.',
            'minimum_stock.required' => 'Minimum stok wajib diisi.',
            'stock.required' => 'Stok awal wajib diisi.',
            'stock.min' => 'Stok awal tidak boleh negatif.',
            'minimum_stock.min' => 'Minimum stok tidak boleh negatif.',
            'category_id.exists' => 'Kategori tidak ditemukan.',
        ];
    }
}
