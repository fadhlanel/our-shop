<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function nextInvoiceNumber(?Carbon $date = null): string
    {
        $prefix = 'PO-' . ($date ?? Carbon::today())->format('Ymd') . '-';
        $last = Purchase::where('invoice_number', 'like', $prefix.'%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');
        $sequence = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 2, '0', STR_PAD_LEFT);
    }

    public function create(array $data, User $user): Purchase
    {
        return DB::transaction(function () use ($data, $user) {
            $product = Product::whereKey($data['product_id'])->lockForUpdate()->firstOrFail();
            $supplier = Supplier::findOrFail($data['supplier_id']);
            $quantity = (int) $data['quantity'];
            $buyPrice = (float) $product->buy_price;
            $total = round($buyPrice * $quantity, 2);
            $invoice = $this->nextInvoiceNumber();

            $purchase = Purchase::create([
                'supplier_id' => $supplier->id,
                'user_id' => $user->id,
                'invoice_number' => $invoice,
                'purchased_at' => Carbon::today(),
                'total' => $total,
            ]);

            $purchase->items()->create([
                'product_id' => $product->id,
                'quantity' => $quantity,
                'buy_price' => $buyPrice,
                'subtotal' => $total,
            ]);

            $product->increment('stock', $quantity);
            $product->refresh();

            StockMovement::create([
                'product_id' => $product->id,
                'user_id' => $user->id,
                'type' => 'purchase',
                'quantity' => $quantity,
                'stock_after' => $product->stock,
                'reference_type' => Purchase::class,
                'reference_id' => $purchase->id,
                'note' => "Pembelian {$invoice}",
            ]);

            $this->activity->log(
                $user,
                'purchase.created',
                "mencatat pembelian {$invoice}",
                "Pembelian • {$quantity} {$product->unit} {$product->name} dari {$supplier->name}",
                $purchase,
            );

            return $purchase->load('items');
        });
    }
}
