<?php

namespace App\Services;

use App\Models\ImportBatch;
use App\Models\PotensiPublik;
use App\Support\Decimal;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class PublicPotentialService
{
    private const PRIORITIES = ['High', 'Medium', 'Low'];

    private const SORT_COLUMNS = [
        'project' => 'project',
        'pic' => 'pic',
        'priority' => 'priority',
        'nominal_revenue' => 'nominal_revenue',
        'satuan_periode' => 'satuan_periode',
        'estimasi_revenue_2027' => 'estimasi_revenue_2027',
    ];

    private bool $batchResolved = false;

    private ?ImportBatch $activeBatch = null;

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function listing(array $filters = []): array
    {
        $filters = array_merge([
            'search' => '',
            'priority' => 'all',
            'pic' => 'all',
            'has_issue' => 'all',
            'sort_by' => 'project',
            'sort_dir' => 'asc',
            'per_page' => '5',
            'page' => 1,
        ], $filters);

        $query = $this->filteredQuery($filters);
        $perPage = (string) $filters['per_page'];
        $currentPage = (int) $filters['page'];

        if ($perPage === 'all') {
            $items = $query->get();
            $total = $items->count();
            $currentPage = 1;
            $lastPage = 1;
            $from = $total === 0 ? 0 : 1;
            $to = $total;
        } else {
            $pageSize = (int) $perPage;
            $paginator = $query->paginate($pageSize, ['*'], 'page', $currentPage);
            $items = $paginator->getCollection();
            $total = $paginator->total();
            $currentPage = $paginator->currentPage();
            $lastPage = $paginator->lastPage();
            $from = $paginator->firstItem() ?? 0;
            $to = $paginator->lastItem() ?? 0;
        }

        return [
            'data' => $items
                ->map(fn (PotensiPublik $potential): array => $this->serializePotential($potential))
                ->all(),
            'summary' => $this->summary(),
            'filters' => [
                'search' => (string) $filters['search'],
                'priority' => (string) $filters['priority'],
                'pic' => (string) $filters['pic'],
                'has_issue' => (string) $filters['has_issue'],
                'sort_by' => (string) $filters['sort_by'],
                'sort_dir' => (string) $filters['sort_dir'],
                'per_page' => $perPage,
                'page' => $currentPage,
            ],
            'options' => [
                'priorities' => $this->activeQuery()
                    ->whereNotNull('priority')
                    ->where('priority', '<>', '')
                    ->distinct()
                    ->orderBy('priority')
                    ->pluck('priority')
                    ->all(),
                'pics' => $this->activeQuery()
                    ->whereNotNull('pic')
                    ->where('pic', '<>', '')
                    ->distinct()
                    ->orderBy('pic')
                    ->pluck('pic')
                    ->all(),
            ],
            'snapshot_date' => $this->snapshotDate(),
            'pagination' => [
                'current_page' => $currentPage,
                'last_page' => $lastPage,
                'per_page' => $perPage,
                'total' => $total,
                'from' => $from,
                'to' => $to,
                'pages' => range(1, max(1, $lastPage)),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredQuery(array $filters): Builder
    {
        $query = $this->activeQuery()
            ->when($filters['search'] !== '', function (Builder $query) use ($filters): void {
                $search = '%'.$filters['search'].'%';
                $query->where(function (Builder $query) use ($search): void {
                    foreach (['project', 'pic', 'segmen_lokasi', 'issue', 'next_to_do'] as $column) {
                        $query->orWhere($column, 'like', $search);
                    }
                });
            })
            ->when($filters['priority'] !== 'all', function (Builder $query) use ($filters): void {
                if ($filters['priority'] === '__blank__') {
                    $query->where(function (Builder $query): void {
                        $query->whereNull('priority')->orWhere('priority', '');
                    });

                    return;
                }

                $query->where('priority', $filters['priority']);
            })
            ->when($filters['pic'] !== 'all', fn (Builder $query) => $query->where('pic', $filters['pic']));

        if ($filters['has_issue'] === '1') {
            $query->whereNotNull('issue')->whereRaw("TRIM(issue) NOT IN ('', '-', '—')");
        } elseif ($filters['has_issue'] === '0') {
            $query->where(function (Builder $query): void {
                $query->whereNull('issue')->orWhereRaw("TRIM(issue) IN ('', '-', '—')");
            });
        }

        if ($filters['sort_by'] === 'priority') {
            $direction = $filters['sort_dir'] === 'desc' ? 'DESC' : 'ASC';
            $query->orderByRaw(
                "CASE priority WHEN 'High' THEN 1 WHEN 'Medium' THEN 2 WHEN 'Low' THEN 3 ELSE 4 END {$direction}"
            );
        } else {
            $column = self::SORT_COLUMNS[$filters['sort_by']] ?? self::SORT_COLUMNS['project'];
            $query->orderBy($column, $filters['sort_dir'] === 'desc' ? 'desc' : 'asc');
        }

        return $query->orderBy('project')->orderBy('id');
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(): array
    {
        $groups = $this->activeQuery()
            ->select('priority')
            ->selectRaw('COUNT(*) AS project_count')
            ->selectRaw('COALESCE(SUM(estimasi_revenue_2027), 0) AS estimasi_revenue_2027')
            ->groupBy('priority')
            ->get();

        $summary = [
            'high' => ['project_count' => 0, 'estimasi_revenue_2027' => '0.00'],
            'medium' => ['project_count' => 0, 'estimasi_revenue_2027' => '0.00'],
            'low' => ['project_count' => 0, 'estimasi_revenue_2027' => '0.00'],
            'total' => ['project_count' => 0, 'estimasi_revenue_2027' => '0.00'],
            'other_count' => 0,
        ];

        foreach ($groups as $group) {
            $count = (int) $group->project_count;
            $amount = Decimal::add((string) $group->estimasi_revenue_2027);
            $summary['total']['project_count'] += $count;
            $summary['total']['estimasi_revenue_2027'] = Decimal::add(
                $summary['total']['estimasi_revenue_2027'],
                $amount,
            );

            $key = match ($group->priority) {
                'High' => 'high',
                'Medium' => 'medium',
                'Low' => 'low',
                default => null,
            };

            if ($key === null) {
                $summary['other_count'] += $count;

                continue;
            }

            $summary[$key]['project_count'] = $count;
            $summary[$key]['estimasi_revenue_2027'] = $amount;
        }

        $summary['issue_count'] = $this->activeQuery()
            ->whereNotNull('issue')
            ->whereRaw("TRIM(issue) NOT IN ('', '-', '—')")
            ->count();

        return $summary;
    }

    /**
     * @return array<string, mixed>
     */
    private function serializePotential(PotensiPublik $potential): array
    {
        $progressItems = $this->parseItems($potential->progress_status);
        $nextToDoItems = $this->parseItems($potential->next_to_do);
        $issue = $this->normalizeText($potential->issue);
        $nextToDo = $this->normalizeText($potential->next_to_do);

        return [
            'id' => $potential->id,
            'nomor' => $potential->nomor,
            'project' => $potential->project,
            'pic' => $potential->pic,
            'segmen_lokasi' => $potential->segmen_lokasi,
            'segmen' => $potential->segmen,
            'sales' => $potential->sales,
            'target' => $potential->target,
            'priority' => $potential->priority,
            'potensi_revenue_teks_asli' => $potential->potensi_revenue_teks_asli,
            'nominal_revenue' => (string) $potential->nominal_revenue,
            'satuan_periode' => $potential->satuan_periode,
            'estimasi_revenue_2027' => (string) $potential->estimasi_revenue_2027,
            'report_date' => $potential->report_date?->format('Y-m-d'),
            'next_report' => $potential->next_report?->format('Y-m-d'),
            'progress_status' => $potential->progress_status,
            'progress_items' => $progressItems,
            'done_count' => collect($progressItems)->where('done', true)->count(),
            'total_count' => count($progressItems),
            'issue' => $issue,
            'has_issue' => $issue !== null,
            'next_to_do' => $nextToDo,
            'next_to_do_items' => $nextToDoItems,
            'has_next_to_do' => $nextToDo !== null,
        ];
    }

    /**
     * @return array<int, array{label: string, done: bool}>
     */
    private function parseItems(?string $value): array
    {
        $lines = preg_split('/\R+/u', (string) $value) ?: [];
        $items = [];

        foreach ($lines as $line) {
            $label = trim(preg_replace('/^\s*-\s*/u', '', $line) ?? $line);
            if ($label === '') {
                continue;
            }

            $done = preg_match('/\[DONE\]/i', $label) === 1;
            $label = trim(preg_replace('/\[DONE\]/i', '', $label) ?? $label);

            $items[] = ['label' => $label, 'done' => $done];
        }

        return $items;
    }

    private function normalizeText(?string $value): ?string
    {
        $value = trim((string) $value);

        return in_array($value, ['', '-', '—'], true) ? null : $value;
    }

    private function snapshotDate(): ?string
    {
        $completedAt = $this->activeBatch()?->completed_at;
        if ($completedAt === null) {
            return null;
        }

        $date = $completedAt instanceof Carbon ? $completedAt : Carbon::parse($completedAt);
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        return $date->format('d').' '.$months[(int) $date->format('n') - 1].' '.$date->format('Y');
    }

    private function activeQuery(): Builder
    {
        $batchId = $this->activeBatch()?->getKey();

        return PotensiPublik::query()->when(
            $batchId === null,
            fn (Builder $query) => $query->whereNull('import_batch_id'),
            fn (Builder $query) => $query->where('import_batch_id', $batchId),
        );
    }

    private function activeBatch(): ?ImportBatch
    {
        if (! $this->batchResolved) {
            $this->activeBatch = ImportBatch::query()
                ->where('status', 'completed')
                ->latest('id')
                ->first(['id', 'completed_at']);
            $this->batchResolved = true;
        }

        return $this->activeBatch;
    }
}
