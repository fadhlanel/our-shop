<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\StoreSetting;
use App\Models\User;
use App\Support\Format;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SaleHistoryController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'date' => (string) $request->query('date', ''),
            'cashier' => (string) $request->query('cashier', ''),
        ];

        $query = Sale::with('user:id,name')->withCount('items');

        if ($filters['search'] !== '') {
            $query->where('invoice_number', 'like', '%'.$filters['search'].'%');
        }
        if ($filters['date'] !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date'])) {
            $query->whereDate('created_at', $filters['date']);
        }
        if ($filters['cashier'] !== '') {
            $query->where('user_id', $filters['cashier']);
        }

        $sales = $query->latest()->latest('id')
            ->paginate(8)
            ->withQueryString()
            ->through(fn (Sale $s) => [
                'id' => $s->id,
                'invoice_number' => $s->invoice_number,
                'created_at' => $s->created_at?->toIso8601String(),
                'cashier_name' => $s->user?->name ?? '-',
                'payment_method' => $s->payment_method,
                'payment_label' => Format::paymentLabel($s->payment_method),
                'total' => (float) $s->total,
                'items_count' => $s->items_count,
                'status' => 'Lunas',
            ]);

        $selectedId = null;
        if ($request->filled('invoice')) {
            $selectedId = Sale::where('invoice_number', $request->query('invoice'))->value('id');
        }
        if (!$selectedId) {
            $selectedId = $sales->first()['id'] ?? null;
        }

        $selectedSale = $selectedId ? Sale::with(['items.product:id,unit', 'user:id,name'])->find($selectedId) : null;

        return Inertia::render('Sales/History', [
            'sales' => $sales,
            'filters' => $filters,
            'cashiers' => User::orderBy('name')->get(['id', 'name']),
            'selectedSale' => $selectedSale ? $this->presentSale($selectedSale) : null,
        ]);
    }

    public function receipt(Sale $sale)
    {
        $sale->load(['items.product:id,unit', 'user:id,name']);

        return response()->view('sales.receipt', [
            'sale' => $sale,
            'store' => StoreSetting::current(),
        ]);
    }

    private function presentSale(Sale $sale): array
    {
        return [
            'id' => $sale->id,
            'invoice_number' => $sale->invoice_number,
            'created_at' => $sale->created_at?->toIso8601String(),
            'cashier_name' => $sale->user?->name ?? '-',
            'payment_method' => $sale->payment_method,
            'payment_label' => Format::paymentLabel($sale->payment_method),
            'subtotal' => (float) $sale->subtotal,
            'discount' => (float) $sale->discount,
            'total' => (float) $sale->total,
            'paid' => (float) $sale->paid,
            'change' => (float) $sale->change,
            'status' => 'Lunas',
            'items' => $sale->items->map(fn ($item) => [
                'id' => $item->id,
                'product_name' => $item->product_name,
                'quantity' => $item->quantity,
                'unit' => $item->product?->unit ?? 'pcs',
                'unit_price' => (float) $item->unit_price,
                'subtotal' => (float) $item->subtotal,
            ]),
        ];
    }
}
