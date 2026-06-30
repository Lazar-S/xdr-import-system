<?php

namespace App\Imports\Xdr;

use App\Models\CdrCallChargeRecord;
use App\Models\ImportBatch;

class CdrImportService
{
    public function __construct(
        private readonly CdrRecordParser $parser,
        private readonly XdrImportService $importer,
    ) {
    }

    public function import(string $path, int $chunkSize = 500, string $delimiter = '|'): ImportBatch
    {
        return $this->importer->import(
            path: $path,
            type: 'cdr',
            parser: $this->parser,
            targetTable: (new CdrCallChargeRecord())->getTable(),
            label: 'CDR',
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
            targetTable: (new CdrCallChargeRecord())->getTable(),
            chunkSize: $chunkSize,
        );
    }
}
