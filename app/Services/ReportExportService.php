<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    public function __construct(private readonly DashboardMetricService $metrics) {}

    /**
     * @param  array{tahun: int, bulan: ?int, minggu: ?int, segmen: string, frekuensi: string}  $filters
     */
    public function csv(array $filters): StreamedResponse
    {
        $headers = match ($filters['frekuensi']) {
            'mingguan' => ['bulan', 'minggu_ke', 'segmen', 'carry_over', 'new_revenue', 'realisasi', 'recurring_des', 'pipeline'],
            'bulanan' => ['bulan', 'segmen', 'carry_over', 'new_revenue', 'realisasi', 'recurring_des', 'pipeline'],
            default => ['tahun', 'segmen', 'carry_over', 'new_revenue', 'realisasi', 'recurring_des', 'pipeline'],
        };
        $rows = $this->metrics->reportRows($filters);
        $filename = sprintf('laporan-pendapatan-%s-%d.csv', $filters['frekuensi'], $filters['tahun']);

        return response()->streamDownload(function () use ($headers, $rows): void {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                throw new \RuntimeException('Tidak dapat membuka output stream untuk ekspor CSV.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, array_map('strtoupper', $headers), ';', '"', '\\');

            foreach ($rows as $row) {
                fputcsv($output, array_map(static fn (string $header): mixed => $row->{$header} ?? '', $headers), ';', '"', '\\');
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
