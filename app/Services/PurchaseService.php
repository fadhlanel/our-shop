<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function nextInvoiceNumber(?Carbon $date = null): string
    {
        $prefix = 'PO-'.($date ?? Carbon::today())->format('Ymd').'-';
        $last = Purchase::where('invoice_number', 'like', $prefix.'%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');
        $sequence = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);
    }

    public function create(array $data, User $user): Purchase
    {
        return DB::transaction(function () use ($data, $user) {
            $rawItems = $data['items'] ?? null;
            if (!$rawItems && !empty($data['product_id'])) {
                $rawItems = [[
                    'product_id' => $data['product_id'],
                    'quantity' => $data['quantity'] ?? 1,
                    'buy_price' => $data['buy_price'] ?? null,
                    'product_unit_id' => $data['product_unit_id'] ?? null,
                ]];
            }
            if (!$rawItems) {
                throw ValidationException::withMessages(['items' => 'Tambahkan minimal satu barang pembelian.']);
            }

            $productIds = collect($rawItems)->pluck('product_id')->filter()->unique()->values();
            $products = Product::with('units')->whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');
            $supplier = !empty($data['supplier_id']) ? Supplier::find($data['supplier_id']) : null;

            $lines = [];
            $subtotal = 0;
            foreach ($rawItems as $index => $row) {
                $product = $products->get($row['product_id'] ?? null);
                if (!$product) {
                    throw ValidationException::withMessages(["items.{$index}.product_id" => 'Produk pembelian tidak ditemukan.']);
                }
                $quantity = (float) ($row['quantity'] ?? 0);
                if ($quantity <= 0) {
                    throw ValidationException::withMessages(["items.{$index}.quantity" => "Jumlah {$product->name} minimal 1."]);
                }
                if (!$product->isWeightBased() && abs($quantity - round($quantity)) > 0.0001) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => "Jumlah {$product->name} harus bilangan bulat.",
                    ]);
                }

                $unit = $this->resolveUnit($product, $row['product_unit_id'] ?? null);
                $conversion = max((float) $unit['conversion_factor'], 0.0001);
                $baseQuantity = (int) round($quantity * $conversion);
                if ($baseQuantity < 1) {
                    throw ValidationException::withMessages([
                        "items.{$index}.quantity" => "Jumlah {$product->name} terlalu kecil.",
                    ]);
                }
                $buyPrice = array_key_exists('buy_price', $row) && $row['buy_price'] !== null && $row['buy_price'] !== ''
                    ? (float) $row['buy_price']
                    : (float) ($unit['buy_price'] ?? ((float) $product->buy_price * $conversion));
                if ($buyPrice < 0) {
                    throw ValidationException::withMessages(["items.{$index}.buy_price" => 'Harga beli tidak boleh negatif.']);
                }

                $pieceCount = isset($row['piece_count']) && $row['piece_count'] !== '' ? (int) $row['piece_count'] : null;
                if ($pieceCount !== null && $pieceCount < 1) {
                    $pieceCount = null;
                }
                $rackCount = isset($row['rack_count']) && $row['rack_count'] !== '' ? (int) $row['rack_count'] : null;
                if ($rackCount !== null && $rackCount < 0) {
                    $rackCount = null;
                }
                $avgPieceWeight = ($pieceCount && $product->isWeightBased())
                    ? round($baseQuantity / $pieceCount, 2)
                    : null;

                $lineSubtotal = round($buyPrice * $quantity, 2);
                $subtotal += $lineSubtotal;
                $lines[] = [
                    'product' => $product,
                    'unit_id' => $unit['id'],
                    'unit_name' => $unit['name'],
                    'conversion_factor' => $conversion,
                    'base_quantity' => $baseQuantity,
                    'quantity' => $quantity,
                    'buy_price' => $buyPrice,
                    'subtotal' => $lineSubtotal,
                    'rack_count' => $rackCount,
                    'piece_count' => $pieceCount,
                    'avg_piece_weight' => $avgPieceWeight,
                ];
            }

            $discount = min(max((float) ($data['discount'] ?? 0), 0), $subtotal);
            $extraCost = max((float) ($data['extra_cost'] ?? 0), 0);
            $extraInStock = (bool) ($data['extra_cost_in_stock'] ?? false);
            $total = round($subtotal - $discount + $extraCost, 2);
            $purchasedAt = !empty($data['purchased_at']) ? Carbon::parse($data['purchased_at']) : Carbon::today();
            $invoice = $this->nextInvoiceNumber($purchasedAt);
            $source = $data['source'] ?? ($supplier ? 'supplier' : 'market');
            $receiptPath = $this->validReceiptPath($data['receipt_path'] ?? null);

            $purchase = Purchase::create([
                'supplier_id' => $supplier?->id,
                'supplier_name' => $data['supplier_name'] ?? $supplier?->name,
                'user_id' => $user->id,
                'invoice_number' => $invoice,
                'purchased_at' => $purchasedAt->toDateString(),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'extra_cost' => $extraCost,
                'extra_cost_in_stock' => $extraInStock,
                'total' => $total,
                'source' => $source,
                'note' => filled($data['note'] ?? null) ? trim((string) $data['note']) : null,
                'receipt_path' => $receiptPath,
            ]);

            $allocDiscount = $subtotal > 0 ? $discount / $subtotal : 0;
            $allocExtra = ($extraInStock && $subtotal > 0) ? $extraCost / $subtotal : 0;

            foreach ($lines as $line) {
                $product = $line['product'];
                $lineNet = $line['subtotal'] * (1 - $allocDiscount) + ($line['subtotal'] * $allocExtra);
                $unitCostPerBase = $line['base_quantity'] > 0 ? $lineNet / $line['base_quantity'] : 0;

                $purchase->items()->create([
                    'product_id' => $product->id,
                    'product_unit_id' => $line['unit_id'],
                    'unit_name' => $line['unit_name'],
                    'quantity' => $line['quantity'],
                    'conversion_factor' => $line['conversion_factor'],
                    'base_quantity' => $line['base_quantity'],
                    'rack_count' => $line['rack_count'],
                    'piece_count' => $line['piece_count'],
                    'avg_piece_weight' => $line['avg_piece_weight'],
                    'buy_price' => $line['buy_price'],
                    'subtotal' => $line['subtotal'],
                ]);

                $oldStock = (int) $product->stock;
                $oldAvg = (float) $product->avg_cost > 0 ? (float) $product->avg_cost : (float) $product->buy_price;
                $newStock = $oldStock + $line['base_quantity'];
                $newAvg = $newStock > 0
                    ? (($oldStock * $oldAvg) + ($line['base_quantity'] * $unitCostPerBase)) / $newStock
                    : $unitCostPerBase;

                $update = [
                    'stock' => $newStock,
                    'avg_cost' => round($newAvg, 2),
                    'buy_price' => round($newAvg, 2),
                ];
                if ($line['avg_piece_weight'] !== null) {
                    $update['weight_per_piece'] = $line['avg_piece_weight'];
                }
                $product->update($update);
                DB::table('product_units')->where('product_id', $product->id)->where('is_base', true)
                    ->update(['buy_price' => round($newAvg, 2)]);
                if ($line['avg_piece_weight'] !== null) {
                    DB::table('product_units')->where('product_id', $product->id)
                        ->whereIn('name', ['biji', 'butir'])
                        ->update(['conversion_factor' => $line['avg_piece_weight']]);
                }
                $product->refresh();

                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $user->id,
                    'type' => 'purchase',
                    'quantity' => $line['base_quantity'],
                    'stock_after' => $product->stock,
                    'reference_type' => Purchase::class,
                    'reference_id' => $purchase->id,
                    'note' => "Pembelian {$invoice}",
                ]);
            }

            if ($extraCost > 0 && !$extraInStock) {
                Expense::create([
                    'user_id' => $user->id,
                    'category' => 'Operasional',
                    'description' => "Ongkos pembelian {$invoice}".(filled($data['note'] ?? null) ? ' - '.trim((string) $data['note']) : ''),
                    'amount' => $extraCost,
                    'spent_at' => $purchasedAt->toDateString(),
                ]);
            }

            $itemCount = count($lines);
            $this->activity->log(
                $user,
                'purchase.created',
                "mencatat pembelian {$invoice}",
                "Pembelian • {$itemCount} barang • Total Rp ".number_format($total, 0, ',', '.'),
                $purchase,
            );

            return $purchase->load('items');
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
                'buy_price' => $unit->buy_price !== null ? (float) $unit->buy_price : null,
            ];
        }

        $unit = $product->units->firstWhere('is_base', true) ?? $product->units->first();

        return [
            'id' => $unit?->id,
            'name' => $unit?->name ?? $product->unit,
            'conversion_factor' => $unit ? (float) $unit->conversion_factor : 1.0,
            'buy_price' => $unit?->buy_price !== null ? (float) $unit->buy_price : null,
        ];
    }

    private function validReceiptPath(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        $path = ltrim($path, '/');
        if (!str_starts_with($path, 'receipts/') || str_contains($path, '..')) {
            return null;
        }

        return file_exists(storage_path('app/'.$path)) ? $path : null;
    }
}
