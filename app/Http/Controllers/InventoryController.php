<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockMovementRequest;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $query = Product::where('is_active', true);
        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('sku', 'like', $term)->orWhere('barcode', 'like', $term));
        }

        $products = $query->orderBy('stock')->orderBy('name')
            ->paginate(8)
            ->withQueryString()
            ->through(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'unit' => $p->unit,
                'stock' => $p->stock,
                'minimum_stock' => $p->minimum_stock,
                'status' => Format::stockStatus($p->stock, $p->minimum_stock),
            ]);

        $movements = StockMovement::with(['product:id,name,unit,sku', 'user:id,name'])
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (StockMovement $m) => [
                'id' => $m->id,
                'product_name' => $m->product?->name ?? '-',
                'product_sku' => $m->product?->sku ?? '-',
                'unit' => $m->product?->unit ?? 'pcs',
                'type' => $m->type,
                'type_label' => match ($m->type) {
                    'in' => 'Stok Masuk',
                    'out' => 'Stok Keluar',
                    'adjustment' => 'Penyesuaian',
                    'sale' => 'Penjualan',
                    'purchase' => 'Pembelian',
                    default => ucfirst($m->type),
                },
                'quantity' => (int) $m->quantity,
                'stock_after' => $m->stock_after,
                'note' => $m->note,
                'user_name' => $m->user?->name ?? 'Sistem',
                'created_at' => $m->created_at?->toIso8601String(),
            ]);

        $lowStock = Product::where('is_active', true)
            ->whereColumn('stock', '<=', 'minimum_stock')
            ->orderBy('stock')
            ->orderBy('name')
            ->get(['id', 'name', 'stock', 'minimum_stock', 'unit']);

        $allProducts = Product::orderBy('name')->get(['id', 'name', 'sku', 'unit', 'stock', 'minimum_stock']);

        return Inertia::render('Inventory/Index', [
            'products' => $products,
            'movements' => $movements,
            'filters' => ['search' => $search],
            'lowStock' => [
                'count' => $lowStock->count(),
                'out_of_stock' => $lowStock->where('stock', 0)->count(),
                'items' => $lowStock->map(fn (Product $p) => [
                    'id' => $p->id,
                    'name' => $p->name,
                    'stock' => $p->stock,
                    'minimum_stock' => $p->minimum_stock,
                    'unit' => $p->unit,
                ])->values(),
            ],
            'allProducts' => $allProducts->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'unit' => $p->unit,
                'stock' => $p->stock,
                'minimum_stock' => $p->minimum_stock,
            ]),
        ]);
    }

    public function storeMovement(StoreStockMovementRequest $request, StockService $service): RedirectResponse
    {
        $movement = $service->adjust($request->validated(), $request->user());
        $product = $movement->product;

        return back()->with('success', "Stok {$product->name} berhasil diperbarui menjadi {$movement->stock_after} {$product->unit}.");
    }
}
