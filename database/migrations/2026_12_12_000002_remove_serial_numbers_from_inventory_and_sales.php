<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('sale_items', 'serial_number')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->dropColumn('serial_number');
            });
        }

        Schema::dropIfExists('product_serials');
    }

    public function down(): void
    {
        if (! Schema::hasTable('product_serials')) {
            Schema::create('product_serials', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->string('serial_number')->unique();
                $table->enum('status', ['in_stock', 'sold', 'defective'])->default('in_stock');
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('sale_items', 'serial_number')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->string('serial_number')->nullable()->after('subtotal');
            });
        }
    }
};
