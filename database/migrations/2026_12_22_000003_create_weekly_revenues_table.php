<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_revenues', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->unsignedTinyInteger('minggu_ke');
            $table->date('tanggal_cutoff');
            $table->enum('segmen', ['PUBLIK', 'PLN']);
            $table->decimal('carry_over', 18, 2)->default(0);
            $table->decimal('new_revenue', 18, 2)->default(0);
            $table->decimal('recurring_des', 18, 2)->default(0);
            $table->decimal('baa_open', 18, 2)->default(0);
            $table->decimal('so_open', 18, 2)->default(0);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(['tahun', 'bulan', 'minggu_ke', 'segmen']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_revenues');
    }
};
