<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competitor_price_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('competitor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('market_id')->nullable()->constrained()->nullOnDelete();
            $table->date('recorded_date');
            $table->string('our_price_type', 40)->default('umum');
            $table->unsignedBigInteger('our_price')->default(0);
            $table->unsignedBigInteger('competitor_price')->default(0);
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['recorded_date', 'item_id', 'competitor_id'], 'cph_date_item_comp_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competitor_price_histories');
    }
};
