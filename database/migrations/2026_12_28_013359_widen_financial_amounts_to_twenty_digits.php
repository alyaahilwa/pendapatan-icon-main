<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->changePrecision(20);
    }

    public function down(): void
    {
        $this->changePrecision(18);
    }

    private function changePrecision(int $precision): void
    {
        $amountColumns = [
            'revenue_targets' => ['target_nominal'],
            'lk_transactions' => ['grand_total'],
            'pln_aktifs' => ['harga_pelanggan'],
            'publik_aktifs' => ['harga_pelanggan'],
            'baa_opens' => ['harga_lama', 'harga_baru', 'selisih'],
            'so_opens' => ['harga_lama', 'harga_baru', 'selisih'],
            'potensi_publiks' => ['nominal_revenue', 'estimasi_revenue_2027'],
            'weekly_revenues' => ['carry_over', 'new_revenue', 'recurring_des', 'baa_open', 'so_open'],
            'sales_performances' => ['realisasi', 'recurring_des', 'baa_open', 'so_open'],
        ];

        foreach ($amountColumns as $tableName => $columns) {
            Schema::table($tableName, function (Blueprint $table) use ($columns, $precision): void {
                foreach ($columns as $columnName) {
                    $column = $table->decimal($columnName, total: $precision, places: 2);

                    if ($columnName !== 'target_nominal') {
                        $column->default('0.00');
                    }

                    $column->change();
                }
            });
        }
    }
};
