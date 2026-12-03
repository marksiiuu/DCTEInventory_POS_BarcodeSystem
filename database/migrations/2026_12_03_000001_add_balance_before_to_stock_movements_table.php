<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            // Stock level just before the movement. Stock counts ("adjustment") need it
            // to show whether units were added or removed.
            $table->unsignedInteger('balance_before')->nullable()->after('quantity');
        });

        // Fill in the rows recorded before this column existed.
        DB::table('stock_movements')->where('type', 'in')
            ->update(['balance_before' => DB::raw('balance_after - quantity')]);
        DB::table('stock_movements')->where('type', 'out')
            ->update(['balance_before' => DB::raw('balance_after + quantity')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropColumn('balance_before');
        });
    }
};
