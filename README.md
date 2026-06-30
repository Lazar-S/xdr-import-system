# XDR Importer

Laravel 12 application for importing telecom XDR files into a database, reviewing import results through an AdminLTE interface, and generating PDF reports from imported data.

The project currently supports two CRCE ticket formats:

- **CDR / Call Charge Records**
- **CONF / Confirmation Records**

The importer is based on the provided vendor documentation for the generic XDR ticket header, CRCE CDR records, and CRCE CONF records.

---

## Features

- Import CRCE CDR pipe-delimited TXT files
- Import CRCE CONF pipe-delimited TXT files
- Parse and validate records using explicit field maps
- Store valid records in dedicated database tables
- Store invalid rows separately as import failures
- Track each import as an import batch
- Preserve physical line numbers and raw records for auditing
- Detect duplicate uploads using SHA-256 file hashes
- Import files from the command line
- Import files through an AdminLTE web interface
- Process web imports through Laravel queues
- Generate PDF reports for imported batches
- Automated tests for parsers, services, jobs, controllers, and PDF generation

---

## Supported File Types

### CDR

CRCE Call Charge Record files.

Expected structure:

```txt
Fields 1–23    Generic XDR Ticket Header
Fields 24–73   CRCE CDR fields
```

Supported ticket type IDs:

```txt
100 - CRCE CDR Call Commit
101 - CRCE CDR regular/fallback call, SMS, data
102 - CRCE CDR lost revenue
```

Expected ticket category:

```txt
CDR
```

Expected field count:

```txt
73
```

---

### CONF

CRCE Confirmation Record files.

Expected structure:

```txt
Fields 1–23    Generic XDR Ticket Header
Fields 24–59   CRCE CONF fields
```

Supported ticket type ID:

```txt
130 - CRCE CONF
```

Expected ticket category:

```txt
CONF
```

Expected field count:

```txt
59
```

---

## Architecture

The import feature is intentionally split into small, testable classes.

### Field maps

Field maps define the relationship between source field positions and local database columns.

```txt
app/Imports/Xdr/CdrFieldMap.php
app/Imports/Xdr/ConfFieldMap.php
```

These classes also define which columns should be cast as booleans, integers, timestamps, JSON, etc.

---

### Value casting

```txt
app/Imports/Xdr/XdrValueCaster.php
```

Responsible for converting raw string values into appropriate PHP values:

- blank strings to `null`
- booleans such as `t`, `true`, `1`, `f`, `false`, `0`
- integers and big integers
- timestamps
- JSON fields

---

### Record parsers

```txt
app/Imports/Xdr/CdrRecordParser.php
app/Imports/Xdr/ConfRecordParser.php
```

Responsible for parsing and validating one row at a time.

They validate:

- expected field count
- ticket type ID
- application value
- ticket category

For example, CDR records must be CRCE records with ticket type `CDR`, while CONF records must be CRCE records with ticket type `CONF`.

---

### Shared import service

```txt
app/Imports/Xdr/XdrImportService.php
```

Contains the shared import algorithm:

- validate file existence
- calculate file hash
- reject duplicate imports
- create or update import batch
- read file line by line
- skip blank lines
- parse each row
- insert valid rows in chunks
- store invalid rows in `import_failures`
- update batch totals and status

---

### Type-specific import services

```txt
app/Imports/Xdr/CdrImportService.php
app/Imports/Xdr/ConfImportService.php
```

Thin wrappers around the shared import service.

They provide:

- import type
- parser
- destination database table
- duplicate detection label

---

### Queue jobs

```txt
app/Jobs/ProcessCdrImportBatch.php
app/Jobs/ProcessConfImportBatch.php
```

Used by the web interface so large imports do not run inside the browser request.

---

### Console commands

```txt
app/Console/Commands/ImportCdrFile.php
app/Console/Commands/ImportConfFile.php
```

Allow imports to be run from the command line.

---

## Database Tables

### `import_batches`

Stores file-level import audit information.

Important columns:

- `type`
- `original_filename`
- `stored_path`
- `file_hash`
- `total_rows`
- `successful_rows`
- `failed_rows`
- `status`
- `started_at`
- `finished_at`
- `failure_reason`

Possible statuses:

```txt
pending
processing
completed
completed_with_errors
failed
```

---

### `import_failures`

Stores row-level failures for records that could not be parsed.

Important columns:

- `import_batch_id`
- `line_number`
- `raw_record`
- `error_message`

---

### `cdr_call_charge_records`

Stores valid parsed CDR records.

Includes:

- import provenance columns
- 23 generic XDR header columns
- 50 CDR-specific columns
- raw source record

---

### `conf_confirmation_records`

Stores valid parsed CONF records.

Includes:

- import provenance columns
- 23 generic XDR header columns
- 36 CONF-specific columns
- raw source record

---

## Installation

Install PHP dependencies:

```bash
composer install
```

Copy environment file:

```bash
cp .env.example .env
```

Generate application key:

```bash
php artisan key:generate
```

Configure the database connection in `.env`.

Run migrations:

```bash
php artisan migrate
```

---

## Queue Setup

Web imports are queued.

Set the queue driver in `.env`:

```env
QUEUE_CONNECTION=database
```

