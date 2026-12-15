<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            if (! Schema::hasColumn('sale_items', 'original_unit_price')) {
                $table->decimal('original_unit_price', 12, 2)->nullable()->after('unit_price');
            }
            if (! Schema::hasColumn('sale_items', 'override_unit_price')) {
                $table->decimal('override_unit_price', 12, 2)->nullable()->after('original_unit_price');
            }
            if (! Schema::hasColumn('sale_items', 'override_reason')) {
                $table->string('override_reason', 255)->nullable()->after('override_unit_price');
            }
            if (! Schema::hasColumn('sale_items', 'overridden_by')) {
                $table->foreignId('overridden_by')->nullable()->after('override_reason')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('sale_items', 'final_price')) {
                $table->decimal('final_price', 12, 2)->nullable()->after('subtotal');
            }
            if (! Schema::hasColumn('sale_items', 'warranty_start_date')) {
                $table->date('warranty_start_date')->nullable()->after('warranty_days');
            }
            if (! Schema::hasColumn('sale_items', 'warranty_end_date')) {
                $table->date('warranty_end_date')->nullable()->after('warranty_start_date');
            }
        });

        DB::table('sale_items')->whereNull('original_unit_price')->update([
            'original_unit_price' => DB::raw('unit_price'),
        ]);
        DB::table('sale_items')->whereNull('final_price')->update([
            'final_price' => DB::raw('subtotal'),
        ]);

        Schema::table('audit_logs', function (Blueprint $table) {
            if (! Schema::hasColumn('audit_logs', 'sale_id')) {
                $table->foreignId('sale_id')->nullable()->after('user_id')->constrained('sales')->nullOnDelete();
            }
            if (! Schema::hasColumn('audit_logs', 'sale_item_id')) {
                $table->foreignId('sale_item_id')->nullable()->after('sale_id')->constrained('sale_items')->nullOnDelete();
            }
            if (! Schema::hasColumn('audit_logs', 'old_price')) {
                $table->decimal('old_price', 12, 2)->nullable()->after('description');
            }
            if (! Schema::hasColumn('audit_logs', 'new_price')) {
                $table->decimal('new_price', 12, 2)->nullable()->after('old_price');
            }
            if (! Schema::hasColumn('audit_logs', 'reason')) {
                $table->string('reason', 255)->nullable()->after('new_price');
            }
        });

        if (Schema::hasTable('permissions') && Schema::hasTable('roles')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $perm = Permission::firstOrCreate(['name' => 'override price', 'guard_name' => 'web']);
            foreach (['Admin', 'Manager', 'Cashier'] as $roleName) {
                $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
                $role->givePermissionTo($perm);
            }
        }
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            if (Schema::hasColumn('audit_logs', 'sale_item_id')) {
                $table->dropConstrainedForeignId('sale_item_id');
            }
            if (Schema::hasColumn('audit_logs', 'sale_id')) {
                $table->dropConstrainedForeignId('sale_id');
            }
            foreach (['old_price', 'new_price', 'reason'] as $col) {
                if (Schema::hasColumn('audit_logs', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('sale_items', function (Blueprint $table) {
            if (Schema::hasColumn('sale_items', 'overridden_by')) {
                $table->dropConstrainedForeignId('overridden_by');
            }
            foreach ([
                'override_unit_price',
                'override_reason',
                'final_price',
                'warranty_start_date',
                'warranty_end_date',
            ] as $col) {
                if (Schema::hasColumn('sale_items', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
