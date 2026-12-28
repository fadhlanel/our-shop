<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\SaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SaleController extends Controller
{
    public function create(): Response
    {
        $products = Product::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'category_id', 'sku', 'barcode', 'name', 'unit', 'sell_price', 'stock', 'minimum_stock'])
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'category_id' => $p->category_id,
                'name' => $p->name,
                'sku' => $p->sku,
                'barcode' => $p->barcode,
                'unit' => $p->unit,
                'sell_price' => (float) $p->sell_price,
                'stock' => $p->stock,
                'minimum_stock' => $p->minimum_stock,
                'is_out' => $p->stock <= 0,
                'is_low' => $p->stock > 0 && $p->stock <= $p->minimum_stock,
            ]);

        return Inertia::render('Sales/Create', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreSaleRequest $request, SaleService $service): RedirectResponse|JsonResponse
    {
        $sale = $service->create($request->validated(), $request->user()->id);

        if ($request->expectsJson() && !$request->header('X-Inertia')) {
            return response()->json($sale, 201);
        }

        $message = $sale->payment_method === 'cash'
            ? "Transaksi {$sale->invoice_number} berhasil disimpan. Kembalian Rp ".number_format((float) $sale->change, 0, ',', '.').'.'
            : "Transaksi {$sale->invoice_number} berhasil disimpan dengan pembayaran {$this->methodLabel($sale->payment_method)}.";

        return back()->with('success', $message);
    }

    private function methodLabel(string $method): string
    {
        return match ($method) {
            'qris' => 'QRIS',
            'transfer' => 'Transfer',
            default => 'Tunai',
        };
    }
}
