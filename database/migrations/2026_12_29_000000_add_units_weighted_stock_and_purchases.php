<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('stock_mode', 20)->default('unit')->after('unit');
            $table->decimal('weight_per_piece', 10, 2)->nullable()->after('stock_mode');
            $table->decimal('avg_cost', 15, 2)->default(0)->after('buy_price');
        });

        Schema::create('product_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50);
            $table->decimal('conversion_factor', 15, 4)->default(1);
            $table->boolean('is_base')->default(false);
            $table->decimal('sell_price', 15, 2)->default(0);
            $table->decimal('buy_price', 15, 2)->nullable();
            $table->string('barcode')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['product_id', 'name']);
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->foreignId('product_unit_id')->nullable()->after('product_id')->constrained('product_units')->nullOnDelete();
            $table->string('unit_name', 50)->nullable()->after('product_name');
            $table->decimal('conversion_factor', 15, 4)->default(1)->after('quantity');
            $table->unsignedInteger('base_quantity')->default(0)->after('conversion_factor');
            $table->decimal('cost_price', 15, 2)->default(0)->after('unit_price');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropForeign(['supplier_id']);
        });
        Schema::table('purchases', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->change();
            $table->decimal('subtotal', 15, 2)->default(0)->after('purchased_at');
            $table->decimal('discount', 15, 2)->default(0)->after('subtotal');
            $table->decimal('extra_cost', 15, 2)->default(0)->after('discount');
            $table->boolean('extra_cost_in_stock')->default(false)->after('extra_cost');
            $table->string('source', 20)->default('supplier')->after('extra_cost_in_stock');
            $table->text('note')->nullable()->after('source');
            $table->string('receipt_path')->nullable()->after('note');
            $table->foreign('supplier_id')->references('id')->on('suppliers')->nullOnDelete();
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->foreignId('product_unit_id')->nullable()->after('product_id')->constrained('product_units')->nullOnDelete();
            $table->string('unit_name', 50)->nullable()->after('product_unit_id');
            $table->decimal('conversion_factor', 15, 4)->default(1)->after('quantity');
            $table->unsignedInteger('base_quantity')->default(0)->after('conversion_factor');
        });

        // Backfill base units and weighted cost for existing products.
        $products = DB::table('products')->get();
        foreach ($products as $product) {
            DB::table('products')->where('id', $product->id)->update(['avg_cost' => $product->buy_price]);

            $exists = DB::table('product_units')->where('product_id', $product->id)->exists();
            if (!$exists) {
                DB::table('product_units')->insert([
                    'product_id' => $product->id,
                    'name' => $product->unit,
                    'conversion_factor' => 1,
                    'is_base' => true,
                    'sell_price' => $product->sell_price,
                    'buy_price' => $product->buy_price,
                    'barcode' => $product->barcode,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        DB::table('sale_items')->update([
            'conversion_factor' => 1,
            'base_quantity' => DB::raw('quantity'),
        ]);
        DB::statement('UPDATE sale_items SET unit_name = (SELECT unit FROM products WHERE products.id = sale_items.product_id), cost_price = (SELECT buy_price FROM products WHERE products.id = sale_items.product_id)');

        DB::table('purchase_items')->update([
            'conversion_factor' => 1,
            'base_quantity' => DB::raw('quantity'),
        ]);
        DB::statement('UPDATE purchase_items SET unit_name = (SELECT unit FROM products WHERE products.id = purchase_items.product_id)');
        DB::table('purchases')->update(['subtotal' => DB::raw('total')]);
    }

    public function down(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_unit_id');
            $table->dropColumn(['unit_name', 'conversion_factor', 'base_quantity']);
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropForeign(['supplier_id']);
        });
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn(['subtotal', 'discount', 'extra_cost', 'extra_cost_in_stock', 'source', 'note', 'receipt_path']);
            $table->foreign('supplier_id')->references('id')->on('suppliers')->nullOnDelete();
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_unit_id');
            $table->dropColumn(['unit_name', 'conversion_factor', 'base_quantity', 'cost_price']);
        });

        Schema::dropIfExists('product_units');

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['stock_mode', 'weight_per_piece', 'avg_cost']);
        });
    }
};
