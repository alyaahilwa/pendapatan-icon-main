<?php

use App\Support\Decimal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const SOURCE_TABLES = [
        'lk_transactions' => ['grand_total'],
        'pln_aktifs' => ['harga_pelanggan'],
        'publik_aktifs' => ['harga_pelanggan'],
        'baa_opens' => ['harga_lama', 'harga_baru', 'selisih'],
        'so_opens' => ['harga_lama', 'harga_baru', 'selisih'],
        'potensi_publiks' => ['nominal_revenue', 'estimasi_revenue_2027'],
    ];

    private const IMPORT_INDEX_COLUMNS = [
        'lk_transactions' => ['tahun', 'bulan', 'segmen'],
        'pln_aktifs' => ['segmen', 'sales'],
        'publik_aktifs' => ['segmen', 'sales'],
        'baa_opens' => ['segmen', 'sales'],
        'so_opens' => ['segmen', 'sales'],
        'potensi_publiks' => ['report_date', 'segmen'],
    ];

    public function up(): void
    {
        $this->assertFinancialValuesFit();
        $this->renameImportTablesAndColumns();
        $this->createDashboardSupportTables();
        $this->changeFinancialPrecision(18);
        $this->addTargetMonth();
        $this->populateExistingBatchMetadata();
        $this->seedSalesAliases();
    }

    public function down(): void
    {
        $this->removeTargetMonth();
        $this->dropDashboardSupportTables();
        $this->restoreFinancialPrecision(20);
        $this->restoreImportTablesAndColumns();
    }

    private function assertFinancialValuesFit(): void
    {
        $columns = [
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

        foreach ($columns as $tableName => $columnNames) {
            foreach ($columnNames as $columnName) {
                $maximum = DB::table($tableName)
                    ->selectRaw('MAX(ABS('.DB::getQueryGrammar()->wrap($columnName).')) AS maximum')
                    ->value('maximum');

                if ($maximum !== null && Decimal::compare((string) $maximum, '9999999999999999.99') > 0) {
                    throw new LogicException("{$tableName}.{$columnName} contains values too large for DECIMAL(18,2).");
                }
            }
        }
    }

    private function renameImportTablesAndColumns(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('excel_imports', function (Blueprint $table): void {
                $table->dropForeign('excel_imports_imported_by_foreign');
            });
        }
        Schema::rename('excel_imports', 'import_batches');

        Schema::table('import_batches', function (Blueprint $table): void {
            $table->dropUnique('excel_imports_file_hash_unique');
            $table->index('file_hash', 'import_batches_file_hash_index');
            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('imported_by', 'import_batches_imported_by_foreign')
                    ->references('id')->on('users')->nullOnDelete();
            }
            $table->string('status', 20)->default('completed');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->json('rows_read')->nullable();
            $table->json('rows_stored')->nullable();
            $table->json('rows_skipped')->nullable();
            $table->json('anomalies')->nullable();
            $table->json('sheet_totals')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
        });

        foreach (self::IMPORT_INDEX_COLUMNS as $tableName => $columns) {
            if (DB::getDriverName() !== 'sqlite') {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->dropForeign(['import_id']);
                });
            }
            Schema::table($tableName, function (Blueprint $table) use ($columns): void {
                $table->dropIndex(['import_id', ...$columns]);
                $table->renameColumn('import_id', 'import_batch_id');
            });
            Schema::table($tableName, function (Blueprint $table) use ($tableName, $columns): void {
                $table->index(['import_batch_id', ...$columns]);
                if (DB::getDriverName() !== 'sqlite') {
                    $table->foreign('import_batch_id', $tableName.'_import_batch_id_foreign')
                        ->references('id')->on('import_batches')->nullOnDelete();
                }
            });
        }
    }

    private function createDashboardSupportTables(): void
    {
        Schema::create('sales_aliases', function (Blueprint $table): void {
            $table->id();
            $table->string('alias', 150)->unique();
            $table->string('nama_kanonis', 150)->index();
            $table->string('pic', 150)->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('app_settings', function (Blueprint $table): void {
            $table->string('key', 100)->primary();
            $table->text('value');
            $table->string('label', 150);
            $table->timestamps();
        });

        DB::table('app_settings')->insert([
            ['key' => 'co_retention_pct', 'value' => '100', 'label' => 'Retensi CO (%)', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'nr_probability_pct', 'value' => '100', 'label' => 'Probabilitas NR (%)', 'created_at' => now(), 'updated_at' => now()],
            ['key' => 'pipeline_value_column', 'value' => 'selisih', 'label' => 'Kolom nilai BAA/SO Open', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    private function changeFinancialPrecision(int $precision): void
    {
        $columns = [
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

        foreach ($columns as $tableName => $columnNames) {
            Schema::table($tableName, function (Blueprint $table) use ($columnNames, $precision, $tableName): void {
                foreach ($columnNames as $columnName) {
                    $column = $table->decimal($columnName, total: $precision, places: 2);
                    if ($tableName !== 'revenue_targets') {
                        $column->default('0.00');
                    }
                    $column->change();
                }
            });
        }
    }

    private function addTargetMonth(): void
    {
        Schema::table('revenue_targets', function (Blueprint $table): void {
            $table->unsignedTinyInteger('bulan')->nullable()->after('tahun');
            $table->index(['tahun', 'bulan', 'segmen']);
        });

        DB::table('revenue_targets')
            ->select(['id', 'frekuensi', 'periode_mulai'])
            ->orderBy('id')
            ->chunkById(500, function ($targets): void {
                foreach ($targets as $target) {
                    $month = $target->frekuensi === 'tahunan' || $target->periode_mulai === null
                        ? null
                        : CarbonImmutable::parse($target->periode_mulai)->month;

                    DB::table('revenue_targets')->where('id', $target->id)->update(['bulan' => $month]);
                }
            });
    }

    private function populateExistingBatchMetadata(): void
    {
        foreach (DB::table('import_batches')->orderBy('id')->get() as $batch) {
            $counts = json_decode((string) $batch->row_counts, true);
            $counts = is_array($counts) ? $counts : [];
            $totals = [];

            foreach (self::SOURCE_TABLES as $tableName => $amountColumns) {
                $sheetName = match ($tableName) {
                    'lk_transactions' => 'LK',
                    'pln_aktifs' => 'PLN Aktif',
                    'publik_aktifs' => 'Publik Aktif',
                    'baa_opens' => 'List BAA Open',
                    'so_opens' => 'SO Open',
                    default => 'Potensi Publik',
                };
                $totals[$sheetName] = [];
                foreach ($amountColumns as $amountColumn) {
                    $totals[$sheetName][$amountColumn] = (string) (DB::table($tableName)
                        ->where('import_batch_id', $batch->id)
                        ->selectRaw('COALESCE(SUM('.DB::getQueryGrammar()->wrap($amountColumn).'), 0) AS total')
                        ->value('total') ?? '0.00');
                }
            }

            $now = $batch->created_at ?? now();
            DB::table('import_batches')->where('id', $batch->id)->update([
                'status' => 'completed',
                'rows_read' => json_encode($counts),
                'rows_stored' => json_encode($counts),
                'rows_skipped' => json_encode([]),
                'anomalies' => json_encode([]),
                'sheet_totals' => json_encode($totals),
                'started_at' => $now,
                'completed_at' => $now,
            ]);
        }
    }

    private function seedSalesAliases(): void
    {
        foreach (config('excel_mapping.canonical_sales', []) as $canonicalName) {
            DB::table('sales_aliases')->insertOrIgnore([
                'alias' => Str::upper(trim($canonicalName)),
                'nama_kanonis' => Str::upper(trim($canonicalName)),
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach (config('excel_mapping.default_sales_aliases', []) as $alias => $canonicalName) {
            DB::table('sales_aliases')->insertOrIgnore([
                'alias' => Str::upper(trim($alias)),
                'nama_kanonis' => Str::upper(trim($canonicalName)),
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $latestBatchId = DB::table('import_batches')->max('id');
        if ($latestBatchId === null) {
            return;
        }

        $canonicalNames = DB::table('lk_transactions')
            ->where('import_batch_id', $latestBatchId)
            ->whereNotNull('sales')
            ->whereRaw("TRIM(sales) NOT IN ('', '-')")
            ->selectRaw('DISTINCT UPPER(TRIM(sales)) AS canonical_name')
            ->orderBy('canonical_name')
            ->pluck('canonical_name');

        foreach ($canonicalNames as $name) {
            DB::table('sales_aliases')->insertOrIgnore([
                'alias' => $name,
                'nama_kanonis' => $name,
                'aktif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function removeTargetMonth(): void
    {
        Schema::table('revenue_targets', function (Blueprint $table): void {
            $table->dropIndex(['tahun', 'bulan', 'segmen']);
            $table->dropColumn('bulan');
        });
    }

    private function dropDashboardSupportTables(): void
    {
        Schema::dropIfExists('app_settings');
        Schema::dropIfExists('sales_aliases');
    }

    private function restoreFinancialPrecision(int $precision): void
    {
        $this->changeFinancialPrecision($precision);
    }

    private function restoreImportTablesAndColumns(): void
    {
        foreach (self::IMPORT_INDEX_COLUMNS as $tableName => $columns) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName, $columns): void {
                if (DB::getDriverName() !== 'sqlite') {
                    $table->dropForeign($tableName.'_import_batch_id_foreign');
                }
                $table->dropIndex(['import_batch_id', ...$columns]);
                $table->renameColumn('import_batch_id', 'import_id');
            });
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->index(
                    $tableName === 'lk_transactions' ? ['import_id', 'tahun', 'bulan', 'segmen']
                        : ($tableName === 'potensi_publiks' ? ['import_id', 'report_date', 'segmen'] : ['import_id', 'segmen', 'sales']),
                );
                if (DB::getDriverName() !== 'sqlite') {
                    $table->foreign('import_id', $tableName.'_import_id_foreign')
                        ->references('id')->on('excel_imports')->nullOnDelete();
                }
            });
        }

        Schema::table('import_batches', function (Blueprint $table): void {
            if (DB::getDriverName() !== 'sqlite') {
                $table->dropForeign('import_batches_imported_by_foreign');
            }
            $table->dropIndex('import_batches_file_hash_index');
            $table->dropIndex('excel_imports_created_at_index');
            $table->dropColumn([
                'status', 'file_size', 'rows_read', 'rows_stored', 'rows_skipped',
                'anomalies', 'sheet_totals', 'started_at', 'completed_at',
            ]);
        });
        Schema::rename('import_batches', 'excel_imports');
        Schema::table('excel_imports', function (Blueprint $table): void {
            $table->unique('file_hash', 'excel_imports_file_hash_unique');
            $table->index('created_at', 'excel_imports_created_at_index');
            if (DB::getDriverName() !== 'sqlite') {
                $table->foreign('imported_by', 'excel_imports_imported_by_foreign')
                    ->references('id')->on('users')->nullOnDelete();
            }
        });
    }
};
