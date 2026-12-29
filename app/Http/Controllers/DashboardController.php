<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Support\Format;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $today = Carbon::today();
        $yesterday = $today->copy()->subDay();

        $salesToday = (float) Sale::whereDate('created_at', $today)->sum('total');
        $transactionsToday = Sale::whereDate('created_at', $today)->count();
        $yesterdaySales = (float) Sale::whereDate('created_at', $yesterday)->sum('total');

        $productsActive = Product::where('is_active', true)->count();
        $categoriesCount = Category::whereHas('products', fn ($q) => $q->where('is_active', true))->count();
        $lowStockQuery = Product::where('is_active', true)->whereColumn('stock', '<=', 'minimum_stock');
        $lowStockCount = (clone $lowStockQuery)->count();
        $outOfStockCount = (clone $lowStockQuery)->where('stock', 0)->count();

        $purchasesThisMonth = (float) Purchase::whereBetween('purchased_at', [
            $today->copy()->startOfMonth()->toDateString(),
            $today->toDateString(),
        ])->sum('total');
        $stockValue = (float) DB::table('products')
            ->where('is_active', true)
            ->selectRaw('COALESCE(SUM(stock * CASE WHEN avg_cost > 0 THEN avg_cost ELSE buy_price END), 0) as value')
            ->value('value');

        $growthPercent = $yesterdaySales > 0
            ? round((($salesToday - $yesterdaySales) / $yesterdaySales) * 100, 1)
            : null;

        $lowStockProducts = (clone $lowStockQuery)
            ->orderBy('stock')
            ->orderBy('name')
            ->limit(5)
            ->get(['id', 'name', 'sku', 'stock', 'minimum_stock', 'unit'])
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'stock' => $p->stock,
                'minimum_stock' => $p->minimum_stock,
                'unit' => $p->unit,
                'status' => $p->stock <= 0 ? 'Habis' : 'Sisa '.$p->stock,
            ]);

        $start30 = $today->copy()->subDays(29)->startOfDay();
        $totals = Sale::whereBetween('created_at', [$start30, $today->copy()->endOfDay()])
            ->selectRaw('DATE(created_at) as day, SUM(total) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $dayNames = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $fullMonths = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        $series = function (int $days) use ($today, $totals, $dayNames, $fullMonths) {
            $items = [];
            for ($i = $days - 1; $i >= 0; $i--) {
                $date = $today->copy()->subDays($i);
                $key = $date->format('Y-m-d');
                $isToday = $i === 0;
                $items[] = [
                    'date' => $key,
                    'label' => $days <= 7 ? ($isToday ? 'Hari Ini' : $dayNames[$date->dayOfWeek]) : (string) $date->day,
                    'full_label' => $date->day.' '.$fullMonths[$date->month].' '.$date->year,
                    'total' => (float) ($totals[$key] ?? 0),
                    'is_today' => $isToday,
                ];
            }

            return $items;
        };

        $recentSales = Sale::with('user:id,name')
            ->withCount('items')
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Sale $sale) => [
                'id' => $sale->id,
                'invoice_number' => $sale->invoice_number,
                'created_at' => $sale->created_at?->toIso8601String(),
                'cashier_name' => $sale->user?->name ?? '-',
                'items_count' => $sale->items_count,
                'payment_method' => $sale->payment_method,
                'payment_label' => Format::paymentLabel($sale->payment_method),
                'total' => (float) $sale->total,
                'status' => 'Lunas',
            ]);

        return Inertia::render('Dashboard', [
            'summary' => [
                'salesToday' => $salesToday,
                'transactionsToday' => $transactionsToday,
                'products' => $productsActive,
                'categoriesCount' => $categoriesCount,
                'lowStock' => $lowStockCount,
                'outOfStockCount' => $outOfStockCount,
                'belowMinCount' => $lowStockCount - $outOfStockCount,
                'growthPercent' => $growthPercent,
                'yesterdaySales' => $yesterdaySales,
                'averageTransaction' => $transactionsToday > 0 ? $salesToday / $transactionsToday : 0,
                'purchasesThisMonth' => $purchasesThisMonth,
                'stockValue' => $stockValue,
            ],
            'lowStockProducts' => $lowStockProducts,
            'chart' => [
                '7' => $series(7),
                '30' => $series(30),
            ],
            'recentSales' => $recentSales,
        ]);
    }
}
