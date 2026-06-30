<?php

namespace App\Console\Commands;

use App\Imports\Xdr\CdrImportService;
use Illuminate\Console\Command;
use Throwable;

class ImportCdrFile extends Command
{
    protected $signature = 'xdr:import-cdr
        {path : Path to the CDR pipe-delimited file}
        {--chunk=500 : Number of valid rows to insert per batch}
        {--delimiter=pipe : Field delimiter. Supported: pipe or comma}';

    protected $description = 'Import CRCE CDR records from a pipe-delimited XDR file.';

    public function handle(CdrImportService $importer): int
    {
        $path = (string) $this->argument('path');
        $chunkSize = (int) $this->option('chunk');
        $delimiterOption = strtolower((string) $this->option('delimiter'));

        $delimiter = match ($delimiterOption) {
            'pipe', '|' => '|',
            'comma', ',' => ',',
            default => throw new \InvalidArgumentException(
                'Unsupported delimiter. Use "pipe" or "comma".'
            ),
        };

        try {
            $this->info('Starting CDR import...');
            $this->line("File: {$path}");

            $batch = $importer->import($path, $chunkSize, $delimiter);

            $this->newLine();
            $this->info('Import finished.');

            $this->table(
                ['Batch ID', 'Total Rows', 'Successful Rows', 'Failed Rows', 'Status'],
                [[
                    $batch->id,
                    $batch->total_rows,
                    $batch->successful_rows,
                    $batch->failed_rows,
                    $batch->status,
                ]]
            );

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('Import failed.');
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
