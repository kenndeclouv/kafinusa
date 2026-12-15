<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipment_petis_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_plan_id')->constrained('shipment_plans')->cascadeOnDelete();
            $table->unsignedInteger('batch_number')->default(1);
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->date('return_date')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['shipment_plan_id', 'batch_number', 'item_id'], 'shipment_petis_returns_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipment_petis_returns');
    }
};
