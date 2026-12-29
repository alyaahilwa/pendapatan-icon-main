<?php

namespace Tests\Feature;

use App\Models\BaaOpen;
use App\Models\ImportBatch;
use App\Models\LkTransaction;
use App\Models\PlnAktif;
use App\Models\Sale;
use App\Models\SalesPerformance;
use App\Models\SoOpen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_endpoint_returns_calculated_scenarios_and_ranks_by_optimism(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pimpinan']));
        $batch = ImportBatch::query()->create([
            'source_filename' => 'sales.xlsx',
            'file_hash' => str_repeat('a', 64),
            'row_counts' => [],
            'status' => 'completed',
            'file_size' => 100,
        ]);

        LkTransaction::query()->create([
            'tahun' => 2026,
            'bulan' => 1,
            'segmen' => 'PLN',
            'sales' => 'AHMAD YUDIAPURA',
            'grand_total' => '8560000000.00',
            'import_batch_id' => $batch->id,
            'raw_data' => [],
        ]);
        LkTransaction::query()->create([
            'tahun' => 2026,
            'bulan' => 2,
            'segmen' => 'PLN',
            'sales' => 'AHMAD YUDIAPURA',
            'grand_total' => '8600000000.00',
            'import_batch_id' => $batch->id,
            'raw_data' => [],
        ]);
        LkTransaction::query()->create([
            'tahun' => 2026,
            'bulan' => 3,
            'segmen' => 'PLN',
            'sales' => 'AHMAD YUDIAPURA',
            'grand_total' => '8500000000.00',
            'import_batch_id' => $batch->id,
            'raw_data' => [],
        ]);
        PlnAktif::query()->create([
            'sales' => 'AHMAD YUDIAPURA',
            'harga_pelanggan' => '15.00',
            'import_batch_id' => $batch->id,
            'raw_data' => [],
        ]);
        BaaOpen::query()->create([
            'sales' => 'AHMAD YUDIAPURA',
            'segmen' => 'PLN',
            'selisih' => '2270700.00',
            'import_batch_id' => $batch->id,
            'raw_data' => [],
        ]);
        foreach ([
            'ANISA SALSABILA' => '8000000000.00',
            'ANTON SAJALI EDIANTO' => '7000000000.00',
            'AYU SARTIKA' => '6000000000.00',
            'ELIO CESAR HUTAGAOL' => '5000000000.00',
            'JERI MIHELMI' => '4000000000.00',
            'SILA SARIANI' => '3000000000.00',
        ] as $salesName => $amount) {
            BaaOpen::query()->create([
                'sales' => $salesName,
                'segmen' => 'PLN',
                'selisih' => $amount,
                'import_batch_id' => $batch->id,
                'raw_data' => [],
            ]);
        }
        SoOpen::query()->create([
            'sales' => 'AHMAD YUDIAPURA',
            'segmen' => 'PLN',
            'selisih' => '0.01',
            'import_batch_id' => $batch->id,
            'raw_data' => [],
        ]);
        SoOpen::query()->create([
            'sales' => '-',
            'segmen' => 'PLN',
            'selisih' => '75.00',
            'import_batch_id' => $batch->id,
            'raw_data' => [],
        ]);

        $allSalesResponse = $this->getJson('/api/sales-performance?tahun=2026&bulan=1&frekuensi=bulanan&segmen=PLN&scenario=optimism')
            ->assertOk()
            ->assertJsonCount(17, 'rows')
            ->assertJsonCount(17, 'composition')
            ->assertJsonCount(5, 'top_sales')
            ->assertJsonPath('rows.0.nama_sales', 'AHMAD YUDIAPURA')
            ->assertJsonPath('rows.0.as_is', '8560000000.00')
            ->assertJsonPath('rows.0.recurring', '15.00')
            ->assertJsonPath('rows.0.most_likely', '8562270700.00')
            ->assertJsonPath('rows.0.optimism', '8562270700.01')
            ->assertJsonPath('composition.0.realisasi', '8560000000.00')
            ->assertJsonPath('composition.0.baa_open', '2270700.00')
            ->assertJsonPath('composition.0.so_open', '0.01')
            ->assertJsonPath('composition.0.total_optimism', '8562270700.01')
            ->assertJsonPath('composition.0.shares.baa_open', 0.0265)
            ->assertJsonPath('composition_totals.total_optimism', '41562270700.01')
            ->assertJsonPath('pipeline_open.baa_open', '33002270700.00')
            ->assertJsonPath('pipeline_open.so_open', '0.01')
            ->assertJsonPath('trend.periods.1.delta_nominal', '40000000.00')
            ->assertJsonPath('trend.periods.1.direction', 'up')
            ->assertJsonPath('trend.periods.1.delta_pct', 0.4673)
            ->assertJsonPath('trend.periods.2.delta_nominal', '-100000000.00')
            ->assertJsonPath('trend.periods.2.delta_pct', -1.1628)
            ->assertJsonPath('trend.periods.2.direction', 'down')
            ->assertJsonPath('trend.highest_period.label', 'Februari')
            ->assertJsonPath('trend.lowest_period.label', 'Maret')
            ->assertJsonPath('topSales.0.nama_sales', 'AHMAD YUDIAPURA')
            ->assertJsonPath('selected_sales_rank', null)
            ->assertJsonPath('totals.optimism', '41562270700.01')
            ->assertJsonPath('totals.so_open', '0.01');
        $expectedTopSales = $allSalesResponse->json('top_sales');
        $this->assertSame(
            ['AHMAD YUDIAPURA', 'ANISA SALSABILA', 'ANTON SAJALI EDIANTO', 'AYU SARTIKA', 'ELIO CESAR HUTAGAOL'],
            array_column($expectedTopSales, 'nama_sales'),
        );
        $this->assertSame($expectedTopSales, $allSalesResponse->json('topSales'));

        $this->get('/sales?tahun=2026&bulan=1&frekuensi=bulanan&segmen=PLN')
            ->assertOk()
            ->assertSee('Sales Performance')
            ->assertSee('Most Likely')
            ->assertSee('AHMAD YUDIAPURA')
            ->assertSee('id="sales-table-search"', false)
            ->assertSee('data-sales-sort="optimism"', false)
            ->assertSee('id="sidebar-toggle"', false)
            ->assertDontSee('Pratinjau');
        $this->get('/')
            ->assertOk()
            ->assertSee('Tren Realisasi Bulanan')
            ->assertSee('Komposisi Skenario per Sales')
            ->assertSee('Rincian porsi Realisasi, BAA Open, dan SO Open tiap sales.')
            ->assertSee('Pipeline Open (BAA & SO) ditampilkan terpisah dan tidak memengaruhi hitungan naik/turun bulanan.')
            ->assertSee('data-sales-composition-bar-wrap', false)
            ->assertDontSee('Grafik A ·')
            ->assertDontSee('Grafik B ·');

        $allSalesAsIsResponse = $this->getJson('/api/sales-performance?tahun=2026&bulan=1&frekuensi=bulanan&segmen=PLN&scenario=as_is')
            ->assertOk()
            ->assertJsonPath('selected_sales_rank', null);
        $this->assertSame($expectedTopSales, $allSalesAsIsResponse->json('top_sales'));

        $selectedTopSalesResponse = $this->getJson('/api/sales-performance?tahun=2026&bulan=1&frekuensi=bulanan&segmen=PLN&sales=AHMAD%20YUDIAPURA&scenario=optimism')
            ->assertOk()
            ->assertJsonCount(1, 'composition')
            ->assertJsonPath('selected_sales_rank', null);
        $this->assertSame($expectedTopSales, $selectedTopSalesResponse->json('top_sales'));

        $selectedOptimismResponse = $this->getJson('/api/sales-performance?tahun=2026&bulan=1&frekuensi=bulanan&segmen=PLN&sales=SILA%20SARIANI&scenario=optimism')
            ->assertOk()
            ->assertJsonCount(1, 'rows')
            ->assertJsonCount(1, 'composition')
            ->assertJsonCount(5, 'top_sales')
            ->assertJsonPath('composition.0.total_optimism', '3000000000.00')
            ->assertJsonPath('composition.0.shares.baa_open', 100)
            ->assertJsonPath('trend.periods', [])
            ->assertJsonPath('selected_sales_rank.rank', 7)
            ->assertJsonPath('selected_sales_rank.nama_sales', 'SILA SARIANI')
            ->assertJsonPath('selected_sales_rank.optimism', '3000000000.00')
            ->assertJsonPath('selected_sales_rank.as_is', '0.00');
        $this->assertSame($expectedTopSales, $selectedOptimismResponse->json('top_sales'));
        $this->assertSame($expectedTopSales, $selectedOptimismResponse->json('topSales'));

        $selectedAsIsResponse = $this->getJson('/api/sales-performance?tahun=2026&bulan=1&frekuensi=bulanan&segmen=PLN&sales=SILA%20SARIANI&scenario=as_is')
            ->assertOk()
            ->assertJsonCount(1, 'composition')
            ->assertJsonCount(5, 'top_sales')
            ->assertJsonPath('composition.0.shares.baa_open', null);
        $this->assertSame($expectedTopSales, $selectedAsIsResponse->json('top_sales'));
    }

    public function test_sales_endpoint_requires_authentication_and_valid_filters(): void
    {
        $this->getJson('/api/sales-performance')->assertUnauthorized();

        $this->actingAs(User::factory()->create(['role' => 'pimpinan']))
            ->getJson('/api/sales-performance?segmen=INVALID&scenario=broken')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['segmen', 'scenario']);
    }

    public function test_top_five_still_contains_five_sales_when_optimism_values_are_zero(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pimpinan']));

        $this->getJson('/api/sales-performance?tahun=2026&frekuensi=mingguan')
            ->assertOk()
            ->assertJsonCount(5, 'top_sales')
            ->assertJsonCount(5, 'topSales')
            ->assertJsonPath('selected_sales_rank', null)
            ->assertJsonPath('trend.periods', [])
            ->assertJsonPath('trend.highest_period', null)
            ->assertJsonPath('pipeline_open.baa_open', '0.00');
    }

    public function test_weekly_trend_uses_recorded_weeks_and_does_not_distribute_pipeline(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pimpinan']));
        $sale = Sale::query()->create([
            'nama_sales' => 'AHMAD YUDIAPURA',
            'status' => 'AKTIF',
        ]);
        $batch = ImportBatch::query()->create([
            'source_filename' => 'weekly.xlsx',
            'file_hash' => str_repeat('b', 64),
            'row_counts' => [],
            'status' => 'completed',
            'file_size' => 100,
        ]);

        LkTransaction::query()->create([
            'tahun' => 2026,
            'bulan' => 1,
            'segmen' => 'PLN',
            'sales' => 'AHMAD YUDIAPURA',
            'grand_total' => '999.99',
            'import_batch_id' => $batch->id,
            'raw_data' => [],
        ]);
        SoOpen::query()->create([
            'sales' => 'AHMAD YUDIAPURA',
            'segmen' => 'PLN',
            'selisih' => '20.00',
            'import_batch_id' => $batch->id,
            'raw_data' => [],
        ]);
        SalesPerformance::query()->create([
            'tahun' => 2026,
            'bulan' => 1,
            'minggu_ke' => 1,
            'sale_id' => $sale->id,
            'segmen' => 'PLN',
            'realisasi' => '0.00',
        ]);
        SalesPerformance::query()->create([
            'tahun' => 2026,
            'bulan' => 1,
            'minggu_ke' => 2,
            'sale_id' => $sale->id,
            'segmen' => 'PLN',
            'realisasi' => '100.00',
        ]);

        $this->getJson('/api/sales-performance?tahun=2026&frekuensi=mingguan&segmen=PLN&sales=AHMAD%20YUDIAPURA&scenario=optimism')
            ->assertOk()
            ->assertJsonCount(2, 'trend.periods')
            ->assertJsonPath('trend.periods.1.period', '2026-01-W02')
            ->assertJsonPath('trend.periods.1.delta_nominal', '100.00')
            ->assertJsonPath('trend.periods.1.delta_pct', null)
            ->assertJsonPath('trend.periods.1.direction', 'up')
            ->assertJsonPath('pipeline_open.baa_open', '0.00')
            ->assertJsonPath('pipeline_open.so_open', '20.00')
            ->assertJsonPath('composition.0.total_optimism', '120.00');
    }
}
