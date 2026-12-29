<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('potensi_publiks', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('nomor')->nullable();
            $table->string('pic', 150)->nullable();
            $table->string('segmen_lokasi', 255)->nullable();
            $table->string('project')->nullable();
            $table->text('target')->nullable();
            $table->string('priority', 100)->nullable();
            $table->text('potensi_revenue_teks_asli')->nullable();
            $table->decimal('nominal_revenue', 18, 2)->default(0);
            $table->string('satuan_periode', 100)->nullable();
            $table->decimal('estimasi_revenue_2027', 18, 2)->default(0);
            $table->date('report_date')->nullable();
            $table->date('next_report')->nullable();
            $table->string('progress_status', 150)->nullable();
            $table->text('next_to_do')->nullable();
            $table->text('issue')->nullable();
            $table->json('raw_data');
            $table->timestamps();

            $table->index('pic');
            $table->index('progress_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('potensi_publiks');
    }
};
