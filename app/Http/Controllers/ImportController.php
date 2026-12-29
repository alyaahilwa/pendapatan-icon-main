<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadExcelRequest;
use App\Models\ImportBatch;
use App\Models\User;
use App\Services\ExcelImportService;
use ErrorException;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class ImportController extends Controller
{
    public function index(): View
    {
        return view('admin.upload', [
            'imports' => ImportBatch::query()
                ->whereIn('status', ['completed', 'failed'])
                ->with('importer:id,name')
                ->latest('id')
                ->limit(10)
                ->get(),
        ]);
    }

    public function store(UploadExcelRequest $request, ExcelImportService $imports): RedirectResponse
    {
        $file = $request->file('file');
        $user = $request->user();
        abort_unless($file instanceof UploadedFile && $user instanceof User, 403);

        try {
            $result = $imports->import($file, $user);
        } catch (Throwable $exception) {
            Log::error('Excel import failed and was rolled back.', [
                'exception' => $exception,
                'user_id' => $user->getKey(),
                'source_filename' => $file->getClientOriginalName(),
            ]);

            return back()->withErrors(['file' => $this->userFacingError($exception)]);
        }

        if ($result['duplicate']) {
            return back()->with('success', 'Workbook yang sama sudah pernah diproses; tidak ada baris duplikat yang ditambahkan.');
        }

        return back()
            ->with('success', 'Workbook berhasil diimpor. Data impor sebelumnya tetap tersimpan dan dashboard memakai versi terbaru.')
            ->with('import_result', [
                'rows_read' => $result['import']->rows_read ?? [],
                'rows_stored' => $result['import']->rows_stored ?? [],
                'rows_skipped' => $result['import']->rows_skipped ?? [],
                'sheet_totals' => $result['import']->sheet_totals ?? [],
                'anomalies' => $result['import']->anomalies ?? [],
            ]);
    }

    private function userFacingError(Throwable $exception): string
    {
        for ($current = $exception; $current !== null; $current = $current->getPrevious()) {
            if ($current instanceof InvalidArgumentException) {
                return $current->getMessage();
            }

            if ($current instanceof QueryException) {
                return $this->databaseErrorMessage($current);
            }

            if ($current instanceof ErrorException && str_starts_with($current->getMessage(), 'unlink(')) {
                return 'Gagal membersihkan file sementara setelah pembacaan workbook. Periksa kembali file dan coba unggah ulang.';
            }

            if (preg_match('/Zip member (.+?) expands to (\d+) bytes, over the limit/i', $current->getMessage(), $matches) === 1) {
                $member = preg_replace('/[^A-Za-z0-9._\/-]/', '', $matches[1]) ?: 'XML sheet';

                return "Sheet XML {$member} berukuran terlalu besar untuk dibaca dengan batas memori PHP saat ini.";
            }

            if (str_contains($current->getMessage(), 'PhpSpreadsheet')) {
                return 'PhpSpreadsheet gagal membaca workbook. Pastikan file XLSX/XLS tidak rusak dan data sheet dapat dibuka.';
            }
        }

        return 'Import gagal saat memproses workbook; seluruh perubahan database dibatalkan. Periksa log aplikasi atau unggah file yang dapat dibaca.';
    }

    private function databaseErrorMessage(QueryException $exception): string
    {
        $driverCode = $exception->errorInfo[1] ?? null;
        preg_match('/column [\'"`]([A-Za-z0-9_]+)[\'"`]/i', $exception->getMessage(), $columnMatch);
        $column = isset($columnMatch[1]) ? ' ('.$columnMatch[1].')' : '';

        return match ($driverCode) {
            1048 => "Database menolak kolom wajib yang kosong{$column}. Periksa nilai wajib pada baris yang dilaporkan.",
            1265, 1366 => "Format atau tipe data tidak sesuai dengan kolom tujuan{$column}. Periksa tanggal, angka, dan nilai sel.",
            1292 => "Format tanggal atau angka tidak valid untuk kolom tujuan{$column}.",
            1406 => "Teks melebihi panjang maksimum kolom tujuan{$column}.",
            1452 => "Relasi data tidak valid pada kolom tujuan{$column}.",
            default => 'Database menolak data workbook (kode SQL '.$exception->getCode().'). Seluruh perubahan telah dibatalkan.',
        };
    }
}
