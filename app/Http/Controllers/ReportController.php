<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Sale;
use App\Models\StoreSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $period = $this->resolvePeriod($request->query('period'));
        $report = $this->buildReport($period);

        return Inertia::render('Reports/Index', [
            'period' => $period,
            'periodLabel' => $report['periodLabel'],
            'stats' => [
                'omzet' => $report['omzet'],
                'hpp' => $report['hpp'],
                'grossProfit' => $report['grossProfit'],
                'margin' => $report['margin'],
                'expensesTotal' => $report['expensesTotal'],
                'expensesCount' => $report['expensesCount'],
                'purchasesTotal' => $report['purchasesTotal'],
                'stockValue' => $report['stockValue'],
            ],
            'topProducts' => $report['topProducts'],
            'expenses' => $report['expenses'],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $period = $this->resolvePeriod($request->query('period'));
        $report = $this->buildReport($period);
        $filename = 'laporan-penjualan-'.$period.'-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Laporan Penjualan & Pengeluaran SembakoPOS']);
            fputcsv($out, ['Periode', $report['periodLabel']]);
            fputcsv($out, ['Total Omzet Penjualan', $report['omzet']]);
            fputcsv($out, ['Harga Pokok Penjualan (HPP)', $report['hpp']]);
            fputcsv($out, ['Estimasi Keuntungan Kotor', $report['grossProfit']]);
            fputcsv($out, ['Margin Rata-rata (%)', $report['margin']]);
            fputcsv($out, ['Total Pembelian Stok', $report['purchasesTotal']]);
            fputcsv($out, ['Nilai Stok Tersisa', $report['stockValue']]);
            fputcsv($out, ['Total Pengeluaran Operasional', $report['expensesTotal']]);
            fputcsv($out, []);

            fputcsv($out, ['Produk Paling Laris']);
            fputcsv($out, ['Produk', 'Terjual', 'Satuan', 'Omzet']);
            foreach ($report['topProducts'] as $product) {
                fputcsv($out, [$product['name'], $product['quantity'], $product['unit'], $product['omzet']]);
            }
            fputcsv($out, []);

            fputcsv($out, ['Pengeluaran Operasional']);
            fputcsv($out, ['Tanggal', 'Jenis', 'Keterangan', 'Nominal']);
            foreach ($report['expenses'] as $expense) {
                fputcsv($out, [$expense['spent_at'], $expense['category'], $expense['description'], $expense['amount']]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function printReport(Request $request)
    {
        $period = $this->resolvePeriod($request->query('period'));
        $report = $this->buildReport($period);

        return response()->view('reports.print', [
            'report' => $report,
            'store' => StoreSetting::current(),
        ]);
    }

    private function resolvePeriod(mixed $period): string
    {
        return in_array($period, ['daily', 'weekly', 'monthly'], true) ? $period : 'weekly';
    }

    private function buildReport(string $period): array
    {
        $today = Carbon::today();

        [$start, $end] = match ($period) {
            'daily' => [$today->copy()->startOfDay(), $today->copy()->endOfDay()],
            'monthly' => [$today->copy()->startOfMonth()->startOfDay(), $today->copy()->endOfDay()],
            default => [$today->copy()->subDays(6)->startOfDay(), $today->copy()->endOfDay()],
        };

        $omzet = (float) Sale::whereBetween('created_at', [$start, $end])->sum('total');

        $costRow = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->leftJoin('products', 'products.id', '=', 'sale_items.product_id')
            ->whereBetween('sales.created_at', [$start, $end])
            ->selectRaw('COALESCE(SUM(CASE WHEN sale_items.base_quantity > 0 THEN sale_items.cost_price * sale_items.base_quantity ELSE COALESCE(products.buy_price, 0) * sale_items.quantity END), 0) as cost')
            ->first();
        $cost = (float) ($costRow->cost ?? 0);
        $purchasesTotal = (float) DB::table('purchases')
            ->whereBetween('purchased_at', [$start->toDateString(), $end->toDateString()])
            ->sum('total');
        $stockValue = (float) DB::table('products')
            ->where('is_active', true)
            ->selectRaw('COALESCE(SUM(stock * CASE WHEN avg_cost > 0 THEN avg_cost ELSE buy_price END), 0) as value')
            ->value('value');

        $grossProfit = $omzet - $cost;
        $margin = $omzet > 0 ? round(($grossProfit / $omzet) * 100, 1) : 0;

        $expenseQuery = Expense::whereBetween('spent_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()]);
        $expensesTotal = (float) (clone $expenseQuery)->sum('amount');
        $expensesCount = (clone $expenseQuery)->count();
        $expenses = (clone $expenseQuery)
            ->with('user:id,name')
            ->orderByDesc('spent_at')
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->map(fn (Expense $e) => [
                'id' => $e->id,
                'spent_at' => $e->spent_at?->format('Y-m-d'),
                'category' => $e->category ?: 'Operasional',
                'description' => $e->description,
                'amount' => (float) $e->amount,
                'user_name' => $e->user?->name ?? '-',
            ]);

        $topProducts = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->whereBetween('sales.created_at', [$start, $end])
            ->groupBy('sale_items.product_id', 'products.name', 'products.unit')
            ->selectRaw('sale_items.product_id, products.name, products.unit, SUM(CASE WHEN sale_items.base_quantity > 0 THEN sale_items.base_quantity ELSE sale_items.quantity END) as quantity, SUM(sale_items.subtotal) as omzet')
            ->orderByDesc('quantity')
            ->limit(5)
            ->get()
            ->map(fn ($p) => [
                'product_id' => $p->product_id,
                'name' => $p->name,
                'unit' => $p->unit,
                'quantity' => (int) round((float) $p->quantity),
                'omzet' => (float) $p->omzet,
            ]);

        return [
            'periodLabel' => $this->periodLabel($start, $end),
            'start' => $start,
            'end' => $end,
            'omzet' => $omzet,
            'hpp' => $cost,
            'purchasesTotal' => $purchasesTotal,
            'stockValue' => $stockValue,
            'grossProfit' => $grossProfit,
            'margin' => $margin,
            'expensesTotal' => $expensesTotal,
            'expensesCount' => $expensesCount,
            'topProducts' => $topProducts,
            'expenses' => $expenses,
        ];
    }

    private function periodLabel(Carbon $start, Carbon $end): string
    {
        $months = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        if ($start->isSameDay($end)) {
            return $start->day.' '.$months[$start->month].' '.$start->year;
        }
        if ($start->year === $end->year && $start->month === $end->month) {
            return $start->day.' – '.$end->day.' '.$months[$end->month].' '.$end->year;
        }
        if ($start->year === $end->year) {
            return $start->day.' '.$months[$start->month].' – '.$end->day.' '.$months[$end->month].' '.$end->year;
        }

        return $start->day.' '.$months[$start->month].' '.$start->year.' – '.$end->day.' '.$months[$end->month].' '.$end->year;
    }
}
