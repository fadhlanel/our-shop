<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseRequest;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseService;
use App\Services\ReceiptScanner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PurchaseController extends Controller
{
    public function index(Request $request, PurchaseService $service): Response
    {
        $purchases = Purchase::with(['supplier:id,name', 'user:id,name'])
            ->withCount('items')
            ->latest('purchased_at')
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (Purchase $p) => [
                'id' => $p->id,
                'invoice_number' => $p->invoice_number,
                'purchased_at' => $p->purchased_at?->format('Y-m-d'),
                'supplier_name' => $p->supplier?->name ?? $p->supplier_name ?? ($p->source === 'market' ? 'Pasar' : 'Beli langsung'),
                'subtotal' => (float) $p->subtotal,
                'discount' => (float) $p->discount,
                'extra_cost' => (float) $p->extra_cost,
                'total' => (float) $p->total,
                'items_count' => $p->items_count,
                'source' => $p->source,
                'source_label' => match ($p->source) {
                    'supplier' => 'Supplier',
                    'market' => 'Pasar',
                    'receipt' => 'Scan Struk',
                    'manual' => 'Manual',
                    default => ucfirst((string) $p->source),
                },
                'note' => $p->note,
                'has_receipt' => (bool) $p->receipt_path,
                'receipt_url' => $p->receipt_path ? route('purchases.receipt', $p) : null,
                'status' => 'Stok Diperbarui',
            ]);

        $suppliers = Supplier::withCount('purchases')
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'address'])
            ->map(fn (Supplier $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'phone' => $s->phone,
                'address' => $s->address,
                'purchases_count' => $s->purchases_count,
            ]);

        $products = Product::with('units')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'unit' => $p->unit,
                'stock' => $p->stock,
                'stock_mode' => $p->stock_mode ?? 'unit',
                'buy_price' => (float) $p->buy_price,
                'avg_cost' => (float) $p->avg_cost,
                'units' => $p->units->map(fn ($u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'conversion_factor' => (float) $u->conversion_factor,
                    'buy_price' => $u->buy_price !== null ? (float) $u->buy_price : null,
                    'sell_price' => (float) $u->sell_price,
                    'is_base' => $u->is_base,
                ])->values(),
            ]);

        return Inertia::render('Purchases/Index', [
            'suppliers' => $suppliers,
            'products' => $products,
            'purchases' => $purchases,
            'nextPurchaseNumber' => $service->nextInvoiceNumber(),
        ]);
    }

    public function store(StorePurchaseRequest $request, PurchaseService $service): RedirectResponse
    {
        $purchase = $service->create($request->validated(), $request->user());

        return back()->with('success', "Pembelian {$purchase->invoice_number} berhasil dicatat. Stok produk sudah diperbarui.");
    }

    public function scan(Request $request, ReceiptScanner $scanner): JsonResponse
    {
        $request->validate([
            'receipt' => 'required|file|mimes:jpg,jpeg,png,webp|max:8192',
        ], [
            'receipt.required' => 'Pilih foto struk terlebih dahulu.',
            'receipt.mimes' => 'Format struk harus JPG, PNG, atau WEBP.',
            'receipt.max' => 'Ukuran foto struk maksimal 8 MB.',
        ]);

        $file = $request->file('receipt');
        $dir = storage_path('app/receipts/scans');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = 'scan-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(3)).'.'.strtolower($file->extension() ?: 'jpg');
        $file->move($dir, $name);
        $relative = 'receipts/scans/'.$name;

        $result = $scanner->scan(storage_path('app/'.$relative));
        $products = Product::with('units')->orderBy('name')->get();

        $items = collect($result['items'])->map(function ($item) use ($products, $scanner) {
            $match = $scanner->matchProduct($item['name'], $products);

            return [
                'name' => $item['name'],
                'quantity' => $item['qty'],
                'unit' => $item['unit'] ?? null,
                'unit_price' => $item['unitPrice'],
                'subtotal' => $item['subtotal'],
                'product_id' => $match['id'] ?? null,
                'product_name' => $match['name'] ?? null,
                'raw' => $item['raw'] ?? '',
            ];
        })->values();

        return response()->json([
            'receipt_path' => $relative,
            'text' => $result['text'],
            'items' => $items,
            'message' => $items->isEmpty()
                ? 'Teks struk tidak terbaca. Coba foto lebih terang dan lurus, atau input manual.'
                : null,
        ]);
    }

    public function receipt(Purchase $purchase)
    {
        $path = ltrim((string) $purchase->receipt_path, '/');
        if (!$path || !str_starts_with($path, 'receipts/') || str_contains($path, '..') || !file_exists(storage_path('app/'.$path))) {
            abort(404);
        }

        return response()->file(storage_path('app/'.$path));
    }
}
