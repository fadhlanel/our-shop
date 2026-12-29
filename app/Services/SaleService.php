<?php

namespace App\Services;

use App\Models\Debt;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function nextInvoiceNumber(?Carbon $date = null): string
    {
        $prefix = 'TRX-' . ($date ?? Carbon::today())->format('Ymd') . '-';
        $last = Sale::where('invoice_number', 'like', $prefix.'%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');
        $sequence = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);
    }

    public function create(array $data, int $userId): Sale
    {
        return DB::transaction(function () use ($data, $userId) {
            $rawItems = collect($data['items'])->values();
            $productIds = $rawItems->pluck('product_id')->unique()->values();
            $products = Product::with('units')->whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');

            $required = [];
            $prepared = [];
            $subtotal = 0;
            foreach ($rawItems as $index => $row) {
                $product = $products->get($row['product_id']);
                if (!$product || !$product->is_active) {
                    throw ValidationException::withMessages(['items' => 'Produk pada keranjang tidak ditemukan atau nonaktif.']);
                }
                $quantity = (float) ($row['quantity'] ?? 0);
                if ($quantity <= 0) {
                    throw ValidationException::withMessages(['items' => "Jumlah {$product->name} minimal 1."]);
                }
                if (!$product->isWeightBased() && abs($quantity - round($quantity)) > 0.0001) {
                    throw ValidationException::withMessages(['items' => "Jumlah {$product->name} harus bilangan bulat."]);
                }

                $unit = $this->resolveUnit($product, $row['product_unit_id'] ?? null);
                $conversion = max((float) $unit['conversion_factor'], 0.0001);
                $baseQuantity = (int) round($quantity * $conversion);
                if ($baseQuantity < 1) {
                    throw ValidationException::withMessages(['items' => "Jumlah {$product->name} terlalu kecil."]);
                }
                $unitPrice = (float) $unit['sell_price'];
                $line = round($unitPrice * $quantity, 2);
                $subtotal += $line;
                $required[$product->id] = ($required[$product->id] ?? 0) + $baseQuantity;
                $prepared[] = [
                    'product' => $product,
                    'product_unit_id' => $unit['id'],
                    'unit_name' => $unit['name'],
                    'conversion_factor' => $conversion,
                    'base_quantity' => $baseQuantity,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'cost_price' => (float) $product->avg_cost > 0 ? (float) $product->avg_cost : (float) $product->buy_price,
                    'subtotal' => $line,
                ];
            }

            foreach ($required as $productId => $baseQty) {
                $product = $products->get($productId);
                if ($product->stock < $baseQty) {
                    $baseName = $product->baseUnit()?->name ?? $product->unit;
                    throw ValidationException::withMessages([
                        'items' => "Stok {$product->name} tidak mencukupi. Tersedia {$product->stock} {$baseName}, dibutuhkan {$baseQty} {$baseName}.",
                    ]);
                }
            }

            $discount = min(max((float) ($data['discount'] ?? 0), 0), $subtotal);
            $total = round($subtotal - $discount, 2);
            $paid = (float) $data['paid'];
            $method = $data['payment_method'] ?? 'cash';

            if ($method !== 'debt' && $paid < $total) {
                throw ValidationException::withMessages(['paid' => 'Nominal pembayaran kurang.']);
            }
            if ($method === 'debt') {
                $paid = min($paid, $total);
            }

            $invoice = $this->nextInvoiceNumber();

            $sale = Sale::create([
                'user_id' => $userId,
                'invoice_number' => $invoice,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'paid' => $paid,
                'change' => $method === 'debt' ? 0 : round($paid - $total, 2),
                'payment_method' => $method,
            ]);

            if ($method === 'debt') {
                Debt::create([
                    'sale_id' => $sale->id,
                    'customer_name' => $data['customer_name'],
                    'total_amount' => $total,
                    'remaining_amount' => round($total - $paid, 2),
                    'status' => ($total - $paid) <= 0 ? 'paid' : 'unpaid',
                    'due_date' => $data['due_date'] ?? null,
                ]);
            }

            foreach ($prepared as $item) {
                $product = $item['product'];
                $sale->items()->create([
                    'product_id' => $product->id,
                    'product_unit_id' => $item['product_unit_id'],
                    'product_name' => $product->name,
                    'unit_name' => $item['unit_name'],
                    'quantity' => $item['quantity'],
                    'conversion_factor' => $item['conversion_factor'],
                    'base_quantity' => $item['base_quantity'],
                    'unit_price' => $item['unit_price'],
                    'cost_price' => $item['cost_price'],
                    'subtotal' => $item['subtotal'],
                ]);

                $product->decrement('stock', $item['base_quantity']);
                $product->refresh();
                DB::table('stock_movements')->insert([
                    'product_id' => $product->id,
                    'user_id' => $userId,
                    'type' => 'sale',
                    'quantity' => -$item['base_quantity'],
                    'stock_after' => $product->stock,
                    'reference_type' => Sale::class,
                    'reference_id' => $sale->id,
                    'note' => "Penjualan {$invoice}",
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $user = User::find($userId);
            $methodLabel = match ($method) {
                'qris' => 'QRIS',
                'transfer' => 'Transfer',
                'debt' => 'Hutang',
                default => 'Tunai',
            };
            $totalLabel = 'Rp ' . number_format((float) $total, 0, ',', '.');
            $this->activity->log(
                $user,
                'sale.completed',
                "menyelesaikan transaksi {$invoice}",
                "Aktivitas Transaksi • Total {$totalLabel} ({$methodLabel})",
                $sale,
            );

            return $sale->load('items', 'user');
        });
    }

    private function resolveUnit(Product $product, mixed $unitId): array
    {
        if ($unitId !== null && $unitId !== '') {
            $unit = $product->units->firstWhere('id', (int) $unitId);
            if (!$unit) {
                throw ValidationException::withMessages(['items' => "Satuan tidak sesuai untuk produk {$product->name}."]);
            }

            return [
                'id' => $unit->id,
                'name' => $unit->name,
                'conversion_factor' => (float) $unit->conversion_factor,
                'sell_price' => (float) $unit->sell_price,
            ];
        }

        $unit = $product->units->firstWhere('is_base', true) ?? $product->units->first();

        return [
            'id' => $unit?->id,
            'name' => $unit?->name ?? $product->unit,
            'conversion_factor' => $unit ? (float) $unit->conversion_factor : 1.0,
            'sell_price' => $unit ? (float) $unit->sell_price : (float) $product->sell_price,
        ];
    }
}
