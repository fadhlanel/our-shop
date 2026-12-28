<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Debt;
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
            $items = collect($data['items'])->groupBy('product_id')->map(fn ($rows) => $rows->sum('quantity'));
            $products = Product::whereIn('id', $items->keys())->lockForUpdate()->get()->keyBy('id');
            $subtotal = 0;
            $saleItems = [];

            foreach ($items as $productId => $quantity) {
                $product = $products->get($productId);
                if (!$product || !$product->is_active || $product->stock < $quantity) {
                    throw ValidationException::withMessages(['items' => "Stok {$product?->name} tidak mencukupi."]);
                }
                $line = (float) $product->sell_price * $quantity;
                $subtotal += $line;
                $saleItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $quantity,
                    'unit_price' => $product->sell_price,
                    'subtotal' => $line,
                ];
            }

            $discount = min(max((float) ($data['discount'] ?? 0), 0), $subtotal);
            $total = $subtotal - $discount;
            $paid = (float) $data['paid'];
            $method = $data['payment_method'] ?? 'cash';

            if ($method !== 'debt' && $paid < $total) {
                throw ValidationException::withMessages(['paid' => 'Nominal pembayaran kurang.']);
            }
            if ($method === 'debt') {
                $paid = min($paid, $total); // paid can be partial or 0
            }

            $invoice = $this->nextInvoiceNumber();
            $method = $data['payment_method'] ?? 'cash';

            $sale = Sale::create([
                'user_id' => $userId,
                'invoice_number' => $invoice,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'paid' => $paid,
                'change' => $method === 'debt' ? 0 : ($paid - $total),
                'payment_method' => $method,
            ]);

            if ($method === 'debt') {
                Debt::create([
                    'sale_id' => $sale->id,
                    'customer_name' => $data['customer_name'],
                    'total_amount' => $total,
                    'remaining_amount' => $total - $paid,
                    'status' => ($total - $paid) <= 0 ? 'paid' : 'unpaid',
                    'due_date' => $data['due_date'] ?? null,
                ]);
            }

            foreach ($saleItems as $item) {
                $sale->items()->create($item);
                $product = $products[$item['product_id']];
                $product->decrement('stock', $item['quantity']);
                $product->refresh();
                DB::table('stock_movements')->insert([
                    'product_id' => $product->id,
                    'user_id' => $userId,
                    'type' => 'sale',
                    'quantity' => -$item['quantity'],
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
}