Create queue tables if they do not already exist:

```bash
php artisan queue:table
php artisan queue:failed-table
php artisan migrate
```

Run the queue worker:

```bash
php artisan queue:work
```

The worker must be running for web uploads to be processed.

---

## Running the Application

Start the local development server:

```bash
php artisan serve
```

Visit:

```txt
http://127.0.0.1:8000
```

The dashboard provides access to:

- CDR import screen
- CONF import screen
- import batch list
- recent import summaries

---

## Importing Files from the UI

### CDR Import

Go to:

```txt
Imports → Import CDR
```

Upload a valid CRCE CDR TXT file.

The file is stored, an import batch is created, and a queued job processes the file.

---

### CONF Import

Go to:

```txt
Imports → Import CONF
```

Upload a valid CRCE CONF TXT file.

The file is stored, an import batch is created, and a queued job processes the file.

---

## Importing Files from the Command Line

### Import CDR

```bash
php artisan xdr:import-cdr storage/app/imports/cdr.txt
```

Optional chunk size:

```bash
php artisan xdr:import-cdr storage/app/imports/cdr.txt --chunk=1000
```

---

### Import CONF

```bash
php artisan xdr:import-conf storage/app/imports/conf.txt
```

Optional chunk size:

```bash
php artisan xdr:import-conf storage/app/imports/conf.txt --chunk=1000
```

---

## Duplicate Import Protection

Each uploaded/imported file is hashed using SHA-256.

If a file with the same hash and same import type has already been imported, queued, or processed with errors, the system prevents a duplicate import.

Protected statuses:

```txt
pending
processing
completed
completed_with_errors
```

This prevents accidental duplicate billing data imports while still allowing failed imports to be investigated.

---

## PDF Reports

Each import batch can generate a PDF report from database data.

The report includes:

- batch metadata
- original filename
- stored path
- file hash
- import status
- row totals
- failure reason, if any
- first 50 import failures
- first 50 imported CDR or CONF records

The PDF is intentionally designed as an audit/report document rather than a full raw data dump. PDF is not a suitable format for exporting very large telecom datasets. A full machine-readable export would be better implemented as CSV or XLSX.

PDF reports are generated from Blade views using DomPDF.

---

## Testing

Run the full test suite:

```bash
php artisan test
```

The tests cover:

- CDR parser behavior
- CONF parser behavior
- value casting
- invalid field counts
- invalid ticket types
- CDR import service
- CONF import service
- row-level import failures
- duplicate file detection
- queued CDR jobs
- queued CONF jobs
- controller upload behavior
- PDF report generation

---

## Design Decisions

### Why use import batches?

Import batches provide file-level traceability.

They answer:

- which file was imported
- when it started
- when it finished
- how many rows were processed
- how many rows succeeded
- how many rows failed
- whether the import completed or failed

---

### Why store raw records?

Each valid parsed row stores the original raw record.

This allows the parsed database values to be compared directly against the source line during debugging, auditing, or review.

---

### Why store failed rows separately?

Rows that cannot be parsed are not valid CDR or CONF records.

Instead of forcing them into the parsed record tables, they are stored in `import_failures` with their physical line number, raw text, and error message.

This keeps parsed data clean while preserving failed data for review.

---

### Why use queued jobs for the UI?

Large telecom files can take time to process.

Running imports directly in a browser request risks request timeouts and poor user experience.

The UI therefore creates an import batch and dispatches a queue job. The user can view the batch page while the job processes in the background.

---

### Why keep command-line imports?

Command-line imports are useful for:

- local testing
- scheduled imports
- server-side/manual imports
- debugging without browser upload concerns

Both CLI and UI imports use the same import service layer.

---

### Why generate PDF reports instead of full dumps?

PDF is best suited for readable summaries and audit documents.

The generated PDF report summarizes the import batch and previews the data. For full large-scale exports, CSV or XLSX would be more appropriate.

---

## Main Project Structure

```txt
app/
  Console/
    Commands/
      ImportCdrFile.php
      ImportConfFile.php

  Imports/
    Xdr/
      CdrFieldMap.php
      CdrImportService.php
      CdrRecordParser.php
      ConfFieldMap.php
      ConfImportService.php
      ConfRecordParser.php
      XdrImportService.php
      XdrValueCaster.php

  Jobs/
    ProcessCdrImportBatch.php
    ProcessConfImportBatch.php

  Models/
    CdrCallChargeRecord.php
    ConfConfirmationRecord.php
    ImportBatch.php
    ImportFailure.php

resources/
  views/
    dashboard.blade.php
    imports/
      cdr-create.blade.php
      conf-create.blade.php
      index.blade.php
      show.blade.php
      pdf-report.blade.php
```

---

## Final Smoke Test Checklist

From a clean database:

```bash
php artisan migrate:fresh
php artisan test
```

Then start the app:

```bash
php artisan serve
```

In another terminal:

```bash
php artisan queue:work
```

Then verify:

- CDR file can be uploaded through the UI
- CONF file can be uploaded through the UI
- duplicate uploads redirect to the existing batch
- failed rows appear in the import failure table
- PDF report can be generated for a CDR batch
- PDF report can be generated for a CONF batch
- command-line CDR import works
- command-line CONF import works
