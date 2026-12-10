<?php

use App\Services\BarcodeService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_barcodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('barcode', 50)->unique();
            $table->string('type', 20)->default(BarcodeService::TYPE_CUSTOM);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->index(['product_id', 'is_primary']);
        });

        $now = now();
        $products = DB::table('products')
            ->whereNotNull('barcode')
            ->where('barcode', '!=', '')
            ->get(['id', 'barcode']);

        foreach ($products as $product) {
            $code = trim((string) $product->barcode);
            if ($code === '') {
                continue;
            }

            DB::table('product_barcodes')->insertOrIgnore([
                'product_id' => $product->id,
                'barcode' => $code,
                'type' => BarcodeService::detectType($code),
                'is_primary' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_barcodes');
    }
};
