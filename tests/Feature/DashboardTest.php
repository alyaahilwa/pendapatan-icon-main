<?php

namespace Tests\Feature;

use App\Models\BaaOpen;
use App\Models\LkTransaction;
use App\Models\PlnAktif;
use App\Models\PublikAktif;
use App\Models\RevenueTarget;
use App\Models\Sale;
use App\Models\SalesPerformance;
use App\Models\SoOpen;
use App\Models\User;
use App\Models\WeeklyRevenue;
use App\Services\DashboardMetricService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create(['role' => 'pimpinan']));
    }

    public function test_dashboard_and_performance_render_with_no_imported_data(): void
    {
        $this->travelTo('2026-01-15 12:00:00');
        RevenueTarget::query()->delete();

        $this->assertSame([2026], app(DashboardMetricService::class)->availableYears());

        $this->get('/')
            ->assertOk();

        $this->get('/performa-sales')
            ->assertOk()
            ->assertSee('Ringkasan Performa Sales')
            ->assertSee('Top 5 Sales')
            ->assertSee('Belum ada data sales pada filter ini.');
    }

    public function test_dashboard_calculates_realization_asis_forecast_and_targets_by_segment(): void
    {
        LkTransaction::create([
            'tahun' => 2026,
            'bulan' => 1,
            'segmen' => 'PLN',
            'grand_total' => '150.25',
            'raw_data' => [],
        ]);
        LkTransaction::create([
            'tahun' => 2026,
            'bulan' => 4,
            'segmen' => 'PLN',
            'grand_total' => '-50.25',
            'raw_data' => [],
        ]);
        LkTransaction::create([
            'tahun' => 2026,
            'bulan' => 3,
            'segmen' => 'PUBLIK',
            'grand_total' => '200.00',
            'raw_data' => [],
        ]);
        LkTransaction::create([
            'tahun' => 2026,
            'bulan' => 12,
            'segmen' => 'PUBLIK',
            'grand_total' => '999.00',
            'raw_data' => [],
        ]);
        PlnAktif::create(['harga_pelanggan' => '20.00', 'raw_data' => []]);
        PublikAktif::create(['harga_pelanggan' => '30.00', 'raw_data' => []]);
        BaaOpen::create([
            'segmen' => 'PLN',
            'selisih' => '5.00',
            'raw_data' => [],
        ]);
        BaaOpen::create([
            'segmen' => 'PUBLIK',
            'selisih' => '10.00',
            'raw_data' => [],
        ]);
        SoOpen::create([
            'segmen' => 'PLN',
            'selisih' => '2.00',
            'raw_data' => [],
        ]);
        SoOpen::create([
            'segmen' => 'PUBLIK',
            'selisih' => '-3.00',
            'raw_data' => [],
        ]);
        RevenueTarget::query()->where('tahun', 2026)->where('segmen', 'PLN')->update(['target_nominal' => '64320000000.00']);
        RevenueTarget::query()->where('tahun', 2026)->where('segmen', 'PUBLIK')->update(['target_nominal' => '114700000000.00']);

        $summary = app(DashboardMetricService::class)->revenueSummary(2026);
        $this->assertSame('179020000000.00', $summary['summary_cards']['target_gabungan']);
        $this->assertSame('114700000000.00', $summary['summary_cards']['target_publik']);
        $this->assertSame('64320000000.00', $summary['summary_cards']['target_pln']);
        $this->assertSame($summary['total']['as_is'], $summary['summary_cards']['as_is']);
        $this->assertSame($summary['total']['prognosis'], $summary['summary_cards']['prognosis']);
        $this->assertEqualsWithDelta(
            (float) $summary['total']['as_is'] / 179020000000 * 100,
            (float) $summary['total']['persen_as_is'],
            0.0001,
        );
        $this->assertEqualsWithDelta(
            (float) $summary['total']['prognosis'] / 179020000000 * 100,
            (float) $summary['total']['persen_pencapaian'],
            0.0001,
        );
        $this->get('/?tahun=2026')
            ->assertOk()
            ->assertSee('TARGET GABUNGAN 2026 (RP)')
            ->assertSee('Publik Rp 114,70 M + PLN Rp 64,32 M')
            ->assertSee('title="Rp 179.020.000.000,00"', false);

        $this->get('/?tahun=2026&bulan=4')
            ->assertOk()
            ->assertSee('Realisasi Jan s.d. April')
            ->assertSee('Rp 100,00')
            ->assertSee('Rp 200,00')
            ->assertSee('Rp 300,00')
            ->assertSee('Rp 350,00')
            ->assertSee('Rp 364,00')
            ->assertSee('Realisasi Jan s.d. April');

        $this->get('/segmen/pln?tahun=2026&bulan=4')
            ->assertOk()
            ->assertSee('Dashboard Segmen PLN')
            ->assertSee('Rp 100,00')
            ->assertDontSee('Rp 200,00');

        $this->get('/?tahun=2026&segmen=PLN')
            ->assertOk()
            ->assertSee('Realisasi Segmen PLN')
            ->assertDontSee('Realisasi Gabungan');
    }

    public function test_public_segment_dashboard_renders_with_its_annual_cutoff(): void
    {
        $this->get('/segmen/publik?tahun=2026')
            ->assertOk()
            ->assertSee('Dashboard Segmen PUBLIK');
    }

    public function test_sales_table_uses_all_source_sheets_and_legacy_weekly_reports_still_render(): void
    {
        LkTransaction::create([
            'tahun' => 2026,
            'bulan' => 3,
            'segmen' => 'PLN',
            'grand_total' => '100.00',
            'sales' => 'ELIO CESAR HUTAGAOL',
            'raw_data' => [],
        ]);
        PlnAktif::create([
            'harga_pelanggan' => '25.00',
            'sales' => 'ELIO CESAR HUTAGAOL',
            'raw_data' => [],
        ]);
        PublikAktif::create([
            'harga_pelanggan' => '15.00',
            'sales' => 'ELIO CESAR HUTAGAOL',
            'raw_data' => [],
        ]);
        BaaOpen::create([
            'segmen' => 'PLN',
            'selisih' => '10.00',
            'sales' => 'ELIO CESAR HUTAGAOL',
            'raw_data' => [],
        ]);
        SoOpen::create([
            'segmen' => 'PLN',
            'selisih' => '5.00',
            'sales' => 'ELIO CESAR HUTAGAOL',
            'raw_data' => [],
        ]);
        Sale::create(['nama_sales' => 'Report Sales', 'status' => 'AKTIF']);
        $sale = Sale::query()->where('nama_sales', 'Report Sales')->firstOrFail();
        SalesPerformance::create([
            'tahun' => 2026,
            'bulan' => 4,
            'minggu_ke' => 1,
            'sale_id' => $sale->id,
            'segmen' => 'PUBLIK',
            'realisasi' => '275.00',
            'recurring_des' => '25.00',
            'baa_open' => '10.00',
            'so_open' => '5.00',
        ]);
        WeeklyRevenue::create([
            'tahun' => 2026,
            'bulan' => 4,
            'minggu_ke' => 1,
            'tanggal_cutoff' => '2026-04-07',
            'segmen' => 'PUBLIK',
            'carry_over' => '100.00',
            'new_revenue' => '175.00',
        ]);

        $this->get('/performa-sales?tahun=2026')
            ->assertOk()
            ->assertSee('ELIO CESAR HUTAGAOL')
            ->assertSee('Recurring')
            ->assertSee('Rp 40,00')
            ->assertSee('Prognosa s.d. Des 2026')
            ->assertSee('Rp 155,00');

        $this->get('/laporan?frekuensi=mingguan&tahun=2026')
            ->assertOk()
            ->assertSee('Minggu 1')
            ->assertSee('Rp 275,00');
    }
}
