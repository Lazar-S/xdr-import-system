<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessCdrImportBatch;
use App\Jobs\ProcessConfImportBatch;
use App\Imports\Xdr\CdrImportService;
use App\Models\ImportBatch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Barryvdh\DomPDF\Facade\Pdf;
use Throwable;
use Illuminate\Validation\Rule;

class ImportController extends Controller
{
    public function index(): View
    {
        $batches = ImportBatch::query()
            ->latest()
            ->paginate(15);

        return view('imports.index', [
            'batches' => $batches,
        ]);
    }

    public function createCdr(): View
    {
        return view('imports.cdr-create');
    }

    public function storeCdr(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'cdr_file' => ['required', 'file', 'max:51200'],
            'chunk_size' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'delimiter' => ['required', Rule::in(['|', ','])]
        ]);

        $uploadedFile = $validated['cdr_file'];
        $chunkSize = (int) ($validated['chunk_size'] ?? 500);
        $delimiter = (string) ($validated['delimiter'] ?? "|");

        $path = $uploadedFile->storeAs(
            'imports/cdr',
            now()->format('Ymd_His') . '_' . $uploadedFile->getClientOriginalName()
        );

        $absolutePath = storage_path('app/private/' . $path);

        $fileHash = hash_file('sha256', $absolutePath);
        $existingBatch = ImportBatch::query()
            ->where('type', 'cdr')
            ->where('file_hash', $fileHash)
            ->whereIn('status', ['pending', 'processing', 'completed', 'completed_with_errors'])
            ->first();

        if ($existingBatch) {
            return redirect()
                ->route('imports.show', $existingBatch)
                ->with('success', 'This file was already imported or queued. Showing the existing batch.');
        }

        $batch = ImportBatch::create([
            'type' => 'cdr',
            'original_filename' => $uploadedFile->getClientOriginalName(),
            'stored_path' => $absolutePath,
            'file_hash' => $fileHash,
            'delimiter' => $delimiter,
            'status' => 'pending',
        ]);

        ProcessCdrImportBatch::dispatch(
            importBatchId: $batch->id,
            path: $absolutePath,
            chunkSize: $chunkSize,
        );

        return redirect()
            ->route('imports.show', $batch)
            ->with('success', 'CDR import has been queued.');
    }

    public function show(ImportBatch $importBatch): View
    {
        $importBatch->loadCount([
            'cdrRecords',
            'confRecords',
            'failures',
        ]);

        $failures = $importBatch->failures()
            ->orderBy('line_number')
            ->paginate(10, ['*'], 'failures_page');

        $cdrRecords = $importBatch->cdrRecords()
            ->orderBy('line_number')
            ->paginate(10, ['*'], 'records_page');

        $confRecords = $importBatch->confRecords()
            ->orderBy('line_number')
            ->paginate(10, ['*'], 'records_page');

        return view('imports.show', [
            'batch' => $importBatch,
            'failures' => $failures,
            'cdrRecords' => $cdrRecords,
            'confRecords' => $confRecords,
        ]);
    }

    public function createConf(): View
    {
        return view('imports.conf-create');
    }

    public function storeConf(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'conf_file' => ['required', 'file', 'max:51200'],
            'chunk_size' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'delimiter' => ['required', Rule::in(['|', ','])]
        ]);

        $uploadedFile = $validated['conf_file'];
        $chunkSize = (int) ($validated['chunk_size'] ?? 500);
        $delimiter = (string) ($validated['delimiter'] ?? "|");

        $path = $uploadedFile->storeAs(
            'imports/conf',
            now()->format('Ymd_His') . '_' . $uploadedFile->getClientOriginalName()
        );

        $absolutePath = storage_path('app/private/' . $path);

        $fileHash = hash_file('sha256', $absolutePath);

        $existingBatch = ImportBatch::query()
            ->where('type', 'conf')
            ->where('file_hash', $fileHash)
            ->whereIn('status', ['pending', 'processing', 'completed', 'completed_with_errors'])
            ->first();

        if ($existingBatch) {
            return redirect()
                ->route('imports.show', $existingBatch)
                ->with('success', 'This CONF file was already imported or queued. Showing the existing batch.');
        }

        $batch = ImportBatch::create([
            'type' => 'conf',
            'original_filename' => $uploadedFile->getClientOriginalName(),
            'stored_path' => $absolutePath,
            'file_hash' => $fileHash,
            'delimiter' => $delimiter,
            'status' => 'pending',
        ]);

        ProcessConfImportBatch::dispatch(
            importBatchId: $batch->id,
            path: $absolutePath,
            chunkSize: $chunkSize,
            delimiter: $validated['delimiter']
        );

        return redirect()
            ->route('imports.show', $batch)
            ->with('success', 'CONF import has been queued.');
    }

    public function dashboard(): View
    {
        $stats = [
            'total_batches' => ImportBatch::count(),
            'cdr_batches' => ImportBatch::where('type', 'cdr')->count(),
            'conf_batches' => ImportBatch::where('type', 'conf')->count(),
            'failed_rows' => ImportBatch::sum('failed_rows'),
        ];

        $recentBatches = ImportBatch::query()
            ->latest()
            ->limit(5)
            ->get();

        return view('dashboard', [
            'stats' => $stats,
            'recentBatches' => $recentBatches,
        ]);
    }

    public function pdf(ImportBatch $importBatch)
    {
        $importBatch->loadCount([
            'cdrRecords',
            'confRecords',
            'failures',
        ]);

        $failures = $importBatch->failures()
            ->orderBy('line_number')
            ->limit(50)
            ->get();

        $cdrRecords = collect();
        $confRecords = collect();

        if ($importBatch->type === 'cdr') {
            $cdrRecords = $importBatch->cdrRecords()
                ->orderBy('line_number')
                ->limit(50)
                ->get();
        }

        if ($importBatch->type === 'conf') {
            $confRecords = $importBatch->confRecords()
                ->orderBy('line_number')
                ->limit(50)
                ->get();
        }

        $pdf = Pdf::loadView('imports.pdf-report', [
            'batch' => $importBatch,
            'failures' => $failures,
            'cdrRecords' => $cdrRecords,
            'confRecords' => $confRecords,
            'generatedAt' => now(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download("import-batch-{$importBatch->id}-report.pdf");
    }
}
