<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('stock_opnames', 'date')) {
            Schema::table('stock_opnames', function (Blueprint $table) {
                $table->date('date')->nullable()->after('item_id')->index();
            });
        }

        // Backfill date for any existing records
        $existing = DB::table('stock_opnames')->whereNull('date')->get();
        foreach ($existing as $row) {
            $month = str_pad($row->month, 2, '0', STR_PAD_LEFT);
            DB::table('stock_opnames')
                ->where('id', $row->id)
                ->update(['date' => "{$row->year}-{$month}-01"]);
        }

        // First create index on warehouse_id so foreign key constraint is satisfied when unique_opname_period is dropped
        Schema::table('stock_opnames', function (Blueprint $table) {
            $table->unique(['warehouse_id', 'item_id', 'date'], 'unique_stock_opnames_daily');
        });

        Schema::table('stock_opnames', function (Blueprint $table) {
            $table->dropUnique('unique_opname_period');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_opnames', function (Blueprint $table) {
            $table->unique(['warehouse_id', 'item_id', 'month', 'year'], 'unique_opname_period');
            $table->dropUnique('unique_stock_opnames_daily');
            $table->dropColumn('date');
        });
    }
};
