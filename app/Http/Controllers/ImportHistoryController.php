<?php

namespace App\Http\Controllers;

use App\Models\ImportBatch;
use Illuminate\View\View;

class ImportHistoryController extends Controller
{
    public function index(): View
    {
        return view('admin.import-history', [
            'batches' => ImportBatch::query()
                ->with('importer:id,name')
                ->latest('id')
                ->paginate(20),
        ]);
    }
}
