<?php

namespace Tests\Feature;

use App\Jobs\ProcessCdrImportBatch;
use App\Jobs\ProcessConfImportBatch;
use App\Models\ImportBatch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportControllerTest extends TestCase
{
    use RefreshDatabase;

    private function validCdrLine(): string
    {
        return '18.1.41|101|t|2|CRCE|CDR|crce02.prod.mtel|2023-03-27T04:23:16.367+0000|2023-03-27T04:14:24.000+0000|2/7216734824/DATA/100/cb3faa68678e705799f7c3ef3d428ca8|1|1|7216734824|41798123457|POSTPAID|ACTIVE||1|NONE|OK|||133512|18.1.41|FinalCommit|BasicSession|1|228692000011950|41798123457|false||n/a||Data|web.mtel.ch|100||GPRS|false|4178|Switzerland (CHE)|Home On-Net|2023-03-27T04:14:24.000+0000|0|532365|521365|0|0|20949|51200|20949|20949|51200|51200|0|0|ggsn01.mtel.at;3888879263;220;64152|false|102007||15836516|102007|50|50|7271349938|MB|4997018|PREPAID|OK|1020020000652|||"{""accessType"":""4G"",""segmentEndTimestamp"":1679890985365,""subscriberLocationDetailedId"":""[MCCMNC][22803][eNB][110138][CI][23]@10.14.0.140"",""unchargedOverageUnits"":0}"';
    }

    private function validConfLine(): string
    {
        return '18.1|130|t|2|CRCE|CONF|crce02.prod.mtel|2023-03-13T13:00:34.631+0000|2023-03-13T13:00:34.631+0000|pre2postConversion@crce02.prod.mtel52976355234376669116388|1|1|6070155108|41784654321|POSTPAID|INSTALLED||1|NONE|OK|||124440|18.1|pre2postConversion||1|||CRM|mtel-logosoft|German|228692000001768|INSTALLED|102012|102012||0||||0|0|0|0|0|||0||||||||OK||""';
    }

    private function uploadedTxt(string $name, string $contents): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'xdr-test-');

        file_put_contents($path, $contents);

        return new UploadedFile(
            path: $path,
            originalName: $name,
            mimeType: 'text/plain',
            error: null,
            test: true,
        );
    }

    public function test_import_index_loads(): void
    {
        $response = $this->get(route('imports.index'));

        $response->assertOk();
        $response->assertSee('Import Batches');
    }

    public function test_cdr_upload_creates_batch_and_dispatches_job(): void
    {
        Queue::fake();

        $response = $this->post(route('imports.cdr.store'), [
            'cdr_file' => $this->uploadedTxt('cdr.txt', $this->validCdrLine() . PHP_EOL),
            'chunk_size' => 500,
            'delimiter' => '|'
        ]);

        $batch = ImportBatch::first();

        $this->assertNotNull($batch);
        $this->assertSame('cdr', $batch->type);
        $this->assertSame('pending', $batch->status);
        $this->assertNotNull($batch->file_hash);

        $response->assertRedirect(route('imports.show', $batch));

        Queue::assertPushed(ProcessCdrImportBatch::class);
    }

    public function test_conf_upload_creates_batch_and_dispatches_job(): void
    {
        Queue::fake();

        $response = $this->post(route('imports.conf.store'), [
            'conf_file' => $this->uploadedTxt('conf.txt', $this->validConfLine() . PHP_EOL),
            'chunk_size' => 500,
            'delimiter' => '|'
        ]);

        $batch = ImportBatch::first();

        $this->assertNotNull($batch);
        $this->assertSame('conf', $batch->type);
        $this->assertSame('pending', $batch->status);
        $this->assertNotNull($batch->file_hash);

        $response->assertRedirect(route('imports.show', $batch));

        Queue::assertPushed(ProcessConfImportBatch::class);
    }

    public function test_duplicate_cdr_upload_redirects_to_existing_batch(): void
    {
        Queue::fake();

        $contents = $this->validCdrLine() . PHP_EOL;
        $hash = hash('sha256', $contents);

        $existingBatch = ImportBatch::create([
            'type' => 'cdr',
            'original_filename' => 'existing-cdr.txt',
            'stored_path' => 'fake/path/existing-cdr.txt',
            'file_hash' => $hash,
            'delimiter' => '|',
            'status' => 'completed',
        ]);

        $response = $this->post(route('imports.cdr.store'), [
            'cdr_file' => $this->uploadedTxt('cdr.txt', $contents),
            'chunk_size' => 500,
            'delimiter' => '|'
        ]);

        $response->assertRedirect(route('imports.show', $existingBatch));

        $this->assertSame(1, ImportBatch::count());

        Queue::assertNotPushed(ProcessCdrImportBatch::class);
    }

    public function test_dashboard_loads(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('XDR Import Dashboard');
    }

    public function test_import_batch_pdf_report_can_be_generated(): void
    {
        $batch = ImportBatch::create([
            'type' => 'cdr',
            'original_filename' => 'cdr.txt',
            'stored_path' => 'fake/path/cdr.txt',
            'file_hash' => hash('sha256', 'fake'),
            'delimiter' => '|',
            'status' => 'completed',
            'total_rows' => 0,
            'successful_rows' => 0,
            'failed_rows' => 0,
        ]);

        $response = $this->get(route('imports.pdf', $batch));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }
}
