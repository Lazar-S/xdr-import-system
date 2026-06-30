<?php

namespace App\Jobs;

use App\Imports\Xdr\ConfImportService;
use App\Models\ImportBatch;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ProcessConfImportBatch implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1200;

    public int $tries = 1;

    public function __construct(
        public readonly int $importBatchId,
        public readonly string $path,
        public readonly int $chunkSize = 500,
        public readonly string $delimiter = '|'
    ) {
    }

    public function handle(ConfImportService $importer): void
    {
        $batch = ImportBatch::findOrFail($this->importBatchId);

        $importer->importIntoBatch(
            batch: $batch,
            path: $this->path,
            chunkSize: $this->chunkSize,
            delimiter: $this->delimiter
        );
    }

    public function failed(Throwable $exception): void
    {
        ImportBatch::query()
            ->whereKey($this->importBatchId)
            ->update([
                'status' => 'failed',
                'failure_reason' => $exception->getMessage(),
                'finished_at' => now(),
            ]);
    }
}
