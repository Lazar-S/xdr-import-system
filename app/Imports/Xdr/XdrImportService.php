<?php

namespace App\Imports\Xdr;

use App\Models\ImportBatch;
use App\Models\ImportFailure;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class XdrImportService
{
    public function import(
        string $path,
        string $type,
        object $parser,
        string $targetTable,
        string $label,
        int $chunkSize = 500,
        string $delimiter = '|'
    ): ImportBatch {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException("File does not exist or is not readable: {$path}");
        }

        $fileHash = hash_file('sha256', $path);

        $existingBatch = ImportBatch::query()
            ->where('type', $type)
            ->where('file_hash', $fileHash)
            ->whereIn('status', ['pending', 'processing', 'completed', 'completed_with_errors'])
            ->first();

        if ($existingBatch) {
            throw new RuntimeException("This {$label} file has already been imported or queued as batch #{$existingBatch->id}.");
        }

        $batch = ImportBatch::create([
            'type' => $type,
            'original_filename' => basename($path),
            'stored_path' => $path,
            'file_hash' => $fileHash,
            'delimiter' => $delimiter,
            'status' => 'pending'
        ]);

        return $this->importIntoBatch(
            batch: $batch,
            path: $path,
            parser: $parser,
            targetTable: $targetTable,
            chunkSize: $chunkSize,
            delimiter: $delimiter
        );
    }

    public function importIntoBatch(
        ImportBatch $batch,
        string $path,
        object $parser,
        string $targetTable,
        int $chunkSize = 500,
        string $delimiter = '|'
    ): ImportBatch {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException("File does not exist or is not readable: {$path}");
        }

        if (! in_array($delimiter, ['|', ','], true)) {
            throw new RuntimeException("Unsupported delimiter [{$delimiter}].");
        }

        if (! method_exists($parser, 'parse')) {
            throw new RuntimeException('Parser must provide a parse(array $fields): array method.');
        }

        $fileHash = hash_file('sha256', $path);

        if ($batch->file_hash === null) {
            $batch->file_hash = $fileHash;
            $batch->save();
        }

        if ($batch->delimiter !== $delimiter) {
            $batch->delimiter = $delimiter;
            $batch->save();
        }

        $chunkSize = max(1, $chunkSize);

        $batch->update([
            'status' => 'processing',
            'started_at' => now(),
            'failure_reason' => null,
        ]);

        $validRows = [];
        $totalRows = 0;
        $successfulRows = 0;
        $failedRows = 0;
        $physicalLineNumber = 0;

        try {
            $handle = fopen($path, 'rb');

            if ($handle === false) {
                throw new RuntimeException("Unable to open file: {$path}");
            }

            while (($line = fgets($handle)) !== false) {
                $physicalLineNumber++;

                $rawRecord = rtrim($line, "\r\n");

                if (trim($rawRecord) === '') {
                    continue;
                }

                $totalRows++;

                try {
                    $fields = str_getcsv($rawRecord, $delimiter, '"', '\\');

                    $record = $parser->parse($fields);

                    $record['import_batch_id'] = $batch->id;
                    $record['line_number'] = $physicalLineNumber;
                    $record['raw_record'] = $rawRecord;
                    $record['created_at'] = now();
                    $record['updated_at'] = now();

                    foreach ($record as $column => $value) {
                        if (is_array($value)) {
                            $record[$column] = json_encode($value, JSON_THROW_ON_ERROR);
                        }
                    }

                    $validRows[] = $record;

                    if (count($validRows) >= $chunkSize) {
                        $this->insertValidRows($targetTable, $validRows);

                        $successfulRows += count($validRows);
                        $validRows = [];
                    }
                } catch (Throwable $exception) {
                    $failedRows++;

                    ImportFailure::create([
                        'import_batch_id' => $batch->id,
                        'line_number' => $physicalLineNumber,
                        'raw_record' => $rawRecord,
                        'error_message' => $exception->getMessage(),
                    ]);
                }
            }

            fclose($handle);

            if ($validRows !== []) {
                $this->insertValidRows($targetTable, $validRows);

                $successfulRows += count($validRows);
            }

            $batch->update([
                'total_rows' => $totalRows,
                'successful_rows' => $successfulRows,
                'failed_rows' => $failedRows,
                'status' => $failedRows > 0 ? 'completed_with_errors' : 'completed',
                'finished_at' => now(),
            ]);

            return $batch->refresh();
        } catch (Throwable $exception) {
            if (isset($handle) && is_resource($handle)) {
                fclose($handle);
            }

            $batch->update([
                'total_rows' => $totalRows,
                'successful_rows' => $successfulRows,
                'failed_rows' => $failedRows,
                'status' => 'failed',
                'failure_reason' => $exception->getMessage(),
                'finished_at' => now(),
            ]);

            throw $exception;
        }
    }

    private function insertValidRows(string $targetTable, array $rows): void
    {
        DB::table($targetTable)->insert($rows);
    }
}
