<?php

namespace Tests\Feature;

use App\Models\BaaOpen;
use App\Models\LkTransaction;
use App\Models\PlnAktif;
use App\Models\PotensiPublik;
use App\Models\PublikAktif;
use App\Models\SalesAlias;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_is_accessible_to_guest_viewers_and_admin_pages_require_login(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Executive Summary')
            ->assertSee('Login Admin')
            ->assertSee('viewer-navbar', false)
            ->assertDontSee('id="primary-sidebar"', false);

        $this->get('/admin/upload-excel')->assertRedirect(route('login'));
        $this->get('/kelola-data')->assertRedirect(route('login'));

        $this->getJson('/dashboard/data')
            ->assertOk()
            ->assertJsonStructure([
                'filters' => ['tahun', 'frekuensi', 'segmen'],
                'summary' => ['metrics', 'totalRow', 'series', 'topSales'],
            ]);
    }

    public function test_only_admin_can_manage_imports_and_revenue_targets(): void
    {
        $pimpinan = User::factory()->create(['role' => 'pimpinan']);
        $this->actingAs($pimpinan)
            ->get('/admin/upload-excel')
            ->assertForbidden();
        $this->get('/admin/target-rkap')->assertForbidden();
        $this->get('/riwayat-upload')->assertForbidden();
        $this->get('/kelola-data')->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/admin/target-rkap')
            ->assertOk()
            ->assertSee('Kelola target pendapatan');
    }

    public function test_admin_target_submission_upserts_period_and_segment(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $payload = [
            'frekuensi' => 'bulanan',
            'periode_mulai' => '2026-03-19',
            'segmen' => 'PLN',
            'target_nominal' => '125000.50',
        ];

        $this->post('/admin/target-rkap', $payload)
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->post('/admin/target-rkap', [...$payload, 'target_nominal' => '150000.00'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('revenue_targets', 3);
        $this->assertDatabaseHas('revenue_targets', [
            'frekuensi' => 'bulanan',
            'periode_mulai' => '2026-03-01',
            'tahun' => 2026,
            'bulan' => 3,
            'segmen' => 'PLN',
            'target_nominal' => '150000.00',
        ]);
    }

    public function test_admin_can_manage_aliases_settings_upload_history_and_annual_targets(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get('/kelola-data')->assertOk()->assertSee('Normalisasi nama sales');
        $this->get('/riwayat-upload')->assertOk()->assertSee('Riwayat impor workbook');
        $this->get('/target-tahunan')->assertOk()->assertSee('Kelola target pendapatan');

        $this->post('/admin/kelola-data/sales-aliases', [
            'alias' => '  Ahmad   Yudi ',
            'nama_kanonis' => 'AHMAD YUDIAPURA',
            'pic' => 'PIC Utama',
        ])->assertRedirect()->assertSessionHas('success');

        $this->put('/admin/kelola-data/settings', [
            'co_retention_pct' => '85',
            'nr_probability_pct' => '75',
            'pipeline_value_column' => 'harga_baru',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('sales_aliases', [
            'alias' => 'AHMAD YUDI',
            'nama_kanonis' => 'AHMAD YUDIAPURA',
            'pic' => 'PIC Utama',
        ]);
        $this->assertDatabaseHas('app_settings', ['key' => 'co_retention_pct', 'value' => '85']);
        $this->assertDatabaseHas('app_settings', ['key' => 'nr_probability_pct', 'value' => '75']);
        $this->assertDatabaseHas('app_settings', ['key' => 'pipeline_value_column', 'value' => 'harga_baru']);
    }

    public function test_admin_can_add_and_delete_canonical_sales_names(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->post('/admin/kelola-data/sales', [
            'nama_sales' => '  Budi   Santoso ',
            'pic' => 'SBU Sumbagsel',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('sales_aliases', [
            'alias' => 'BUDI SANTOSO',
            'nama_kanonis' => 'BUDI SANTOSO',
            'pic' => 'SBU Sumbagsel',
            'aktif' => true,
        ]);

        $this->getJson('/api/sales-performance')
            ->assertOk()
            ->assertJsonFragment(['nama_sales' => 'BUDI SANTOSO']);

        $record = SalesAlias::query()->where('alias', 'BUDI SANTOSO')->firstOrFail();

        $this->delete('/admin/kelola-data/sales/'.$record->id)
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('sales_aliases', ['alias' => 'BUDI SANTOSO']);
    }

    public function test_only_admin_can_use_preview_mode_and_pimpinan_cannot_see_admin_switcher(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post('/admin/pratinjau', ['mode' => 'internal'])
            ->assertRedirect();
        $this->get('/')->assertOk()
            ->assertSee('Pengguna Internal (pratinjau)')
            ->assertDontSee('Admin Area');

        $this->actingAs(User::factory()->create(['role' => 'pimpinan']))
            ->get('/sales')
            ->assertOk()
            ->assertDontSee('Pratinjau');
        $this->post('/admin/pratinjau', ['mode' => 'admin'])->assertForbidden();
    }

    public function test_requested_dashboard_and_admin_pages_render_without_imported_rows(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        foreach ([
            '/',
            '/segmen/pln',
            '/segmen/publik',
            '/sales',
            '/laporan',
            '/upload',
            '/riwayat-upload',
            '/kelola-data',
            '/target-tahunan',
        ] as $uri) {
            $this->get($uri)->assertOk();
        }

        $this->getJson('/api/sales-performance')->assertOk();
        $this->getJson('/dashboard/data')->assertOk();
    }

    public function test_segment_pages_show_only_the_selected_segment_and_its_detail_tables(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pimpinan']));

        LkTransaction::create([
            'tahun' => 2026,
            'bulan' => 1,
            'segmen' => 'PLN',
            'segmenicon' => 'UNIT PLN TEST',
            'co_nr' => 'CO',
            'icon_product' => 'KONEKTIVITAS PLN',
            'grand_total' => '100.00',
            'raw_data' => [],
        ]);
        PlnAktif::create(['harga_pelanggan' => '50.00', 'raw_data' => []]);
        PublikAktif::create(['harga_pelanggan' => '10.00', 'raw_data' => []]);
        BaaOpen::create([
            'id_pa' => 'PA-PLN-1',
            'segmen' => 'PLN',
            'nama_pelanggan' => 'Pelanggan PLN',
            'selisih' => '5.00',
            'raw_data' => [],
        ]);
        PotensiPublik::create([
            'project' => 'Project Publik Test',
            'pic' => 'PIC Test',
            'segmen_lokasi' => 'Palembang',
            'priority' => 'High',
            'nominal_revenue' => '200.00',
            'satuan_periode' => 'Bulanan',
            'estimasi_revenue_2027' => '300.00',
            'progress_status' => 'Prospecting',
            'raw_data' => [],
        ]);

        $this->get('/segmen/pln')
            ->assertOk()
            ->assertSee('Top Unit / Entitas PLN')
            ->assertSee('UNIT PLN TEST')
            ->assertSee('PA-PLN-1')
            ->assertSee('ESTIMASI CO PLN 2027 (RP)')
            ->assertDontSee('POTENSI NR PUBLIK 2027 (RP)');

        $this->get('/segmen/publik')
            ->assertOk()
            ->assertSee('Project Publik Test')
            ->assertSee('POTENSI NR PUBLIK 2027 (RP)')
            ->assertSee('TOTAL PROYEKSI PUBLIK 2027 (RP)')
            ->assertSee('Prospecting')
            ->assertDontSee('Top Unit / Entitas PLN');
    }
}
