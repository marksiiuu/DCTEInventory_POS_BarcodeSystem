<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'warranty_value')) {
                $table->unsignedSmallInteger('warranty_value')->nullable()->after('warranty_days');
            }
            if (! Schema::hasColumn('products', 'warranty_unit')) {
                $table->string('warranty_unit', 20)->nullable()->after('warranty_value');
            }
        });

        Schema::table('pc_bundles', function (Blueprint $table) {
            if (! Schema::hasColumn('pc_bundles', 'warranty_value')) {
                $table->unsignedSmallInteger('warranty_value')->nullable()->after('description');
            }
            if (! Schema::hasColumn('pc_bundles', 'warranty_unit')) {
                $table->string('warranty_unit', 20)->nullable()->after('warranty_value');
            }
            if (! Schema::hasColumn('pc_bundles', 'warranty_days')) {
                $table->unsignedSmallInteger('warranty_days')->nullable()->after('warranty_unit');
            }
            if (! Schema::hasColumn('pc_bundles', 'warranty_terms')) {
                $table->text('warranty_terms')->nullable()->after('warranty_days');
            }
        });

        Schema::table('sale_items', function (Blueprint $table) {
            if (! Schema::hasColumn('sale_items', 'warranty_label')) {
                $table->string('warranty_label', 60)->nullable()->after('warranty_days');
            }
        });

        // Backfill older day-based warranty values so they show with the new format.
        DB::table('products')
            ->whereNull('warranty_value')
            ->whereNotNull('warranty_days')
            ->where('warranty_days', '>', 0)
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('products')->where('id', $row->id)->update([
                        'warranty_value' => $row->warranty_days,
                        'warranty_unit' => 'days',
                    ]);
                }
            });

        DB::table('sale_items')
            ->whereNull('warranty_label')
            ->whereNotNull('warranty_days')
            ->where('warranty_days', '>', 0)
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $days = (int) $row->warranty_days;
                    DB::table('sale_items')->where('id', $row->id)->update([
                        'warranty_label' => $days . ' ' . ($days === 1 ? 'Day' : 'Days'),
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            if (Schema::hasColumn('sale_items', 'warranty_label')) {
                $table->dropColumn('warranty_label');
            }
        });

        Schema::table('pc_bundles', function (Blueprint $table) {
            foreach (['warranty_terms', 'warranty_days', 'warranty_unit', 'warranty_value'] as $column) {
                if (Schema::hasColumn('pc_bundles', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('products', function (Blueprint $table) {
            foreach (['warranty_unit', 'warranty_value'] as $column) {
                if (Schema::hasColumn('products', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
