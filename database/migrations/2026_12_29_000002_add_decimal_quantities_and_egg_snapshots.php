<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->decimal('quantity', 15, 3)->change();
            $table->unsignedInteger('rack_count')->nullable()->after('base_quantity');
            $table->unsignedInteger('piece_count')->nullable()->after('rack_count');
            $table->decimal('avg_piece_weight', 10, 2)->nullable()->after('piece_count');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->decimal('quantity', 15, 3)->change();
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->unsignedInteger('quantity')->change();
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropColumn(['rack_count', 'piece_count', 'avg_piece_weight']);
            $table->unsignedInteger('quantity')->change();
        });
    }
};
