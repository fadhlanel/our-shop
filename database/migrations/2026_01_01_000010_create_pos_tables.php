<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id(); $table->string('name')->unique(); $table->string('description')->nullable(); $table->timestamps();
        });
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('phone')->nullable(); $table->text('address')->nullable(); $table->timestamps();
        });
        Schema::create('products', function (Blueprint $table) {
            $table->id(); $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete(); $table->string('sku')->unique(); $table->string('name'); $table->string('unit', 30)->default('pcs'); $table->decimal('buy_price', 15, 2)->default(0); $table->decimal('sell_price', 15, 2); $table->unsignedInteger('stock')->default(0); $table->unsignedInteger('minimum_stock')->default(5); $table->boolean('is_active')->default(true); $table->timestamps(); $table->index(['name', 'is_active']);
        });
        Schema::create('purchases', function (Blueprint $table) {
            $table->id(); $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('user_id')->constrained()->restrictOnDelete(); $table->string('invoice_number')->unique(); $table->date('purchased_at'); $table->decimal('total', 15, 2); $table->timestamps();
        });
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id(); $table->foreignId('purchase_id')->constrained()->cascadeOnDelete(); $table->foreignId('product_id')->constrained()->restrictOnDelete(); $table->unsignedInteger('quantity'); $table->decimal('buy_price', 15, 2); $table->decimal('subtotal', 15, 2); $table->index(['purchase_id', 'product_id']);
        });
        Schema::create('sales', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->restrictOnDelete(); $table->string('invoice_number')->unique(); $table->decimal('subtotal', 15, 2); $table->decimal('discount', 15, 2)->default(0); $table->decimal('total', 15, 2); $table->decimal('paid', 15, 2); $table->decimal('change', 15, 2); $table->string('payment_method', 30)->default('cash'); $table->timestamps(); $table->index('created_at');
        });
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id(); $table->foreignId('sale_id')->constrained()->cascadeOnDelete(); $table->foreignId('product_id')->constrained()->restrictOnDelete(); $table->string('product_name'); $table->unsignedInteger('quantity'); $table->decimal('unit_price', 15, 2); $table->decimal('subtotal', 15, 2); $table->index(['sale_id', 'product_id']);
        });
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id(); $table->foreignId('product_id')->constrained()->restrictOnDelete(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $table->string('type', 20); $table->integer('quantity'); $table->unsignedInteger('stock_after'); $table->nullableMorphs('reference'); $table->text('note')->nullable(); $table->timestamps(); $table->index(['product_id', 'created_at']);
        });
        Schema::create('expenses', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->restrictOnDelete(); $table->string('description'); $table->decimal('amount', 15, 2); $table->date('spent_at'); $table->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); $table->string('action'); $table->string('subject_type')->nullable(); $table->unsignedBigInteger('subject_id')->nullable(); $table->json('metadata')->nullable(); $table->ipAddress('ip_address')->nullable(); $table->timestamps(); $table->index(['subject_type', 'subject_id']);
        });
    }
    public function down(): void { foreach (['activity_logs','expenses','stock_movements','sale_items','sales','purchase_items','purchases','products','suppliers','categories'] as $table) Schema::dropIfExists($table); }
};
