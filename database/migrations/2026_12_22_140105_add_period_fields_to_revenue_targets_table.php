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
        Schema::table('revenue_targets', function (Blueprint $table) {
            $table->string('frekuensi', 20)->default('tahunan');
            $table->date('periode_mulai')->nullable();
        });

        \Illuminate\Support\Facades\DB::table('revenue_targets')
            ->orderBy('id')
            ->chunkById(500, function ($targets): void {
                foreach ($targets as $target) {
                    \Illuminate\Support\Facades\DB::table('revenue_targets')
                        ->where('id', $target->id)
                        ->update(['periode_mulai' => sprintf('%04d-01-01', $target->tahun)]);
                }
            });

        Schema::table('revenue_targets', function (Blueprint $table): void {
            $table->dropUnique('revenue_targets_tahun_segmen_unique');
            $table->unique(['frekuensi', 'periode_mulai', 'segmen'], 'revenue_targets_period_segment_unique');
            $table->index(['tahun', 'segmen']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('revenue_targets')->where('frekuensi', '!=', 'tahunan')->exists()) {
            throw new \LogicException('Target periode selain tahunan harus dipindahkan sebelum rollback migration.');
        }

        Schema::table('revenue_targets', function (Blueprint $table): void {
            $table->dropUnique('revenue_targets_period_segment_unique');
            $table->dropIndex(['tahun', 'segmen']);
            $table->unique(['tahun', 'segmen']);
            $table->dropColumn(['frekuensi', 'periode_mulai']);
        });
    }
};
