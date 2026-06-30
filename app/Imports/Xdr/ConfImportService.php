<?php

namespace App\Imports\Xdr;

use App\Models\ConfConfirmationRecord;
use App\Models\ImportBatch;

class ConfImportService
{
    public function __construct(
        private readonly ConfRecordParser $parser,
        private readonly XdrImportService $importer,
    ) {
    }

    public function import(string $path, int $chunkSize = 500, string $delimiter = '|'): ImportBatch
    {
        return $this->importer->import(
            path: $path,
            type: 'conf',
            parser: $this->parser,
            targetTable: (new ConfConfirmationRecord())->getTable(),
            label: 'CONF',
            chunkSize: $chunkSize,
            delimiter: $delimiter
        );
    }

    public function importIntoBatch(ImportBatch $batch, string $path, int $chunkSize = 500, string $delimiter = '|'): ImportBatch
    {
        return $this->importer->importIntoBatch(
            batch: $batch,
            path: $path,
            parser: $this->parser,
            targetTable: (new ConfConfirmationRecord())->getTable(),
            chunkSize: $chunkSize,
            delimiter: $delimiter
        );
    }
}
