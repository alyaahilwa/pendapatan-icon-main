<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['baa_opens', 'so_opens'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table): void {
                $table->id();
                $table->string('id_pa', 150)->nullable();
                $table->string('nama_pelanggan')->nullable();
                $table->string('layanan', 255)->nullable();
                $table->decimal('harga_lama', 18, 2)->default(0);
                $table->decimal('harga_baru', 18, 2)->default(0);
                $table->decimal('selisih', 18, 2)->default(0);
                $table->enum('segmen', ['PLN', 'PUBLIK']);
                $table->string('sales', 150)->nullable();
                $table->json('raw_data');
                $table->timestamps();

                $table->index('id_pa');
                $table->index('segmen');
                $table->index('sales');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('so_opens');
        Schema::dropIfExists('baa_opens');
    }
};
