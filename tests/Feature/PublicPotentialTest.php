<?php

namespace Tests\Feature;

use App\Models\ImportBatch;
use App\Models\PotensiPublik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPotentialTest extends TestCase
{
    use RefreshDatabase;

    public function test_endpoint_filters_paginates_and_summarizes_the_latest_completed_batch(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pimpinan']));

        $previousBatch = $this->createBatch('previous.xlsx', str_repeat('a', 64));
        $activeBatch = $this->createBatch('latest.xlsx', str_repeat('b', 64));
        $this->createPotential($previousBatch, [
            'project' => 'Historic project',
            'priority' => 'High',
            'estimasi_revenue_2027' => '9999.99',
        ]);
        $this->createPotential($activeBatch, [
            'project' => 'Alpha RFI <script>alert(1)</script>',
            'pic' => 'ERWIN',
            'priority' => 'High',
            'estimasi_revenue_2027' => '100.10',
            'progress_status' => "- RFI -> review & align [DONE]\n- Check [done]\n- Pending",
            'issue' => 'RFI -> budget & tender <script>alert(1)</script>',
            'next_to_do' => '- Follow & confirm',
        ]);
        $this->createPotential($activeBatch, [
            'project' => 'Bravo High without issue',
            'pic' => 'ANISA',
            'priority' => 'High',
            'estimasi_revenue_2027' => '200.20',
            'issue' => '—',
            'next_to_do' => '-',
        ]);
        $this->createPotential($activeBatch, [
            'project' => 'Charlie Medium',
            'pic' => 'ERWIN',
            'priority' => 'Medium',
            'estimasi_revenue_2027' => '300.30',
            'issue' => '',
            'next_to_do' => '—',
        ]);
        $this->createPotential($activeBatch, [
            'project' => 'Delta Low',
            'pic' => 'VIDI',
            'priority' => 'Low',
            'estimasi_revenue_2027' => '400.40',
            'issue' => 'Review outstanding',
            'next_to_do' => 'Hold',
        ]);
        $this->createPotential($activeBatch, [
            'project' => 'Echo Uncategorized',
            'pic' => 'ROBY',
            'priority' => null,
            'estimasi_revenue_2027' => '50.05',
            'issue' => null,
        ]);
        $this->createPotential($activeBatch, [
            'project' => 'Foxtrot Critical',
            'pic' => 'DIRGA',
            'priority' => 'Critical',
            'estimasi_revenue_2027' => '25.25',
            'issue' => 'Other priority',
        ]);

        $this->getJson('/api/segmen/publik/potentials?search=RFI&priority=High&pic=ERWIN&has_issue=1&sort_by=estimasi_revenue_2027&per_page=5&page=1')
            ->assertOk()
            ->assertJsonPath('summary.high.project_count', 2)
            ->assertJsonPath('summary.high.estimasi_revenue_2027', '300.30')
            ->assertJsonPath('summary.medium.project_count', 1)
            ->assertJsonPath('summary.medium.estimasi_revenue_2027', '300.30')
            ->assertJsonPath('summary.low.project_count', 1)
            ->assertJsonPath('summary.low.estimasi_revenue_2027', '400.40')
            ->assertJsonPath('summary.other_count', 2)
            ->assertJsonPath('summary.total.project_count', 6)
            ->assertJsonPath('summary.total.estimasi_revenue_2027', '1076.30')
            ->assertJsonPath('summary.issue_count', 3)
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('filters.priority', 'High')
            ->assertJsonPath('data.0.project', 'Alpha RFI <script>alert(1)</script>')
            ->assertJsonPath('data.0.progress_items.0.label', 'RFI -> review & align')
            ->assertJsonPath('data.0.progress_items.0.done', true)
            ->assertJsonPath('data.0.done_count', 2)
            ->assertJsonPath('data.0.total_count', 3)
            ->assertJsonPath('data.0.has_issue', true)
            ->assertJsonPath('data.0.has_next_to_do', true);

        $this->getJson('/api/segmen/publik/potentials?sort_by=estimasi_revenue_2027&sort_dir=desc&per_page=5&page=2')
            ->assertOk()
            ->assertJsonPath('pagination.total', 6)
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('data.0.project', 'Foxtrot Critical');

        $this->getJson('/api/segmen/publik/potentials?has_issue=0&per_page=all')
            ->assertOk()
            ->assertJsonPath('pagination.total', 3);

        $this->getJson('/api/segmen/publik/potentials?sort_by=priority&sort_dir=asc&per_page=all')
            ->assertOk()
            ->assertJsonPath('data.0.priority', 'High')
            ->assertJsonPath('data.2.priority', 'Medium')
            ->assertJsonPath('data.3.priority', 'Low');
    }

    public function test_endpoint_requires_authentication_and_rejects_unapproved_sort_columns(): void
    {
        $this->getJson('/api/segmen/publik/potentials')
            ->assertUnauthorized();

        $this->actingAs(User::factory()->create(['role' => 'pimpinan']))
            ->getJson('/api/segmen/publik/potentials?sort_by=users.password')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sort_by');
    }

    public function test_public_segment_renders_the_snapshot_and_reconciled_potential_total(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'pimpinan']));
        $batch = $this->createBatch('snapshot.xlsx', str_repeat('c', 64));
        $this->createPotential($batch, [
            'project' => 'Public project',
            'priority' => 'High',
            'estimasi_revenue_2027' => '1500.00',
        ]);

        $this->get('/segmen/publik')
            ->assertOk()
            ->assertSee('Daftar Potensi Proyek Publik')
            ->assertSee('Total Potensi 2027')
            ->assertSee('Rp 1.500,00')
            ->assertSee('Public project')
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    private function createBatch(string $filename, string $fileHash): ImportBatch
    {
        return ImportBatch::create([
            'source_filename' => $filename,
            'file_hash' => $fileHash,
            'row_counts' => [],
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createPotential(ImportBatch $batch, array $attributes): PotensiPublik
    {
        return PotensiPublik::create(array_merge([
            'pic' => null,
            'segmen_lokasi' => 'Publik / Palembang',
            'project' => 'Project',
            'target' => null,
            'priority' => null,
            'potensi_revenue_teks_asli' => null,
            'nominal_revenue' => '0.00',
            'satuan_periode' => null,
            'estimasi_revenue_2027' => '0.00',
            'report_date' => null,
            'next_report' => null,
            'progress_status' => null,
            'next_to_do' => null,
            'issue' => null,
            'import_batch_id' => $batch->id,
            'raw_data' => [],
        ], $attributes));
    }
}
