<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Role;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\StoreSetting;
use App\Models\Supplier;
use App\Models\User;
use App\Services\ReceiptScanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PosWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function owner(): User
    {
        return User::where('username', 'owner')->firstOrFail();
    }

    private function makeProduct(array $attributes = []): Product
    {
        return Product::create(array_merge([
            'name' => 'Beras Pandan Wangi 5kg',
            'sku' => 'SKU-BRS-001',
            'barcode' => '899100210111',
            'unit' => 'karung',
            'buy_price' => 66000,
            'sell_price' => 74000,
            'stock' => 10,
            'minimum_stock' => 5,
            'is_active' => true,
        ], $attributes));
    }

    public function test_authenticated_user_can_visit_all_main_pages(): void
    {
        $this->makeProduct();

        $owner = $this->owner();
        $pages = [
            '/dashboard' => 'Dashboard',
            '/sales' => 'Sales/Create',
            '/products' => 'Products/Index',
            '/products/create' => 'Products/Create',
            '/inventory' => 'Inventory/Index',
            '/purchases' => 'Purchases/Index',
            '/sales/history' => 'Sales/History',
            '/reports' => 'Reports/Index',
            '/settings' => 'Settings/Index',
        ];

        foreach ($pages as $url => $component) {
            $this->actingAs($owner)
                ->get($url)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component($component)
                    ->where('appName', 'SembakoPOS')
                    ->where('auth.user.username', 'owner'));
        }

        $product = $this->makeProduct(['name' => 'Gula Pasir', 'sku' => 'SKU-GUL-002', 'barcode' => null]);
        $this->actingAs($owner)
            ->get("/products/{$product->id}/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Products/Edit')->where('product.sku', 'SKU-GUL-002'));
    }

    public function test_login_and_inactive_account_are_handled(): void
    {
        $this->post('/login', ['username' => 'owner', 'password' => 'wrong'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->post('/login', ['username' => 'owner', 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $cashier = Role::where('name', 'cashier')->firstOrFail();
        User::create([
            'role_id' => $cashier->id,
            'name' => 'Akun Nonaktif',
            'username' => 'nonaktif',
            'email' => 'nonaktif@example.com',
            'password' => 'password',
            'is_active' => false,
        ]);

        $this->post('/login', ['username' => 'nonaktif', 'password' => 'password'])
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_product_and_category_management_records_stock_movement(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->from('/products')->post('/categories', [
            'name' => 'Beras & Pokok',
            'description' => 'Kebutuhan pokok',
        ])->assertRedirect('/products')->assertSessionHasNoErrors();
        $category = Category::where('name', 'Beras & Pokok')->firstOrFail();

        $payload = [
            'name' => 'Beras Pandan Wangi 5kg',
            'sku' => 'SKU-BRS-001',
            'barcode' => '899100210111',
            'category_id' => $category->id,
            'unit' => 'karung',
            'buy_price' => 66000,
            'sell_price' => 74000,
            'stock' => 8,
            'minimum_stock' => 3,
            'is_active' => true,
        ];

        $this->actingAs($owner)->from('/products')->post('/products', $payload)
            ->assertRedirect('/products')->assertSessionHasNoErrors();
        $product = Product::where('sku', 'SKU-BRS-001')->firstOrFail();
        $this->assertSame(8, $product->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 8,
            'stock_after' => 8,
        ]);

        $this->actingAs($owner)->from("/products/{$product->id}/edit")->put("/products/{$product->id}", array_merge($payload, [
            'sell_price' => 75000,
            'stock' => 2,
        ]))->assertRedirect('/products')->assertSessionHasNoErrors();
        $product->refresh();
        $this->assertEquals(75000, (float) $product->sell_price);
        $this->assertSame(8, $product->stock, 'Edit produk tidak boleh mengubah stok.');

        $this->actingAs($owner)->from('/products')->patch("/products/{$product->id}/status")
            ->assertRedirect('/products');
        $this->assertFalse($product->fresh()->is_active);

        $this->actingAs($owner)->from('/products')->post('/products', array_merge($payload, [
            'barcode' => null,
        ]))->assertSessionHasErrors('sku');
    }

    public function test_sale_updates_stock_history_receipt_and_reports(): void
    {
        $owner = $this->owner();
        $product = $this->makeProduct(['stock' => 10]);

        $this->actingAs($owner)->from('/sales')->post('/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'discount' => 5000,
            'paid' => 200000,
            'payment_method' => 'cash',
        ])->assertRedirect('/sales')->assertSessionHasNoErrors()->assertSessionHas('success');

        $sale = Sale::with('items')->firstOrFail();
        $this->assertSame('TRX-'.now()->format('Ymd').'-01', $sale->invoice_number);
        $this->assertSame(148000 - 5000, (int) $sale->total);
        $this->assertSame(57000, (int) $sale->change);
        $this->assertCount(1, $sale->items);
        $this->assertSame(8, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'sale',
            'quantity' => -2,
            'stock_after' => 8,
            'reference_id' => $sale->id,
        ]);

        $this->actingAs($owner)->from('/sales')->post('/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 99]],
            'paid' => 99999999,
            'payment_method' => 'cash',
        ])->assertSessionHasErrors('items');

        $this->actingAs($owner)->from('/sales')->post('/sales', [
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'paid' => 1000,
            'payment_method' => 'cash',
        ])->assertSessionHasErrors('paid');

        $this->actingAs($owner)
            ->get('/sales/history')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sales/History')
                ->where('sales.data.0.invoice_number', $sale->invoice_number));

        $this->actingAs($owner)
            ->get("/sales/{$sale->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Sales/Show')
                ->where('sale.invoice_number', $sale->invoice_number)
                ->where('items.0.product_name', $product->name)
                ->where('sale.change', 57000));

        $this->actingAs($owner)->get("/sales/{$sale->id}/receipt")
            ->assertOk()
            ->assertSee($sale->invoice_number)
            ->assertSee('Beras Pandan Wangi 5kg');

        $this->actingAs($owner)->get('/reports?period=weekly')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Reports/Index')
                ->where('period', 'weekly')
                ->where('stats.omzet', 143000)
                ->where('topProducts.0.name', $product->name));

        $this->actingAs($owner)->get('/reports/print?period=weekly')
            ->assertOk()
            ->assertSee('Laporan Penjualan')
            ->assertSee('Beras Pandan Wangi 5kg');

        $csv = $this->actingAs($owner)->get('/reports/export?period=weekly');
        $csv->assertOk();
        $content = $csv->streamedContent();
        $this->assertStringContainsString('Laporan Penjualan', $content);
        $this->assertStringContainsString($product->name, $content);
    }

    public function test_stock_movements_purchases_and_expenses_update_records(): void
    {
        $owner = $this->owner();
        $product = $this->makeProduct(['stock' => 10]);

        $this->actingAs($owner)->from('/inventory')->post('/inventory/movements', [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 5,
            'note' => 'Restok supplier',
        ])->assertRedirect('/inventory')->assertSessionHasNoErrors();
        $this->assertSame(15, $product->fresh()->stock);

        $this->actingAs($owner)->from('/inventory')->post('/inventory/movements', [
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => 3,
            'note' => 'Barang rusak',
        ])->assertRedirect('/inventory')->assertSessionHasNoErrors();
        $this->assertSame(12, $product->fresh()->stock);

        $this->actingAs($owner)->from('/inventory')->post('/inventory/movements', [
            'product_id' => $product->id,
            'type' => 'adjustment',
            'quantity' => 20,
            'note' => 'Stok opname',
        ])->assertRedirect('/inventory')->assertSessionHasNoErrors();
        $this->assertSame(20, $product->fresh()->stock);
        $adjustment = StockMovement::where('type', 'adjustment')->firstOrFail();
        $this->assertSame(8, (int) $adjustment->quantity);
        $this->assertSame(20, (int) $adjustment->stock_after);

        $this->actingAs($owner)->from('/inventory')->post('/inventory/movements', [
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => 999,
        ])->assertSessionHasErrors('quantity');
        $this->assertSame(20, $product->fresh()->stock);

        $this->actingAs($owner)->from('/purchases')->post('/suppliers', [
            'name' => 'PT Sumber Makmur Jaya',
            'phone' => '0812-3456-7890',
            'address' => 'Jl. Soekarno Hatta No. 12',
        ])->assertRedirect('/purchases')->assertSessionHasNoErrors();
        $supplier = Supplier::where('name', 'PT Sumber Makmur Jaya')->firstOrFail();

        $this->actingAs($owner)->from('/purchases')->post('/purchases', [
            'supplier_id' => $supplier->id,
            'product_id' => $product->id,
            'quantity' => 4,
        ])->assertRedirect('/purchases')->assertSessionHasNoErrors();

        $purchase = Purchase::with('items')->firstOrFail();
        $this->assertSame('PO-'.now()->format('Ymd').'-01', $purchase->invoice_number);
        $this->assertSame(264000, (int) $purchase->total);
        $this->assertSame(24, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'purchase',
            'quantity' => 4,
            'stock_after' => 24,
        ]);

        $this->actingAs($owner)->from('/reports')->post('/expenses', [
            'spent_at' => now()->toDateString(),
            'category' => 'Utilitas',
            'description' => 'Token listrik toko',
            'amount' => 250000,
        ])->assertRedirect('/reports')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('expenses', [
            'category' => 'Utilitas',
            'description' => 'Token listrik toko',
            'amount' => 250000,
        ]);

        $this->actingAs($owner)->get('/reports?period=weekly')
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.expensesTotal', 250000)
                ->where('stats.expensesCount', 1));
    }

    public function test_store_settings_and_user_management_apply_guards(): void
    {
        $owner = $this->owner();
        $cashierRole = Role::where('name', 'cashier')->firstOrFail();
        $adminRole = Role::where('name', 'admin')->firstOrFail();

        $this->actingAs($owner)->from('/settings')->post('/settings/store', [
            'name' => 'Toko Sembako Berkah Jaya',
            'address_contact' => 'Jl. Pasar Baru No. 18, Bandung',
            'receipt_footer' => 'Thermal 58mm — Terima kasih sudah berbelanja',
        ])->assertRedirect('/settings')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('store_settings', ['name' => 'Toko Sembako Berkah Jaya']);

        $this->actingAs($owner)->get('/settings')
            ->assertInertia(fn (Assert $page) => $page->where('storeSetting.address_contact', 'Jl. Pasar Baru No. 18, Bandung'));

        $this->actingAs($owner)->from('/settings')->post('/users', [
            'name' => 'Dewi Lestari',
            'username' => 'dewi.kasir',
            'role_id' => $cashierRole->id,
            'password' => 'rahasia123',
            'is_active' => true,
        ])->assertRedirect('/settings')->assertSessionHasNoErrors();
        $dewi = User::where('username', 'dewi.kasir')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $dewi->password));

        $this->actingAs($owner)->from('/settings')->put("/users/{$dewi->id}", [
            'name' => 'Dewi Lestari',
            'username' => 'dewi.kasir',
            'role_id' => $adminRole->id,
            'password' => null,
            'is_active' => false,
        ])->assertRedirect('/settings')->assertSessionHasNoErrors();
        $dewi->refresh();
        $this->assertSame($adminRole->id, $dewi->role_id);
        $this->assertFalse($dewi->is_active);
        $this->assertTrue(Hash::check('rahasia123', $dewi->password));

        $this->actingAs($owner)->from('/settings')->put("/users/{$owner->id}", [
            'name' => $owner->name,
            'username' => $owner->username,
            'role_id' => $owner->role_id,
            'password' => null,
            'is_active' => false,
        ])->assertSessionHasErrors('is_active');
        $this->assertTrue($owner->fresh()->is_active);

        $this->actingAs($owner)->get('/settings')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Settings/Index')
                ->has('users', 2)
                ->has('roles', 3)
                ->has('activityLogs'));
    }

    public function test_multi_unit_purchase_updates_weighted_average_and_sale_uses_unit_conversion(): void
    {
        $owner = $this->owner();
        $product = $this->makeProduct([
            'name' => 'Indomie Goreng',
            'sku' => 'SKU-MIE-100',
            'barcode' => null,
            'unit' => 'bungkus',
            'buy_price' => 3000,
            'sell_price' => 3500,
            'stock' => 10,
            'minimum_stock' => 5,
        ]);
        $dus = $product->units()->create([
            'name' => 'dus',
            'conversion_factor' => 40,
            'is_base' => false,
            'sell_price' => 120000,
            'buy_price' => 100000,
            'is_active' => true,
        ]);

        $this->actingAs($owner)->from('/purchases')->post('/purchases', [
            'source' => 'market',
            'items' => [[
                'product_id' => $product->id,
                'product_unit_id' => $dus->id,
                'quantity' => 1,
                'buy_price' => 100000,
            ]],
            'extra_cost' => 10000,
            'extra_cost_in_stock' => true,
        ])->assertRedirect('/purchases')->assertSessionHasNoErrors();

        $purchase = Purchase::with('items')->latest('id')->firstOrFail();
        $product->refresh();
        $this->assertSame(100000.0, (float) $purchase->subtotal);
        $this->assertSame(110000.0, (float) $purchase->total);
        $this->assertNull($purchase->supplier_id);
        $this->assertSame(50, $product->stock);
        $this->assertEqualsWithDelta(2800.0, (float) $product->avg_cost, 0.01);
        $item = $purchase->items->first();
        $this->assertSame('dus', $item->unit_name);
        $this->assertEqualsWithDelta(40.0, (float) $item->conversion_factor, 0.001);
        $this->assertSame(40, $item->base_quantity);
        $this->assertSame(1.0, (float) $item->quantity);

        $this->actingAs($owner)->from('/sales')->post('/sales', [
            'items' => [[
                'product_id' => $product->id,
                'product_unit_id' => $dus->id,
                'quantity' => 1,
            ]],
            'paid' => 200000,
            'payment_method' => 'cash',
        ])->assertRedirect('/sales')->assertSessionHasNoErrors();

        $sale = Sale::with('items')->latest('id')->firstOrFail();
        $saleItem = $sale->items->first();
        $this->assertSame(120000.0, (float) $sale->total);
        $this->assertSame('dus', $saleItem->unit_name);
        $this->assertSame(40, $saleItem->base_quantity);
        $this->assertEqualsWithDelta(2800.0, (float) $saleItem->cost_price, 0.01);
        $this->assertSame(10, $product->fresh()->stock);

        $this->actingAs($owner)->from('/sales')->post('/sales', [
            'items' => [[
                'product_id' => $product->id,
                'product_unit_id' => $dus->id,
                'quantity' => 2,
            ]],
            'paid' => 500000,
            'payment_method' => 'cash',
        ])->assertSessionHasErrors('items');
        $this->assertSame(10, $product->fresh()->stock);

        $this->actingAs($owner)->get('/reports?period=weekly')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.hpp', 112000)
                ->where('stats.grossProfit', 8000));

        $this->actingAs($owner)->get("/sales/{$sale->id}/receipt")
            ->assertOk()
            ->assertSee('Indomie Goreng')
            ->assertSee('1 dus');
    }

    public function test_multi_item_purchase_with_extra_cost_as_expense(): void
    {
        $owner = $this->owner();
        $first = $this->makeProduct([
            'name' => 'Gula Pasir 1kg',
            'sku' => 'SKU-GUL-500',
            'barcode' => null,
            'buy_price' => 1000,
            'sell_price' => 1500,
            'stock' => 5,
        ]);
        $second = $this->makeProduct([
            'name' => 'Tepung 1kg',
            'sku' => 'SKU-TPG-500',
            'barcode' => null,
            'buy_price' => 2000,
            'sell_price' => 2500,
            'stock' => 5,
        ]);

        $this->actingAs($owner)->from('/purchases')->post('/purchases', [
            'source' => 'market',
            'note' => 'Belanja pasar pagi',
            'items' => [
                ['product_id' => $first->id, 'quantity' => 2, 'buy_price' => 1100],
                ['product_id' => $second->id, 'quantity' => 3, 'buy_price' => 2000],
            ],
            'extra_cost' => 5000,
            'extra_cost_in_stock' => false,
        ])->assertRedirect('/purchases')->assertSessionHasNoErrors();

        $purchase = Purchase::with('items')->latest('id')->firstOrFail();
        $this->assertSame(8200.0, (float) $purchase->subtotal);
        $this->assertSame(13200.0, (float) $purchase->total);
        $this->assertSame(2, $purchase->items->count());
        $this->assertSame(7, $first->fresh()->stock);
        $this->assertSame(8, $second->fresh()->stock);
        $this->assertEqualsWithDelta(1028.57, (float) $first->fresh()->avg_cost, 0.01);
        $this->assertDatabaseHas('expenses', [
            'category' => 'Operasional',
            'amount' => 5000,
        ]);

        $this->actingAs($owner)->get('/purchases')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Purchases/Index')
                ->where('purchases.0.invoice_number', $purchase->invoice_number)
                ->where('purchases.0.items_count', 2));
    }

    public function test_weight_based_eggs_product_supports_grams_pieces_and_purchase_snapshot(): void
    {
        $owner = $this->owner();

        $this->actingAs($owner)->from('/products')->post('/products', [
            'name' => 'Telur Ayam Timbang',
            'sku' => 'SKU-TLR-900',
            'barcode' => null,
            'unit' => 'gram',
            'stock_mode' => 'weight',
            'weight_per_piece' => 60,
            'buy_price' => 28,
            'sell_price' => 32,
            'stock' => 0,
            'minimum_stock' => 1000,
            'is_active' => true,
            'units' => [
                ['name' => 'biji', 'conversion_factor' => 60, 'sell_price' => 2200],
                ['name' => 'ons', 'conversion_factor' => 100, 'sell_price' => 3500],
                ['name' => '1/4 ons', 'conversion_factor' => 25, 'sell_price' => 1000],
                ['name' => 'kg', 'conversion_factor' => 1000, 'sell_price' => 32000],
            ],
        ])->assertRedirect('/products')->assertSessionHasNoErrors();

        $product = Product::with('units')->where('sku', 'SKU-TLR-900')->firstOrFail();
        $this->assertSame('weight', $product->stock_mode);
        $this->assertSame('gram', $product->unit);
        $kg = $product->units->firstWhere('name', 'kg');
        $biji = $product->units->firstWhere('name', 'biji');
        $ons = $product->units->firstWhere('name', 'ons');
        $this->assertNotNull($kg);
        $this->assertNotNull($biji);
        $this->assertEqualsWithDelta(60.0, (float) $biji->conversion_factor, 0.01);
        $this->assertTrue((bool) $product->units->firstWhere('is_base', true));

        $this->actingAs($owner)->from('/purchases')->post('/purchases', [
            'source' => 'market',
            'items' => [[
                'product_id' => $product->id,
                'product_unit_id' => $kg->id,
                'quantity' => 1,
                'buy_price' => 28000,
                'rack_count' => 1,
                'piece_count' => 16,
            ]],
        ])->assertRedirect('/purchases')->assertSessionHasNoErrors();

        $purchase = Purchase::with('items')->latest('id')->firstOrFail();
        $item = $purchase->items->first();
        $this->assertSame(1000, $item->base_quantity);
        $this->assertSame(16, $item->piece_count);
        $this->assertSame(1, $item->rack_count);
        $this->assertEqualsWithDelta(62.5, (float) $item->avg_piece_weight, 0.01);
        $product->refresh();
        $this->assertSame(1000, $product->stock);
        $this->assertEqualsWithDelta(28.0, (float) $product->avg_cost, 0.01);
        $this->assertEqualsWithDelta(62.5, (float) $product->weight_per_piece, 0.01);
        $this->assertEqualsWithDelta(62.5, (float) $product->units()->where('name', 'biji')->first()->conversion_factor, 0.01);

        // Sell 2 eggs by piece: deducts 2 x 62.5 = 125 grams.
        $this->actingAs($owner)->from('/sales')->post('/sales', [
            'items' => [[
                'product_id' => $product->id,
                'product_unit_id' => $biji->id,
                'quantity' => 2,
            ]],
            'paid' => 10000,
            'payment_method' => 'cash',
        ])->assertRedirect('/sales')->assertSessionHasNoErrors();

        $pieceSale = Sale::with('items')->latest('id')->firstOrFail();
        $pieceItem = $pieceSale->items->first();
        $this->assertSame(4400.0, (float) $pieceSale->total);
        $this->assertSame(125, $pieceItem->base_quantity);
        $this->assertSame('biji', $pieceItem->unit_name);
        $this->assertEqualsWithDelta(28.0, (float) $pieceItem->cost_price, 0.01);
        $this->assertSame(875, $product->fresh()->stock);

        // Sell 1 ons by weight: deducts 100 grams.
        $this->actingAs($owner)->from('/sales')->post('/sales', [
            'items' => [[
                'product_id' => $product->id,
                'product_unit_id' => $ons->id,
                'quantity' => 1,
            ]],
            'paid' => 5000,
            'payment_method' => 'cash',
        ])->assertRedirect('/sales')->assertSessionHasNoErrors();
        $this->assertSame(775, $product->fresh()->stock);

        // Sell a fractional kg: 0.25 kg = 250 grams.
        $this->actingAs($owner)->from('/sales')->post('/sales', [
            'items' => [[
                'product_id' => $product->id,
                'product_unit_id' => $kg->id,
                'quantity' => 0.25,
            ]],
            'paid' => 10000,
            'payment_method' => 'cash',
        ])->assertRedirect('/sales')->assertSessionHasNoErrors();
        $fractionSale = Sale::with('items')->latest('id')->firstOrFail();
        $this->assertSame(250, $fractionSale->items->first()->base_quantity);
        $this->assertSame(525, $product->fresh()->stock);

        // Negative stock is rejected.
        $this->actingAs($owner)->from('/sales')->post('/sales', [
            'items' => [[
                'product_id' => $product->id,
                'product_unit_id' => $kg->id,
                'quantity' => 1,
            ]],
            'paid' => 50000,
            'payment_method' => 'cash',
        ])->assertSessionHasErrors('items');
        $this->assertSame(525, $product->fresh()->stock);
    }

    public function test_receipt_scan_endpoint_returns_review_rows_and_can_be_attached_to_purchase(): void
    {
        $owner = $this->owner();
        $product = $this->makeProduct([
            'name' => 'Kopi Bubuk',
            'sku' => 'SKU-KOP-900',
            'barcode' => null,
            'buy_price' => 14000,
            'sell_price' => 16000,
            'stock' => 4,
        ]);

        $this->mock(ReceiptScanner::class, function ($mock) use ($product) {
            $mock->shouldReceive('scan')->once()->andReturn([
                'text' => "Kopi Bubuk 2 x 14.000 28.000\nTOTAL 28.000",
                'items' => [[
                    'name' => 'Kopi Bubuk',
                    'qty' => 2,
                    'unitPrice' => 14000,
                    'subtotal' => 28000,
                    'raw' => 'Kopi Bubuk 2 x 14.000 28.000',
                ]],
            ]);
            $mock->shouldReceive('matchProduct')->once()->andReturn([
                'id' => $product->id,
                'name' => $product->name,
            ]);
        });

        $file = UploadedFile::fake()->create('struk.jpg', 20, 'image/jpeg');
        $scan = $this->actingAs($owner)->post('/purchases/scan', ['receipt' => $file], [
            'Accept' => 'application/json',
        ]);
        $scan->assertOk()
            ->assertJsonPath('items.0.product_id', $product->id)
            ->assertJsonPath('items.0.quantity', 2)
            ->assertJsonPath('items.0.unit_price', 14000);

        $path = $scan->json('receipt_path');
        $this->assertFileExists(storage_path('app/'.$path));

        try {
            $this->actingAs($owner)->from('/purchases')->post('/purchases', [
                'source' => 'receipt',
                'receipt_path' => $path,
                'items' => [[
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'buy_price' => 14000,
                ]],
            ])->assertRedirect('/purchases')->assertSessionHasNoErrors();

            $purchase = Purchase::latest('id')->firstOrFail();
            $this->assertSame($path, $purchase->receipt_path);
            $this->assertSame(6, $product->fresh()->stock);

            $this->actingAs($owner)->get("/purchases/{$purchase->id}/receipt")->assertOk();
        } finally {
            @unlink(storage_path('app/'.$path));
        }
    }
}
