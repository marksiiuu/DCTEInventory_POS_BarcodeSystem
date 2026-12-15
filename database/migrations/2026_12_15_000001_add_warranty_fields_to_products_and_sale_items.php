<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'warranty_days')) {
                $table->unsignedSmallInteger('warranty_days')->nullable()->after('condition_notes');
            }
            if (! Schema::hasColumn('products', 'warranty_terms')) {
                $table->text('warranty_terms')->nullable()->after('warranty_days');
            }
        });

        Schema::table('sale_items', function (Blueprint $table) {
            if (! Schema::hasColumn('sale_items', 'warranty_days')) {
                $table->unsignedSmallInteger('warranty_days')->nullable()->after('condition');
            }
            if (! Schema::hasColumn('sale_items', 'warranty_terms')) {
                $table->text('warranty_terms')->nullable()->after('warranty_days');
            }
            if (! Schema::hasColumn('sale_items', 'warranty_expires_at')) {
                $table->date('warranty_expires_at')->nullable()->after('warranty_terms');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            if (Schema::hasColumn('sale_items', 'warranty_expires_at')) {
                $table->dropColumn('warranty_expires_at');
            }
            if (Schema::hasColumn('sale_items', 'warranty_terms')) {
                $table->dropColumn('warranty_terms');
            }
            if (Schema::hasColumn('sale_items', 'warranty_days')) {
                $table->dropColumn('warranty_days');
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'warranty_terms')) {
                $table->dropColumn('warranty_terms');
            }
            if (Schema::hasColumn('products', 'warranty_days')) {
                $table->dropColumn('warranty_days');
            }
        });
    }
};
