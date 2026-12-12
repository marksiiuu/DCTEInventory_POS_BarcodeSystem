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
                $table->enum('condition', ['new', 'pre_owned'])->default('new')->index()->after('description');
            }
            if (! Schema::hasColumn('products', 'condition_notes')) {
                $table->text('condition_notes')->nullable()->after('condition');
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
                $table->dropColumn('condition');
            }
        });
    }
};