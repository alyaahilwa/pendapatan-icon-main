<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lk_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedTinyInteger('bulan');
            $table->enum('segmen', ['PLN', 'PUBLIK']);
            $table->string('customer_id', 100)->nullable();
            $table->string('customer_name')->nullable();
            $table->string('sbu_name')->nullable();
            $table->string('kp_name')->nullable();
            $table->string('sbu_code', 50)->nullable();
            $table->decimal('grand_total', 18, 2)->default(0);
            $table->string('segmenicon', 100)->nullable();
            $table->string('org_dev', 100)->nullable();
            $table->string('kode_vp', 100)->nullable();
            $table->string('service_id', 150)->nullable();
            $table->string('text_id_pel', 150)->nullable();
            $table->date('tanggal_aktivasi')->nullable();
            $table->string('co_nr', 100)->nullable();
            $table->string('icon_product', 255)->nullable();
            $table->string('sales', 150)->nullable();
            $table->json('raw_data');
            $table->timestamps();

            $table->index(['tahun', 'bulan', 'segmen']);
            $table->index('customer_id');
            $table->index('service_id');
            $table->index('sales');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lk_transactions');
    }
};
