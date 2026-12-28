<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function adjust(array $data, User $user): StockMovement
    {
        return DB::transaction(function () use ($data, $user) {
            $product = Product::whereKey($data['product_id'])->lockForUpdate()->firstOrFail();
            $type = $data['type'];
            $quantity = (int) $data['quantity'];
            $before = $product->stock;

            if (in_array($type, ['in', 'out'], true) && $quantity < 1) {
                throw ValidationException::withMessages(['quantity' => 'Jumlah harus minimal 1.']);
            }

            $delta = match ($type) {
                'in' => $quantity,
                'out' => -$quantity,
                'adjustment' => $quantity - $before,
            };

            $after = $before + $delta;

            if ($after < 0) {
                throw ValidationException::withMessages(['quantity' => "Stok {$product->name} tidak mencukupi. Sisa stok {$before} {$product->unit}."]);
            }

            if ($delta === 0) {
                throw ValidationException::withMessages(['quantity' => 'Stok baru sama dengan stok saat ini.']);
            }

            $product->update(['stock' => $after]);

            $movement = StockMovement::create([
                'product_id' => $product->id,
                'user_id' => $user->id,
                'type' => $type,
                'quantity' => $delta,
                'stock_after' => $after,
                'note' => $data['note'] ?? null,
            ]);

            $labels = ['in' => 'Stok Masuk', 'out' => 'Stok Keluar', 'adjustment' => 'Penyesuaian'];
            $signed = ($delta > 0 ? '+' : '') . $delta . ' ' . $product->unit;
            $this->activity->log(
                $user,
                'stock.'.$type,
                "mengubah stok {$product->name}",
                "Perubahan Stok • {$labels[$type]} {$signed}" . (!empty($data['note']) ? " ({$data['note']})" : ''),
                $product,
            );

            return $movement;
        });
    }
}
