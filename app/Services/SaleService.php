<?php
namespace App\Services;
use App\Models\Sale;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class SaleService
{
    public function create(array $data, int $userId): Sale
    {
        return DB::transaction(function () use ($data, $userId) {
            $items = collect($data['items'])->groupBy('product_id')->map(fn ($rows) => $rows->sum('quantity'));
            $products = Product::whereIn('id', $items->keys())->lockForUpdate()->get()->keyBy('id');
            $subtotal = 0; $saleItems = [];
            foreach ($items as $productId => $quantity) {
                $product = $products->get($productId);
                if (!$product || !$product->is_active || $product->stock < $quantity) throw ValidationException::withMessages(['items' => "Stok {$product?->name} tidak mencukupi."]);
                $line = $product->sell_price * $quantity; $subtotal += $line;
                $saleItems[] = ['product_id'=>$product->id,'product_name'=>$product->name,'quantity'=>$quantity,'unit_price'=>$product->sell_price,'subtotal'=>$line];
            }
            $discount = min((float) ($data['discount'] ?? 0), $subtotal); $total = $subtotal - $discount; $paid = (float) $data['paid'];
            if ($paid < $total) throw ValidationException::withMessages(['paid'=>'Nominal pembayaran kurang.']);
            $sale = Sale::create(['user_id'=>$userId,'invoice_number'=>'S'.now()->format('YmdHis').random_int(10,99),'subtotal'=>$subtotal,'discount'=>$discount,'total'=>$total,'paid'=>$paid,'change'=>$paid-$total,'payment_method'=>$data['payment_method'] ?? 'cash']);
            foreach ($saleItems as $item) { $sale->items()->create($item); $product = $products[$item['product_id']]; $product->decrement('stock', $item['quantity']); DB::table('stock_movements')->insert(['product_id'=>$product->id,'user_id'=>$userId,'type'=>'sale','quantity'=>-$item['quantity'],'stock_after'=>$product->fresh()->stock,'reference_type'=>Sale::class,'reference_id'=>$sale->id,'created_at'=>now(),'updated_at'=>now()]); }
            return $sale->load('items');
        });
    }
}
