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
                'stock_mode' => $p->stock_mode,
                'buy_price' => (float) $p->buy_price,
                'avg_cost' => (float) $p->avg_cost,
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
        $data['avg_cost'] = $data['buy_price'];
        $unitsPayload = $request->validated()['units'] ?? [];
        unset($data['units']);

        $product = DB::transaction(function () use ($data, $unitsPayload, $request) {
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

            $this->syncUnits($product, $unitsPayload);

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
        $product->load('units');

        return Inertia::render('Products/Edit', [
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'category_id' => $product->category_id,
                'unit' => $product->unit,
                'stock_mode' => $product->stock_mode ?? 'unit',
                'weight_per_piece' => $product->weight_per_piece !== null ? (float) $product->weight_per_piece : null,
                'buy_price' => (float) $product->buy_price,
                'avg_cost' => (float) $product->avg_cost,
                'sell_price' => (float) $product->sell_price,
                'stock' => $product->stock,
                'minimum_stock' => $product->minimum_stock,
                'is_active' => $product->is_active,
                'units' => $product->units->map(fn ($u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'conversion_factor' => (float) $u->conversion_factor,
                    'is_base' => $u->is_base,
                    'sell_price' => (float) $u->sell_price,
                    'buy_price' => $u->buy_price !== null ? (float) $u->buy_price : null,
                    'is_active' => $u->is_active,
                ])->values(),
            ],
            'categories' => Category::orderBy('name')->get(['id', 'name']),
            'units' => $this->units(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $this->normalize($request->validated());
        unset($data['stock'], $data['units']);
        $data['is_active'] = $request->boolean('is_active');
        if ($product->stock <= 0) {
            $data['avg_cost'] = $data['buy_price'];
        }
        $unitsPayload = $request->validated()['units'] ?? [];

        $oldSellPrice = (float) $product->sell_price;
        DB::transaction(function () use ($product, $data, $unitsPayload) {
            $product->update($data);
            $product->refresh();
            $this->syncUnits($product, $unitsPayload);
        });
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
        $data['stock_mode'] = $data['stock_mode'] ?? 'unit';
        $data['weight_per_piece'] = filled($data['weight_per_piece'] ?? null) ? (float) $data['weight_per_piece'] : null;

        return $data;
    }

    private function syncUnits(Product $product, array $unitsPayload): void
    {
        $product->load('units');
        $base = $product->units->firstWhere('is_base', true);
        $baseData = [
            'name' => $product->unit,
            'conversion_factor' => 1,
            'is_base' => true,
            'sell_price' => $product->sell_price,
            'buy_price' => $product->buy_price,
            'barcode' => $product->barcode,
            'is_active' => true,
        ];
        if ($base) {
            $base->update($baseData);
        } else {
            $product->units()->create($baseData);
        }

        $existingExtras = $product->units()->where('is_base', false)->get()->keyBy('name');
        $keep = [];
        foreach ($unitsPayload as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '' || strcasecmp($name, $product->unit) === 0) {
                continue;
            }
            if (isset($keep[$name])) {
                continue;
            }
            $keep[$name] = true;
            $payload = [
                'conversion_factor' => (float) $row['conversion_factor'],
                'is_base' => false,
                'sell_price' => (float) $row['sell_price'],
                'buy_price' => filled($row['buy_price'] ?? null) ? (float) $row['buy_price'] : null,
                'is_active' => !array_key_exists('is_active', $row) || (bool) $row['is_active'],
            ];
            if ($existingExtras->has($name)) {
                $existingExtras->get($name)->update($payload);
            } else {
                $product->units()->create(array_merge($payload, ['name' => $name]));
            }
        }
        foreach ($existingExtras as $name => $unit) {
            if (!isset($keep[$name])) {
                $unit->delete();
            }
        }

        if ($product->stock_mode === 'weight' && (float) $product->weight_per_piece > 0) {
            DB::table('product_units')
                ->where('product_id', $product->id)
                ->whereIn('name', ['biji', 'butir'])
                ->update(['conversion_factor' => (float) $product->weight_per_piece]);
        }
    }

    private function units(): array
    {
        $defaults = ['pcs', 'kg', 'gram', 'ons', 'karung', 'pouch', 'dus', 'bungkus', 'liter', 'botol', 'sachet', 'biji'];

        return collect($defaults)
            ->merge(Product::query()->distinct()->pluck('unit'))
            ->merge(\App\Models\ProductUnit::query()->distinct()->pluck('name'))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
