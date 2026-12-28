<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePurchaseRequest;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseService;
use App\Support\Format;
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
            ->limit(10)
            ->get()
            ->map(fn (Purchase $p) => [
                'id' => $p->id,
                'invoice_number' => $p->invoice_number,
                'purchased_at' => $p->purchased_at?->format('Y-m-d'),
                'supplier_name' => $p->supplier?->name ?? '-',
                'total' => (float) $p->total,
                'items_count' => $p->items_count,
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

        $products = Product::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'unit', 'buy_price', 'stock'])
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'unit' => $p->unit,
                'buy_price' => (float) $p->buy_price,
                'stock' => $p->stock,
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
}
