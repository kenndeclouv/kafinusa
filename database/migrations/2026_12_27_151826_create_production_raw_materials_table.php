<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_raw_materials', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('production_id')->index();
            $table->unsignedBigInteger('raw_item_id')->index();
            $table->decimal('raw_quantity', 12, 3)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('production_raw_materials');
    }
};
