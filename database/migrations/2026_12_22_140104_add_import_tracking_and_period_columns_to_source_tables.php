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
        foreach (['lk_transactions', 'pln_aktifs', 'publik_aktifs', 'baa_opens', 'so_opens', 'potensi_publiks'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->foreignId('import_id')->nullable()->constrained('excel_imports')->nullOnDelete();

                if (in_array($tableName, ['pln_aktifs', 'publik_aktifs'], true)) {
                    $table->string('segmen', 20)->default($tableName === 'pln_aktifs' ? 'PLN' : 'PUBLIK')->index();
                }

                if (in_array($tableName, ['baa_opens', 'so_opens'], true)) {
                    $table->date('tanggal')->nullable()->index();
                }

                if ($tableName === 'potensi_publiks') {
                    $table->string('segmen', 20)->default('PUBLIK')->index();
                    $table->string('sales', 150)->nullable()->index();
                }
            });
        }

        foreach (['baa_opens', 'so_opens'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->index(['import_id', 'segmen', 'sales']);
            });
        }

        foreach (['lk_transactions', 'pln_aktifs', 'publik_aktifs', 'potensi_publiks'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if ($tableName !== 'lk_transactions' && $tableName !== 'potensi_publiks') {
                    $table->index(['import_id', 'segmen', 'sales']);
                } elseif ($tableName === 'lk_transactions') {
                    $table->index(['import_id', 'tahun', 'bulan', 'segmen']);
                } else {
                    $table->index(['import_id', 'report_date', 'segmen']);
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['lk_transactions', 'pln_aktifs', 'publik_aktifs', 'baa_opens', 'so_opens', 'potensi_publiks'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                if ($tableName === 'lk_transactions') {
                    $table->dropIndex(['import_id', 'tahun', 'bulan', 'segmen']);
                } elseif ($tableName === 'potensi_publiks') {
                    $table->dropIndex(['import_id', 'report_date', 'segmen']);
                } else {
                    $table->dropIndex(['import_id', 'segmen', 'sales']);
                }

                $table->dropForeign(['import_id']);

                if (in_array($tableName, ['pln_aktifs', 'publik_aktifs'], true)) {
                    $table->dropIndex(['segmen']);
                    $table->dropColumn('segmen');
                }

                if (in_array($tableName, ['baa_opens', 'so_opens'], true)) {
                    $table->dropIndex(['tanggal']);
                    $table->dropColumn('tanggal');
                }

                if ($tableName === 'potensi_publiks') {
                    $table->dropIndex(['segmen']);
                    $table->dropIndex(['sales']);
                    $table->dropColumn(['segmen', 'sales']);
                }

                $table->dropColumn('import_id');
            });
        }
    }
};
