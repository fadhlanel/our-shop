<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;
class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $today = Carbon::today();
        return Inertia::render('Dashboard', ['summary'=>['salesToday'=>Sale::whereDate('created_at',$today)->sum('total'),'transactionsToday'=>Sale::whereDate('created_at',$today)->count(),'products'=>Product::where('is_active',true)->count(),'lowStock'=>Product::where('is_active',true)->whereColumn('stock','<=','minimum_stock')->count()],'lowStockProducts'=>Product::where('is_active',true)->whereColumn('stock','<=','minimum_stock')->orderBy('stock')->limit(10)->get(['id','name','stock','minimum_stock'])]);
    }
}
