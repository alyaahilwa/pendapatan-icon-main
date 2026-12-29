<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['pln_aktifs', 'publik_aktifs'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) use ($tableName): void {
                $table->id();
                $table->string('service_id', 150)->nullable();
                $table->string('customer_id', 100)->nullable();
                $table->string('customer_name')->nullable();
                $table->decimal('harga_pelanggan', 18, 2)->default(0);
                $table->string('sales', 150)->nullable();
                $table->string('nama_produk', 255)->nullable();
                $table->date('tanggal_aktivasi')->nullable();
                $table->date('tanggal_akhir_kontrak')->nullable();
                $table->string('segmen_customer', 150)->nullable();
                if ($tableName === 'publik_aktifs') {
                    $table->string('konfirm_2027', 20)->nullable();
                }
                $table->json('raw_data');
                $table->timestamps();

                $table->index('customer_id');
                $table->index('sales');
                $table->index('tanggal_akhir_kontrak');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('publik_aktifs');
        Schema::dropIfExists('pln_aktifs');
    }
};
