<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_settings', function (Blueprint $blueprint) {
            $blueprint->string('logo_path')->nullable()->after('receipt_footer');
        });
    }

    public function down(): void
    {
        Schema::table('store_settings', function (Blueprint $blueprint) {
            $blueprint->dropColumn('logo_path');
        });
    }
};
