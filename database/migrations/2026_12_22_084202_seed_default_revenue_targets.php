<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('revenue_targets')->insertOrIgnore([
            [
                'tahun' => 2026,
                'segmen' => 'PLN',
                'target_nominal' => '64320000000.00',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'tahun' => 2026,
                'segmen' => 'PUBLIK',
                'target_nominal' => '114700000000.00',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        // Target values are operational data and are intentionally retained on rollback.
    }
};
