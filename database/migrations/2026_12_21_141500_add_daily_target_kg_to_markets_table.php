<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('markets', function (Blueprint $table) {
            $table->decimal('daily_target_kg', 12, 2)->default(0)->after('address');
        });

        // Target asli harian per pasar (Kg)
        $targets = [
            'wates' => 6600,
            'batu' => 17300,
            'kesamben' => 9000,
            'batu ukm' => 8500,
            'wagir' => 8100,
            'turen' => 10000,
            'singosari' => 12500,
            'blimbing' => 7000,
            'cokoliyo' => 4400,
            'gondang-legi' => 10450,
            'kebalen' => 9000,
            'wajak' => 5500,
            'lawang' => 8300,
            'dinoyo' => 9900,
            'tp-rejo' => 5000,
            'bantur' => 6000,
            'p b s' => 11000,
            'p a l' => 11000,
            'jabung' => 5000,
            'pujon' => 9500,
            'kepanjen' => 13000,
            'tajinan' => 8500,
            'kota-kota' => 6000,
            'garotan' => 5500,
            'pakisjeru' => 8400,
            'karang ploso' => 9900,
            'dono mulyo' => 6000,
            'gadang' => 11100,
            'mks' => 7900,
            'dampit' => 14000,
            'tumpang' => 9100,
            'bunul' => 6600,
            'wlingi' => 11700,
            'mdy' => 6600,
            'pakisaji' => 5600,
            'gedog' => 9300,
        ];

        $normalize = static fn (?string $value): string => preg_replace('/[\s\-_]+/', '', strtolower(trim((string) $value)));

        $normalizedTargets = [];
        foreach ($targets as $name => $kg) {
            $normalizedTargets[$normalize($name)] = $kg;
        }

        $markets = DB::table('markets')->get(['id', 'name', 'code']);
        foreach ($markets as $market) {
            $kg = $normalizedTargets[$normalize($market->name)]
                ?? $normalizedTargets[$normalize($market->code)]
                ?? null;

            if ($kg !== null) {
                DB::table('markets')
                    ->where('id', $market->id)
                    ->update(['daily_target_kg' => $kg]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('markets', function (Blueprint $table) {
            $table->dropColumn('daily_target_kg');
        });
    }
};
