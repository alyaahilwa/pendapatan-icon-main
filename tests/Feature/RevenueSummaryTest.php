<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\BaaOpen;
use App\Models\LkTransaction;
use App\Models\PlnAktif;
use App\Models\PotensiPublik;
use App\Models\PublikAktif;
use App\Models\RevenueTarget;
use App\Models\SoOpen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RevenueSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_api_returns_segment_calculations_and_server_aggregates(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pimpinan']));
        RevenueTarget::query()->where('tahun', 2026)->where('segmen', 'PLN')->update(['target_nominal' => '300.00']);
        RevenueTarget::query()->where('tahun', 2026)->where('segmen', 'PUBLIK')->update(['target_nominal' => '500.00']);
        AppSetting::query()->whereKey('co_retention_pct')->update(['value' => '50']);
        AppSetting::query()->whereKey('nr_probability_pct')->update(['value' => '75']);

        LkTransaction::create([
            'tahun' => 2026,
            'bulan' => 1,
            'segmen' => 'PLN',
            'grand_total' => '100.25',
            'raw_data' => [],
        ]);
        LkTransaction::create([
            'tahun' => 2026,
            'bulan' => 2,
            'segmen' => 'PUBLIK',
            'grand_total' => '200.00',
            'raw_data' => [],
        ]);
        PlnAktif::create(['harga_pelanggan' => '20.00', 'raw_data' => []]);
        PublikAktif::create(['harga_pelanggan' => '30.00', 'raw_data' => []]);
        BaaOpen::create(['segmen' => 'PLN', 'selisih' => '5.00', 'raw_data' => []]);
        BaaOpen::create(['segmen' => 'PUBLIK', 'selisih' => '10.00', 'raw_data' => []]);
        SoOpen::create(['segmen' => 'PLN', 'selisih' => '2.00', 'raw_data' => []]);
        SoOpen::create(['segmen' => 'PUBLIK', 'selisih' => '-3.00', 'raw_data' => []]);
        PotensiPublik::create([
            'nominal_revenue' => '25.00',
            'estimasi_revenue_2027' => '40.00',
            'raw_data' => [],
        ]);

        $response = $this->getJson('/api/v1/revenue-summary?year=2026');

        $response->assertOk()
            ->assertJsonPath('year', 2026)
            ->assertJsonPath('summary_cards.target_publik', '500.00')
            ->assertJsonPath('summary_cards.as_is', '350.25')
            ->assertJsonPath('summary_cards.prognosis', '364.25')
            ->assertJsonPath('summary_cards.estimasi_co_2027', '300.00')
            ->assertJsonPath('summary_cards.potensi_nr_publik_2027', '30.00')
            ->assertJsonPath('summary_cards.total_proyeksi_publik_2027', '330.00')
            ->assertJsonPath('monthly_summary.cutoff.month', 2)
            ->assertJsonPath('monthly_summary.actual_total', '300.25')
            ->assertJsonPath('monthly_summary.recurring_total', '500.00')
            ->assertJsonPath('segments.0.as_is', '120.25')
            ->assertJsonPath('segments.0.prognosis', '127.25')
            ->assertJsonPath('segments.0.gap_target', '172.75')
            ->assertJsonPath('segments.1.as_is', '230.00')
            ->assertJsonPath('segments.1.prognosis', '237.00')
            ->assertJsonPath('segments.1.gap_target', '263.00')
            ->assertJsonPath('total.prognosis', '364.25')
            ->assertJsonPath('total.gap_target', '435.75');
    }

    public function test_2027_cards_are_null_when_projection_sources_are_unavailable(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pimpinan']));

        $this->getJson('/api/v1/revenue-summary?year=2026')
            ->assertOk()
            ->assertJsonPath('summary_cards.estimasi_co_2027', null)
            ->assertJsonPath('summary_cards.potensi_nr_publik_2027', null)
            ->assertJsonPath('summary_cards.total_proyeksi_publik_2027', null);
    }

    public function test_summary_api_allows_guest_viewer_and_validates_year(): void
    {
        $this->getJson('/api/v1/revenue-summary')
            ->assertOk()
            ->assertJsonStructure(['year', 'summary_cards', 'segments', 'total', 'monthly_summary', 'segment_monthly_summaries']);

        $this->getJson('/api/v1/revenue-summary?year=1800')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('year');
    }

    public function test_executive_dashboard_renders_kpis_segment_cards_and_annual_recap(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pimpinan']));

        $this->get('/?tahun=2026')
            ->assertOk()
            ->assertSee('Executive Summary')
            ->assertSee('TARGET GABUNGAN 2026 (RP)')
            ->assertSee('ESTIMASI CO 2027 / SETAHUN (RP)')
            ->assertSee('Segmen PLN')
            ->assertSee('Segmen Publik')
            ->assertSee('Rekapitulasi Gabungan (Total)')
            ->assertSee('Sales Performance')
            ->assertSee('Top 5 Sales')
            ->assertSee('/api/v1/revenue-summary');
    }

    public function test_public_target_card_uses_empty_value_when_no_annual_target_exists(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pimpinan']));
        RevenueTarget::query()->where('tahun', 2026)->where('segmen', 'PUBLIK')->delete();

        $this->getJson('/api/v1/revenue-summary?year=2026')
            ->assertOk()
            ->assertJsonPath('summary_cards.target_publik', null);
    }
}
