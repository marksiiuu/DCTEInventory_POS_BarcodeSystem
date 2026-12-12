<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pc_bundles', function (Blueprint $table) {
            $table->id();
            $table->string('bundle_code', 32)->unique();
            $table->string('name', 150);
            $table->string('condition', 20)->default('brand_new');
            $table->decimal('selling_price', 12, 2);
            $table->string('image_path')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pc_bundle_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pc_bundle_id')->constrained('pc_bundles')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products');
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();

            $table->unique(['pc_bundle_id', 'product_id']);
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->change();
            if (! Schema::hasColumn('sale_items', 'pc_bundle_id')) {
                $table->foreignId('pc_bundle_id')->nullable()->after('product_id')->constrained('pc_bundles')->nullOnDelete();
            }
            if (! Schema::hasColumn('sale_items', 'condition')) {
                $table->string('condition', 20)->default('brand_new')->after('product_code');
            }
            if (! Schema::hasColumn('sale_items', 'bundle_components')) {
                $table->json('bundle_components')->nullable()->after('subtotal');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            if (Schema::hasColumn('sale_items', 'bundle_components')) {
                $table->dropColumn('bundle_components');
            }
            if (Schema::hasColumn('sale_items', 'condition')) {
                $table->dropColumn('condition');
            }
            if (Schema::hasColumn('sale_items', 'pc_bundle_id')) {
                $table->dropConstrainedForeignId('pc_bundle_id');
            }
        });

        Schema::dropIfExists('pc_bundle_items');
        Schema::dropIfExists('pc_bundles');
    }
};
