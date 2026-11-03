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
        Schema::table('productions', function (Blueprint $table) {
            $table->unsignedBigInteger('raw_item_id')->nullable()->change();
            $table->decimal('raw_quantity', 12, 2)->default(0)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('productions', function (Blueprint $table) {
            $table->unsignedBigInteger('raw_item_id')->nullable(false)->change();
            $table->integer('raw_quantity')->default(null)->nullable(false)->change();
        });
    }
};

