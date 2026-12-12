<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'condition')) {
                $table->string('condition', 20)->default('brand_new')->index()->after('model');
            }
            if (! Schema::hasColumn('products', 'condition_notes')) {
                $table->string('condition_notes', 255)->nullable()->after('condition');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'condition_notes')) {
                $table->dropColumn('condition_notes');
            }
            if (Schema::hasColumn('products', 'condition')) {
                $table->dropIndex(['condition']);
                $table->dropColumn('condition');
            }
        });
    }
};
