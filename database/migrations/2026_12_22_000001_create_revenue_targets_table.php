<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revenue_targets', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->enum('segmen', ['PUBLIK', 'PLN']);
            $table->decimal('target_nominal', 18, 2);
            $table->timestamps();

            $table->unique(['tahun', 'segmen']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revenue_targets');
    }
};
