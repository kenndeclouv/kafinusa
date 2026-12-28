<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_price_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->string('price_type', 50)->default('umum');
            $table->unsignedBigInteger('old_price')->nullable();
            $table->unsignedBigInteger('new_price')->default(0);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['item_id', 'created_at'], 'iph_item_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_price_histories');
    }
};
