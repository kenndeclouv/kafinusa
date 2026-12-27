<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_locks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('warehouse_id')->index();
            $table->unsignedBigInteger('item_category_id')->index();
            $table->date('date')->index();
            $table->timestamp('locked_at')->nullable();
            $table->unsignedBigInteger('locked_by')->nullable()->index();
            $table->timestamps();

            $table->unique(['warehouse_id', 'item_category_id', 'date'], 'production_locks_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_locks');
    }
};
