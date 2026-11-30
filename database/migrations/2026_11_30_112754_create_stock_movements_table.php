<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->enum('type', ['in', 'out', 'adjustment']);
            $table->integer('quantity');                       // positive number
            $table->unsignedInteger('balance_after');
            $table->string('reason')->nullable();              // sale, defective, return, initial stock...
            $table->string('reference')->unique();             // e.g. SI-20261130-AB12
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
