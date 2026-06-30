<?php

namespace Tests\Feature;

use App\Imports\Xdr\ConfImportService;
use App\Jobs\ProcessConfImportBatch;
use App\Models\ConfConfirmationRecord;
use App\Models\ImportBatch;
use App\Models\ImportFailure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcessConfImportBatchTest extends TestCase
{
    use RefreshDatabase;

    private function validLine(): string
    {
        return '18.1|130|t|2|CRCE|CONF|crce02.prod.mtel|2023-03-13T13:00:34.631+0000|2023-03-13T13:00:34.631+0000|pre2postConversion@crce02.prod.mtel52976355234376669116388|1|1|6070155108|41784654321|POSTPAID|INSTALLED||1|NONE|OK|||124440|18.1|pre2postConversion||1|||CRM|mtel-logosoft|German|228692000001768|INSTALLED|102012|102012||0||||0|0|0|0|0|||0||||||||OK||""';
    }

    private function writeTempImportFile(string $contents): string
    {
        $path = storage_path('app/testing-conf-job-import.txt');

        file_put_contents($path, $contents);

        return $path;
    }

    public function test_it_processes_a_pending_conf_import_batch(): void
    {
        $path = $this->writeTempImportFile($this->validLine() . PHP_EOL);

        $batch = ImportBatch::create([
            'type' => 'conf',
            'original_filename' => 'testing-conf-job-import.txt',
            'stored_path' => $path,
            'status' => 'pending',
        ]);

        $job = new ProcessConfImportBatch(
            importBatchId: $batch->id,
            path: $path,
            chunkSize: 500,
        );

        $job->handle(app(ConfImportService::class));

        $batch->refresh();

        $this->assertSame('completed', $batch->status);
        $this->assertSame('conf', $batch->type);
        $this->assertSame(1, $batch->total_rows);
        $this->assertSame(1, $batch->successful_rows);
        $this->assertSame(0, $batch->failed_rows);
        $this->assertNotNull($batch->started_at);
        $this->assertNotNull($batch->finished_at);
        $this->assertNotNull($batch->file_hash);

        $this->assertDatabaseCount('conf_confirmation_records', 1);
        $this->assertDatabaseCount('import_failures', 0);

        $record = ConfConfirmationRecord::first();

        $this->assertSame($batch->id, $record->import_batch_id);
        $this->assertSame(1, $record->line_number);
        $this->assertSame(130, $record->ticket_type_id);
        $this->assertSame('CONF', $record->ticket_type);
        $this->assertSame('pre2postConversion', $record->crce_operation);
    }

    public function test_it_records_row_failures_when_job_processes_invalid_lines(): void
    {
        $invalidLine = 'not|a|valid|conf';
        $path = $this->writeTempImportFile($this->validLine() . PHP_EOL . $invalidLine . PHP_EOL);

        $batch = ImportBatch::create([
            'type' => 'conf',
            'original_filename' => 'testing-conf-job-import.txt',
            'stored_path' => $path,
            'status' => 'pending',
        ]);

        $job = new ProcessConfImportBatch(
            importBatchId: $batch->id,
            path: $path,
            chunkSize: 500,
        );

        $job->handle(app(ConfImportService::class));

        $batch->refresh();

        $this->assertSame('completed_with_errors', $batch->status);
        $this->assertSame(2, $batch->total_rows);
        $this->assertSame(1, $batch->successful_rows);
        $this->assertSame(1, $batch->failed_rows);

        $this->assertDatabaseCount('conf_confirmation_records', 1);
        $this->assertDatabaseCount('import_failures', 1);

        $failure = ImportFailure::first();

        $this->assertSame($batch->id, $failure->import_batch_id);
        $this->assertSame(2, $failure->line_number);
        $this->assertSame($invalidLine, $failure->raw_record);
        $this->assertStringContainsString('Expected 59 fields', $failure->error_message);
    }
}
