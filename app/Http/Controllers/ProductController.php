<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\ActivityLogger;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __construct(private ActivityLogger $activity)
    {
    }

    public function index(Request $request): Response
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'category' => (string) $request->query('category', ''),
            'unit' => (string) $request->query('unit', ''),
            'status' => (string) $request->query('status', ''),
        ];

        $query = Product::with('category:id,name');

        if ($filters['search'] !== '') {
            $term = '%'.$filters['search'].'%';
            $query->where(fn ($q) => $q
                ->where('name', 'like', $term)
                ->orWhere('sku', 'like', $term)
                ->orWhere('barcode', 'like', $term));
        }
        if ($filters['category'] !== '') {
            $query->where('category_id', $filters['category']);
        }
        if ($filters['unit'] !== '') {
            $query->where('unit', $filters['unit']);
        }
        if ($filters['status'] === 'active') {
            $query->where('is_active', true);
        } elseif ($filters['status'] === 'inactive') {
            $query->where('is_active', false);
        }

        $products = $query->orderBy('name')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'barcode' => $p->barcode,
                'category_id' => $p->category_id,
                'category_name' => $p->category?->name ?? '-',
                'unit' => $p->unit,
                'buy_price' => (float) $p->buy_price,
                'sell_price' => (float) $p->sell_price,
                'stock' => $p->stock,
                'minimum_stock' => $p->minimum_stock,
                'is_active' => $p->is_active,
                'stock_status' => Format::stockStatus($p->stock, $p->minimum_stock),
            ]);

        return Inertia::render('Products/Index', [
            'products' => $products,
            'filters' => $filters,
            'categories' => Category::withCount('products')->orderBy('name')->get(['id', 'name']),
            'totalProducts' => Product::count(),
            'units' => $this->units(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Products/Create', [
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'units' => $this->units(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $this->normalize($request->validated());
        $data['is_active'] = $request->boolean('is_active');
        $data['stock'] = (int) $data['stock'];

        $product = DB::transaction(function () use ($data, $request) {
            $product = Product::create($data);

            if ($product->stock > 0) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'user_id' => $request->user()->id,
                    'type' => 'in',
                    'quantity' => $product->stock,
                    'stock_after' => $product->stock,
                    'note' => 'Stok awal produk',
                ]);
            }

            $this->activity->log(
                $request->user(),
                'product.created',
                "menambahkan produk {$product->name}",
                'Perubahan Data Produk • Harga jual '.Format::rupiah($product->sell_price),
                $product,
            );

            return $product;
        });

        return redirect()->route('products.index')->with('success', "Produk {$product->name} berhasil ditambahkan.");
    }

    public function edit(Product $product): Response
    {
        return Inertia::render('Products/Edit', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'category_id' => $product->category_id,
                'unit' => $product->unit,
                'buy_price' => (float) $product->buy_price,
                'sell_price' => (float) $product->sell_price,
                'stock' => $product->stock,
                'minimum_stock' => $product->minimum_stock,
                'is_active' => $product->is_active,
            ],
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'units' => $this->units(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $this->normalize($request->validated());
        unset($data['stock']);
        $data['is_active'] = $request->boolean('is_active');

        $oldSellPrice = (float) $product->sell_price;
        $product->update($data);
        $product->refresh();

        $detail = abs($oldSellPrice - (float) $product->sell_price) > 0.001
            ? 'Perubahan Data Produk • Harga jual '.Format::rupiah($oldSellPrice).' → '.Format::rupiah($product->sell_price)
            : 'Perubahan Data Produk • Data produk diperbarui';

        $this->activity->log(
            $request->user(),
            'product.updated',
            "memperbarui produk {$product->name}",
            $detail,
            $product,
        );

        return redirect()->route('products.index')->with('success', "Produk {$product->name} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, Product $product): RedirectResponse
    {
        $product->update(['is_active' => !$product->is_active]);
        $status = $product->is_active ? 'diaktifkan' : 'dinonaktifkan';

        $this->activity->log(
            $request->user(),
            'product.status',
            "{$status} produk {$product->name}",
            'Status Produk • '.($product->is_active ? 'Aktif' : 'Nonaktif'),
            $product,
        );

        return back()->with('success', "Produk {$product->name} berhasil {$status}.");
    }

    private function normalize(array $data): array
    {
        $data['barcode'] = filled($data['barcode'] ?? null) ? trim((string) $data['barcode']) : null;
        $data['category_id'] = filled($data['category_id'] ?? null) ? (int) $data['category_id'] : null;

        return $data;
    }

    private function units(): array
    {
        $defaults = ['pcs', 'kg', 'karung', 'pouch', 'dus', 'bungkus', 'liter', 'botol', 'sachet'];

        return collect($defaults)
            ->merge(Product::query()->distinct()->pluck('unit'))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
