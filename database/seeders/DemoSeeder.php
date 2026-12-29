<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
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
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(20261224);

        $roles = [
            'owner' => Role::firstOrCreate(['name' => 'owner'], ['description' => 'Pemilik toko']),
            'admin' => Role::firstOrCreate(['name' => 'admin'], ['description' => 'Pengelola toko']),
            'cashier' => Role::firstOrCreate(['name' => 'cashier'], ['description' => 'Kasir']),
        ];

        $owner = User::where('username', 'owner')->first();
        if ($owner) {
            $owner->update(['name' => 'Rina Sari', 'role_id' => $roles['owner']->id, 'is_active' => true]);
        } else {
            $owner = User::create([
                'role_id' => $roles['owner']->id, 'name' => 'Rina Sari', 'username' => 'owner',
                'email' => 'owner@example.com', 'password' => Hash::make('password'), 'is_active' => true,
            ]);
        }

        $rina = User::firstOrCreate(['username' => 'rina.owner'], [
            'role_id' => $roles['owner']->id, 'name' => 'Rina Sari',
            'email' => 'rina@example.com', 'password' => Hash::make('password'), 'is_active' => true,
        ]);
        $budi = User::firstOrCreate(['username' => 'budi.admin'], [
            'role_id' => $roles['admin']->id, 'name' => 'Budi Santoso',
            'email' => 'budi@example.com', 'password' => Hash::make('password'), 'is_active' => true,
        ]);
        $dewi = User::firstOrCreate(['username' => 'dewi.kasir'], [
            'role_id' => $roles['cashier']->id, 'name' => 'Dewi Lestari',
            'email' => 'dewi@example.com', 'password' => Hash::make('password'), 'is_active' => true,
        ]);

        StoreSetting::firstOrCreate([], [
            'name' => StoreSetting::DEFAULT_NAME,
            'address_contact' => null,
            'receipt_footer' => StoreSetting::DEFAULT_FOOTER,
        ]);

        $categoryNames = ['Beras & Pokok', 'Minyak & Bumbu', 'Telur & Susu', 'Mie & Minuman', 'Rumah Tangga'];
        $categories = [];
        foreach ($categoryNames as $name) {
            $categories[$name] = Category::firstOrCreate(['name' => $name]);
        }

        $supplierNames = [
            ['name' => 'PT Sumber Makmur Jaya', 'phone' => '0812-3456-7890', 'address' => 'Jl. Soekarno Hatta No. 12, Bandung'],
            ['name' => 'UD Beras Wangi Mandiri', 'phone' => '0813-9988-1122', 'address' => 'Jl. Pasar Induk No. 8, Bandung'],
            ['name' => 'CV Pangan Sejahtera', 'phone' => '0821-4455-6677', 'address' => 'Jl. Kopo No. 45, Bandung'],
        ];
        $suppliers = [];
        foreach ($supplierNames as $row) {
            $suppliers[] = Supplier::firstOrCreate(['name' => $row['name']], $row);
        }

        $productRows = [
            ['sku' => 'SKU-BRS-001', 'barcode' => '899100210111', 'name' => 'Beras Pandan Wangi 5kg', 'cat' => 'Beras & Pokok', 'unit' => 'karung', 'buy' => 66000, 'sell' => 74000, 'stock' => 24, 'min' => 8],
            ['sku' => 'SKU-MYK-002', 'barcode' => '899275310202', 'name' => 'Minyak Goreng Bimoli 2L', 'cat' => 'Minyak & Bumbu', 'unit' => 'pouch', 'buy' => 32500, 'sell' => 36500, 'stock' => 4, 'min' => 10],
            ['sku' => 'SKU-GUL-004', 'barcode' => '899311004412', 'name' => 'Gula Pasir Gulaku 1kg', 'cat' => 'Beras & Pokok', 'unit' => 'kg', 'buy' => 15000, 'sell' => 17500, 'stock' => 42, 'min' => 10],
            ['sku' => 'SKU-TLR-008', 'barcode' => '899400100881', 'name' => 'Telur Ayam Negeri 1kg', 'cat' => 'Telur & Susu', 'unit' => 'kg', 'buy' => 25000, 'sell' => 28000, 'stock' => 18, 'min' => 8],
            ['sku' => 'SKU-MIE-012', 'barcode' => '899886620001', 'name' => 'Indomie Goreng 1 Dus', 'cat' => 'Mie & Minuman', 'unit' => 'dus', 'buy' => 102000, 'sell' => 112000, 'stock' => 15, 'min' => 5],
            ['sku' => 'SKU-MIN-019', 'barcode' => '899100210222', 'name' => 'Kopi Kapal Api 165g', 'cat' => 'Mie & Minuman', 'unit' => 'pcs', 'buy' => 14000, 'sell' => 16000, 'stock' => 31, 'min' => 8],
            ['sku' => 'SKU-KCP-021', 'barcode' => '899100210333', 'name' => 'Kecap Manis Bango 550ml', 'cat' => 'Minyak & Bumbu', 'unit' => 'pouch', 'buy' => 19500, 'sell' => 23500, 'stock' => 5, 'min' => 8],
            ['sku' => 'SKU-TPG-014', 'barcode' => '899100210444', 'name' => 'Tepung Segitiga Biru 1kg', 'cat' => 'Beras & Pokok', 'unit' => 'kg', 'buy' => 11500, 'sell' => 13500, 'stock' => 27, 'min' => 8],
            ['sku' => 'SKU-SBN-030', 'barcode' => '899100210555', 'name' => 'Rinso Anti Noda 770g', 'cat' => 'Rumah Tangga', 'unit' => 'pcs', 'buy' => 18500, 'sell' => 21000, 'stock' => 0, 'min' => 5],
            ['sku' => 'SKU-SSU-011', 'barcode' => '899100210666', 'name' => 'Susu Kental Manis 370g', 'cat' => 'Telur & Susu', 'unit' => 'pcs', 'buy' => 10500, 'sell' => 12500, 'stock' => 6, 'min' => 8],
            ['sku' => 'SKU-MIN-020', 'barcode' => '899100210777', 'name' => 'Aqua 600ml', 'cat' => 'Mie & Minuman', 'unit' => 'botol', 'buy' => 2500, 'sell' => 4000, 'stock' => 48, 'min' => 12],
            ['sku' => 'SKU-MIN-021', 'barcode' => '899100210888', 'name' => 'Teh Botol Sosro 350ml', 'cat' => 'Mie & Minuman', 'unit' => 'botol', 'buy' => 3500, 'sell' => 5000, 'stock' => 40, 'min' => 12],
            ['sku' => 'SKU-SBN-031', 'barcode' => '899100210999', 'name' => 'Sunlight 750ml', 'cat' => 'Rumah Tangga', 'unit' => 'pouch', 'buy' => 16000, 'sell' => 19500, 'stock' => 14, 'min' => 6],
            ['sku' => 'SKU-SBN-032', 'barcode' => '899100211000', 'name' => 'Pepsodent 190g', 'cat' => 'Rumah Tangga', 'unit' => 'pcs', 'buy' => 12500, 'sell' => 15500, 'stock' => 12, 'min' => 5],
            ['sku' => 'SKU-GRM-003', 'barcode' => '899100211011', 'name' => 'Garam Beryodium 500g', 'cat' => 'Minyak & Bumbu', 'unit' => 'bungkus', 'buy' => 2500, 'sell' => 4000, 'stock' => 60, 'min' => 15],
            ['sku' => 'SKU-MIE-015', 'barcode' => '899100211022', 'name' => 'Sarden ABC 155g', 'cat' => 'Mie & Minuman', 'unit' => 'pcs', 'buy' => 8500, 'sell' => 11000, 'stock' => 22, 'min' => 8],
            ['sku' => 'SKU-TLR-009', 'barcode' => '899100211033', 'name' => 'Ultra Milk 1L', 'cat' => 'Telur & Susu', 'unit' => 'kotak', 'buy' => 17000, 'sell' => 20000, 'stock' => 9, 'min' => 6],
            ['sku' => 'SKU-BRS-005', 'barcode' => '899100211044', 'name' => 'Beras Maknyus 5kg', 'cat' => 'Beras & Pokok', 'unit' => 'karung', 'buy' => 62000, 'sell' => 70000, 'stock' => 16, 'min' => 6],
            ['sku' => 'SKU-MYK-006', 'barcode' => '899100211055', 'name' => 'Minyak Goreng Sania 2L', 'cat' => 'Minyak & Bumbu', 'unit' => 'pouch', 'buy' => 31000, 'sell' => 35000, 'stock' => 20, 'min' => 8],
            ['sku' => 'SKU-SSU-012', 'barcode' => '899100211066', 'name' => 'Keju Cheddar 170g', 'cat' => 'Telur & Susu', 'unit' => 'pcs', 'buy' => 15500, 'sell' => 18500, 'stock' => 10, 'min' => 4],
        ];

        $products = collect();
        foreach ($productRows as $row) {
            $product = Product::firstOrCreate(['sku' => $row['sku']], [
                'barcode' => $row['barcode'],
                'name' => $row['name'],
                'category_id' => $categories[$row['cat']]->id,
                'unit' => $row['unit'],
                'buy_price' => $row['buy'],
                'sell_price' => $row['sell'],
                'stock' => $row['stock'],
                'minimum_stock' => $row['min'],
                'is_active' => true,
            ]);
            $products->push($product);
        }

        if (Sale::query()->exists()) {
            return;
        }

        $cashiers = [$dewi, $rina, $budi];
        $methods = ['cash', 'qris', 'cash', 'transfer'];
        $today = Carbon::today();

        for ($daysAgo = 13; $daysAgo >= 0; $daysAgo--) {
            $day = $today->copy()->subDays($daysAgo);
            $count = $daysAgo === 0 ? 5 : mt_rand(3, 5);
            for ($seq = 1; $seq <= $count; $seq++) {
                $hour = 8 + (int) floor(($seq - 1) * (10 / max($count, 1))) + mt_rand(0, 1);
                $minute = mt_rand(0, 59);
                $time = $day->copy()->setTime(min($hour, 20), $minute);
                $cashier = $cashiers[($daysAgo + $seq) % count($cashiers)];
                $method = $methods[($daysAgo + $seq) % count($methods)];

                $picked = $products->random(mt_rand(1, 3))->values();
                $subtotal = 0;
                $lines = [];
                foreach ($picked as $product) {
                    $qty = mt_rand(1, 2);
                    $line = (float) $product->sell_price * $qty;
                    $subtotal += $line;
                    $lines[] = ['product' => $product, 'qty' => $qty, 'line' => $line];
                }
                $discount = ($seq === 2 && $daysAgo % 3 === 0) ? 1000 : 0;
                $total = $subtotal - $discount;
                $paid = $method === 'cash' ? (ceil($total / 5000) * 5000) : $total;
                $change = $paid - $total;
                $invoice = 'TRX-'.$day->format('Ymd').'-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);

                $sale = Sale::create([
                    'user_id' => $cashier->id,
                    'invoice_number' => $invoice,
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'total' => $total,
                    'paid' => $paid,
                    'change' => $change,
                    'payment_method' => $method,
                ]);
                DB::table('sales')->where('id', $sale->id)->update(['created_at' => $time, 'updated_at' => $time]);

                foreach ($lines as $line) {
                    $sale->items()->create([
                        'product_id' => $line['product']->id,
                        'product_name' => $line['product']->name,
                        'unit_name' => $line['product']->unit,
                        'quantity' => $line['qty'],
                        'conversion_factor' => 1,
                        'base_quantity' => $line['qty'],
                        'unit_price' => $line['product']->sell_price,
                        'cost_price' => $line['product']->buy_price,
                        'subtotal' => $line['line'],
                    ]);
                    $movement = StockMovement::create([
                        'product_id' => $line['product']->id,
                        'user_id' => $cashier->id,
                        'type' => 'sale',
                        'quantity' => -$line['qty'],
                        'stock_after' => max(0, $line['product']->stock - $line['qty']),
                        'reference_type' => Sale::class,
                        'reference_id' => $sale->id,
                        'note' => "Penjualan {$invoice}",
                    ]);
                    DB::table('stock_movements')->where('id', $movement->id)->update(['created_at' => $time, 'updated_at' => $time]);
                }
            }
        }

        $purchasePlan = [
            [1, 0, $products[0], 24],
            [2, 1, $products[1], 12],
            [4, 2, $products[3], 15],
            [6, 0, $products[4], 8],
        ];
        foreach ($purchasePlan as [$daysAgo, $supplierIndex, $product, $qty]) {
            $date = $today->copy()->subDays($daysAgo);
            $prefix = 'PO-'.$date->format('Ymd').'-';
            $seq = Purchase::where('invoice_number', 'like', $prefix.'%')->count() + 1;
            $invoice = $prefix.str_pad((string) $seq, 2, '0', STR_PAD_LEFT);
            $total = (float) $product->buy_price * $qty;
            $purchase = Purchase::create([
                'supplier_id' => $suppliers[$supplierIndex]->id,
                'user_id' => $rina->id,
                'invoice_number' => $invoice,
                'purchased_at' => $date->toDateString(),
                'subtotal' => $total,
                'total' => $total,
            ]);
            $purchase->items()->create([
                'product_id' => $product->id,
                'unit_name' => $product->unit,
                'quantity' => $qty,
                'conversion_factor' => 1,
                'base_quantity' => $qty,
                'buy_price' => $product->buy_price,
                'subtotal' => $total,
            ]);
            $movement = StockMovement::create([
                'product_id' => $product->id,
                'user_id' => $rina->id,
                'type' => 'purchase',
                'quantity' => $qty,
                'stock_after' => $product->stock,
                'reference_type' => Purchase::class,
                'reference_id' => $purchase->id,
                'note' => "Pembelian {$invoice}",
            ]);
            DB::table('stock_movements')->where('id', $movement->id)->update([
                'created_at' => $date->copy()->setTime(14, 10),
                'updated_at' => $date->copy()->setTime(14, 10),
            ]);
        }

        $adjustment = StockMovement::create([
            'product_id' => $products[3]->id,
            'user_id' => $budi->id,
            'type' => 'adjustment',
            'quantity' => -2,
            'stock_after' => $products[3]->stock,
            'note' => 'Telur pecah saat bongkar',
        ]);
        DB::table('stock_movements')->where('id', $adjustment->id)->update([
            'created_at' => $today->copy()->setTime(11, 45),
            'updated_at' => $today->copy()->setTime(11, 45),
        ]);

        $expenses = [
            [$today->copy()->subDays(2), 'Kemasan', 'Kantong plastik & kertas struk', 250000, $rina],
            [$today->copy()->subDays(2), 'Utilitas', 'Token listrik toko bulan Desember', 850000, $rina],
            [$today->copy()->subDays(6), 'Operasional', 'Ongkos bongkar muat beras', 350000, $budi],
            [$today->copy()->subDays(3), 'Operasional', 'Transportasi belanja ke pasar', 125000, $budi],
        ];
        foreach ($expenses as [$date, $category, $description, $amount, $user]) {
            $expense = Expense::create([
                'user_id' => $user->id,
                'category' => $category,
                'description' => $description,
                'amount' => $amount,
                'spent_at' => $date->toDateString(),
            ]);
            DB::table('expenses')->where('id', $expense->id)->update([
                'created_at' => $date->copy()->setTime(16, 0),
                'updated_at' => $date->copy()->setTime(16, 0),
            ]);
        }

        $latestSale = Sale::latest('id')->first();
        $logRows = [
            [$dewi->id, 'sale.completed', 'menyelesaikan transaksi '.($latestSale?->invoice_number ?? 'TRX'), 'Aktivitas Transaksi • Total Rp '.number_format((float) ($latestSale?->total ?? 0), 0, ',', '.').' ('.($latestSale?->payment_method === 'qris' ? 'QRIS' : ($latestSale?->payment_method === 'transfer' ? 'Transfer' : 'Tunai')).')', $today->copy()->setTime(19, 32)],
            [$budi->id, 'stock.adjustment', 'mengubah stok Telur Ayam Negeri 1kg', 'Perubahan Stok • Penyesuaian -2 kg (Telur pecah saat bongkar)', $today->copy()->setTime(11, 45)],
            [$rina->id, 'product.updated', 'memperbarui harga jual Beras Pandan Wangi 5kg', 'Perubahan Data Produk • Rp 72.000 → Rp 74.000', $today->copy()->setTime(9, 15)],
            [$rina->id, 'purchase.created', 'mencatat pembelian '.($purchasePlan ? 'PO-'.$today->copy()->subDay()->format('Ymd').'-01' : 'PO'), 'Pembelian • 24 karung Beras Pandan Wangi 5kg dari PT Sumber Makmur Jaya', $today->copy()->subDay()->setTime(14, 10)],
            [$rina->id, 'expense.created', 'mencatat pengeluaran Utilitas', 'Pengeluaran • Rp 850.000 (Token listrik toko bulan Desember)', $today->copy()->subDays(2)->setTime(16, 0)],
            [$budi->id, 'user.created', 'menambahkan pengguna Dewi Lestari', 'Manajemen Pengguna • Role Kasir', $today->copy()->subDays(3)->setTime(10, 20)],
        ];
        foreach ($logRows as [$userId, $action, $title, $detail, $time]) {
            $log = ActivityLog::create([
                'user_id' => $userId,
                'action' => $action,
                'metadata' => ['title' => $title, 'detail' => $detail],
            ]);
            DB::table('activity_logs')->where('id', $log->id)->update(['created_at' => $time, 'updated_at' => $time]);
        }
    }
}
