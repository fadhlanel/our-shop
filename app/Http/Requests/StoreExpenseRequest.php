<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'spent_at' => 'required|date',
            'category' => 'required|string|in:Kemasan,Utilitas,Operasional,Gaji,Lainnya',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:1',
        ];
    }

    public function messages(): array
    {
        return [
            'spent_at.required' => 'Tanggal pengeluaran wajib diisi.',
            'description.required' => 'Keterangan pengeluaran wajib diisi.',
            'amount.required' => 'Nominal pengeluaran wajib diisi.',
            'amount.min' => 'Nominal pengeluaran harus lebih dari 0.',
        ];
    }
}
