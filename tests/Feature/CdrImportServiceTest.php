<?php

namespace Tests\Feature;

use App\Imports\Xdr\CdrImportService;
use App\Models\CdrCallChargeRecord;
use App\Models\ImportBatch;
use App\Models\ImportFailure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CdrImportServiceTest extends TestCase
{
    use RefreshDatabase;

    private function validLine(): string
    {
        return '18.1.41|101|t|2|CRCE|CDR|crce02.prod.mtel|2023-03-27T04:23:16.367+0000|2023-03-27T04:14:24.000+0000|2/7216734824/DATA/100/cb3faa68678e705799f7c3ef3d428ca8|1|1|7216734824|41798123457|POSTPAID|ACTIVE||1|NONE|OK|||133512|18.1.41|FinalCommit|BasicSession|1|228692000011950|41798123457|false||n/a||Data|web.mtel.ch|100||GPRS|false|4178|Switzerland (CHE)|Home On-Net|2023-03-27T04:14:24.000+0000|0|532365|521365|0|0|20949|51200|20949|20949|51200|51200|0|0|ggsn01.mtel.at;3888879263;220;64152|false|102007||15836516|102007|50|50|7271349938|MB|4997018|PREPAID|OK|1020020000652|||"{""accessType"":""4G"",""segmentEndTimestamp"":1679890985365,""subscriberLocationDetailedId"":""[MCCMNC][22803][eNB][110138][CI][23]@10.14.0.140"",""unchargedOverageUnits"":0}"';
    }

    private function writeTempImportFile(string $contents): string
    {
        $path = storage_path('app/testing-cdr-import.txt');

        file_put_contents($path, $contents);

        return $path;
    }

    public function test_it_imports_valid_cdr_rows(): void
    {
        $path = $this->writeTempImportFile($this->validLine() . PHP_EOL);

        $batch = app(CdrImportService::class)->import($path);

        $this->assertSame('completed', $batch->status);
        $this->assertSame(1, $batch->total_rows);
        $this->assertSame(1, $batch->successful_rows);
        $this->assertSame(0, $batch->failed_rows);

        $this->assertDatabaseCount('import_batches', 1);
        $this->assertDatabaseCount('cdr_call_charge_records', 1);
        $this->assertDatabaseCount('import_failures', 0);

        $record = CdrCallChargeRecord::first();

        $this->assertSame($batch->id, $record->import_batch_id);
        $this->assertSame(1, $record->line_number);
        $this->assertSame(101, $record->ticket_type_id);
        $this->assertSame('Data', $record->traffic_type);
        $this->assertSame('41798123457', $record->subscriber_address);
        $this->assertSame('4G', $record->additional_rating_info['accessType']);
    }

    public function test_it_records_invalid_rows_as_import_failures(): void
    {
        $invalidLine = 'this|is|not|a|valid|cdr';
        $contents = $this->validLine() . PHP_EOL . $invalidLine . PHP_EOL;

        $path = $this->writeTempImportFile($contents);

        $batch = app(CdrImportService::class)->import($path);

        $this->assertSame('completed_with_errors', $batch->status);
        $this->assertSame(2, $batch->total_rows);
        $this->assertSame(1, $batch->successful_rows);
        $this->assertSame(1, $batch->failed_rows);

        $this->assertDatabaseCount('cdr_call_charge_records', 1);
        $this->assertDatabaseCount('import_failures', 1);

        $failure = ImportFailure::first();

        $this->assertSame($batch->id, $failure->import_batch_id);
        $this->assertSame(2, $failure->line_number);
        $this->assertSame($invalidLine, $failure->raw_record);
        $this->assertStringContainsString('Expected 73 fields', $failure->error_message);
    }

    public function test_it_preserves_physical_line_numbers_when_blank_lines_are_present(): void
    {
        $contents = PHP_EOL . $this->validLine() . PHP_EOL;

        $path = $this->writeTempImportFile($contents);

        app(CdrImportService::class)->import($path);

        $record = CdrCallChargeRecord::first();

        $this->assertSame(2, $record->line_number);
    }

    public function test_it_rejects_duplicate_cdr_file_imports_by_hash(): void
    {
        $path = $this->writeTempImportFile($this->validLine() . PHP_EOL);

        $firstBatch = app(CdrImportService::class)->import($path);

        $this->assertSame('completed', $firstBatch->status);
        $this->assertNotNull($firstBatch->file_hash);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("This CDR file has already been imported or queued as batch #{$firstBatch->id}.");

        app(CdrImportService::class)->import($path);
    }
}
