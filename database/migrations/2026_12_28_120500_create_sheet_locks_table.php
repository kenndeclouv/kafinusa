<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sheet_locks', function (Blueprint $table) {
            $table->id();
            $table->string('module', 40)->index(); // 'purchases', 'stock_opnames', etc.
            $table->unsignedBigInteger('warehouse_id')->index();
            $table->unsignedBigInteger('item_category_id')->index();
            $table->string('period', 10)->index(); // 'YYYY-MM'
            $table->timestamp('locked_at')->nullable();
            $table->unsignedBigInteger('locked_by')->nullable()->index();
            $table->timestamps();

            $table->unique(['module', 'warehouse_id', 'item_category_id', 'period'], 'sheet_locks_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sheet_locks');
    }
};
