<?php

namespace Tests\Feature;

use App\Imports\Xdr\ConfImportService;
use App\Models\ConfConfirmationRecord;
use App\Models\ImportFailure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConfImportServiceTest extends TestCase
{
    use RefreshDatabase;

    private function validLine(): string
    {
        return '18.1|130|t|2|CRCE|CONF|crce02.prod.mtel|2023-03-13T13:00:34.631+0000|2023-03-13T13:00:34.631+0000|pre2postConversion@crce02.prod.mtel52976355234376669116388|1|1|6070155108|41784654321|POSTPAID|INSTALLED||1|NONE|OK|||124440|18.1|pre2postConversion||1|||CRM|mtel-logosoft|German|228692000001768|INSTALLED|102012|102012||0||||0|0|0|0|0|||0||||||||OK||""';
    }

    private function writeTempImportFile(string $contents): string
    {
        $path = storage_path('app/testing-conf-import.txt');

        file_put_contents($path, $contents);

        return $path;
    }

    public function test_it_imports_valid_conf_rows(): void
    {
        $path = $this->writeTempImportFile($this->validLine() . PHP_EOL);

        $batch = app(ConfImportService::class)->import($path);

        $this->assertSame('completed', $batch->status);
        $this->assertSame('conf', $batch->type);
        $this->assertSame(1, $batch->total_rows);
        $this->assertSame(1, $batch->successful_rows);
        $this->assertSame(0, $batch->failed_rows);
        $this->assertNotNull($batch->file_hash);

        $this->assertDatabaseCount('conf_confirmation_records', 1);
        $this->assertDatabaseCount('import_failures', 0);

        $record = ConfConfirmationRecord::first();

        $this->assertSame($batch->id, $record->import_batch_id);
        $this->assertSame(1, $record->line_number);
        $this->assertSame(130, $record->ticket_type_id);
        $this->assertSame('CONF', $record->ticket_type);
        $this->assertSame('pre2postConversion', $record->crce_operation);
        $this->assertSame('CRM', $record->service_type);
        $this->assertSame('German', $record->subscriber_language);
    }

    public function test_it_records_invalid_rows_as_import_failures(): void
    {
        $invalidLine = 'this|is|not|a|valid|conf';
        $contents = $this->validLine() . PHP_EOL . $invalidLine . PHP_EOL;

        $path = $this->writeTempImportFile($contents);

        $batch = app(ConfImportService::class)->import($path);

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

    public function test_it_rejects_duplicate_conf_file_imports_by_hash(): void
    {
        $path = $this->writeTempImportFile($this->validLine() . PHP_EOL);

        $firstBatch = app(ConfImportService::class)->import($path);

        $this->assertSame('completed', $firstBatch->status);
        $this->assertNotNull($firstBatch->file_hash);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("This CONF file has already been imported or queued as batch #{$firstBatch->id}.");

        app(ConfImportService::class)->import($path);
    }
}
