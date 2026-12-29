<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_performances', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->unsignedTinyInteger('minggu_ke');
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->enum('segmen', ['PUBLIK', 'PLN']);
            $table->decimal('realisasi', 18, 2)->default(0);
            $table->decimal('recurring_des', 18, 2)->default(0);
            $table->decimal('baa_open', 18, 2)->default(0);
            $table->decimal('so_open', 18, 2)->default(0);
            $table->timestamps();

            $table->unique(['tahun', 'bulan', 'minggu_ke', 'sale_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_performances');
    }
};
