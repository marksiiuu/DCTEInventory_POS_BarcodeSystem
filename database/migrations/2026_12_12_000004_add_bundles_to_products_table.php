<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'is_bundle')) {
                $table->boolean('is_bundle')->default(false)->after('condition_notes');
            }
        });

        if (! Schema::hasTable('product_bundles')) {
            Schema::create('product_bundles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('bundle_product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('component_product_id')->constrained('products')->cascadeOnDelete();
                $table->unsignedInteger('quantity')->default(1);
                $table->timestamps();
                $table->unique(['bundle_product_id', 'component_product_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_bundles');

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'is_bundle')) {
                $table->dropColumn('is_bundle');
            }
        });
    }
};