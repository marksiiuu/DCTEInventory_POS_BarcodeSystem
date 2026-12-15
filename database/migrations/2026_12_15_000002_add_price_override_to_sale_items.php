<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            if (! Schema::hasColumn('sale_items', 'original_unit_price')) {
                $table->decimal('original_unit_price', 10, 2)->nullable()->after('unit_price');
            }
            if (! Schema::hasColumn('sale_items', 'price_overridden')) {
                $table->boolean('price_overridden')->default(false)->after('original_unit_price');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            if (Schema::hasColumn('sale_items', 'price_overridden')) {
                $table->dropColumn('price_overridden');
            }
            if (Schema::hasColumn('sale_items', 'original_unit_price')) {
                $table->dropColumn('original_unit_price');
            }
        });
    }
};
