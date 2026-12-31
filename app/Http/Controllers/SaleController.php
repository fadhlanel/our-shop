<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSaleRequest;
use App\Models\Category;
use App\Models\Debt;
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
        $customers = Debt::query()
            ->select('customer_name')
            ->whereNotNull('customer_name')
            ->distinct()
            ->orderBy('customer_name')
            ->pluck('customer_name')
            ->values();

        $products = Product::with('units')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'category_id' => $p->category_id,
                'name' => $p->name,
                'sku' => $p->sku,
                'barcode' => $p->barcode,
                'unit' => $p->unit,
                'stock_mode' => $p->stock_mode ?? 'unit',
                'weight_per_piece' => $p->weight_per_piece !== null ? (float) $p->weight_per_piece : null,
                'sell_price' => (float) $p->sell_price,
                'stock' => $p->stock,
                'minimum_stock' => $p->minimum_stock,
                'is_out' => $p->stock <= 0,
                'is_low' => $p->stock > 0 && $p->stock <= $p->minimum_stock,
                'units' => $p->units->map(fn ($u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'conversion_factor' => (float) $u->conversion_factor,
                    'sell_price' => (float) $u->sell_price,
                    'is_base' => $u->is_base,
                ])->values(),
            ]);

        return Inertia::render('Sales/Create', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'debtCustomers' => $customers,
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
