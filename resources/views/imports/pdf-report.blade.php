<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Import Batch #{{ $batch->id }} Report</title>

    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #222;
        }

        h1, h2, h3 {
            margin: 0 0 8px 0;
        }

        h1 {
            font-size: 22px;
        }

        h2 {
            font-size: 15px;
            margin-top: 18px;
            border-bottom: 1px solid #444;
            padding-bottom: 4px;
        }

        .muted {
            color: #666;
        }

        .summary {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }

        .summary th,
        .summary td {
            border: 1px solid #ccc;
            padding: 6px;
            text-align: left;
        }

        .summary th {
            background: #f2f2f2;
            width: 22%;
        }

        .stats {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .stats td {
            border: 1px solid #ccc;
            padding: 8px;
            text-align: center;
        }

        .stat-value {
            font-size: 18px;
            font-weight: bold;
            display: block;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }

        table.data th,
        table.data td {
            border: 1px solid #ccc;
            padding: 4px;
            vertical-align: top;
        }

        table.data th {
            background: #f2f2f2;
        }

        .status {
            font-weight: bold;
            text-transform: uppercase;
        }

        .small {
            font-size: 8px;
        }

        .raw {
            font-size: 7px;
            word-break: break-all;
        }

        .footer-note {
            margin-top: 20px;
            font-size: 8px;
            color: #666;
        }
    </style>
</head>
<body>
<h1>XDR Import Batch Report</h1>

<p class="muted">
    Generated at {{ $generatedAt->format('Y-m-d H:i:s') }}
</p>

<h2>Batch Summary</h2>

<table class="summary">
    <tr>
        <th>Batch ID</th>
        <td>{{ $batch->id }}</td>
        <th>Type</th>
        <td>{{ strtoupper($batch->type) }}</td>
    </tr>
    <tr>
        <th>Original Filename</th>
        <td>{{ $batch->original_filename }}</td>
        <th>Status</th>
        <td class="status">{{ str_replace('_', ' ', $batch->status) }}</td>
    </tr>
    <tr>
        <th>Started At</th>
        <td>{{ $batch->started_at?->format('Y-m-d H:i:s') ?? '-' }}</td>
        <th>Finished At</th>
        <td>{{ $batch->finished_at?->format('Y-m-d H:i:s') ?? '-' }}</td>
    </tr>
    <tr>
        <th>Stored Path</th>
        <td colspan="3" class="small">{{ $batch->stored_path }}</td>
    </tr>
    <tr>
        <th>File Hash</th>
        <td colspan="3" class="small">{{ $batch->file_hash ?? '-' }}</td>
    </tr>
    <tr>
        <th>Delimiter</th>
        <td colspan="3"><code>{{ $batch->delimiter }}</code></td>
    </tr>
</table>

<table class="stats">
    <tr>
        <td>
            <span class="stat-value">{{ number_format($batch->total_rows) }}</span>
            Total Rows
        </td>
        <td>
            <span class="stat-value">{{ number_format($batch->successful_rows) }}</span>
            Successful Rows
        </td>
        <td>
            <span class="stat-value">{{ number_format($batch->failed_rows) }}</span>
            Failed Rows
        </td>
    </tr>
</table>

@if ($batch->failure_reason)
    <h2>Batch Failure Reason</h2>
    <p>{{ $batch->failure_reason }}</p>
@endif

@if ($failures->count() > 0)
    <h2>Import Failures - First {{ $failures->count() }}</h2>

    <table class="data">
        <thead>
        <tr>
            <th style="width: 8%;">Line</th>
            <th style="width: 28%;">Error</th>
            <th>Raw Record</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($failures as $failure)
            <tr>
                <td>{{ $failure->line_number }}</td>
                <td>{{ $failure->error_message }}</td>
                <td class="raw">{{ \Illuminate\Support\Str::limit($failure->raw_record, 350) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

@if ($batch->type === 'cdr')
    <h2>Imported CDR Records - First {{ $cdrRecords->count() }}</h2>

    <table class="data">
        <thead>
        <tr>
            <th>Line</th>
            <th>Subscriber</th>
            <th>IMSI</th>
            <th>Traffic</th>
            <th>Answer Time</th>
            <th>Duration</th>
            <th>Charge</th>
            <th>Currency</th>
            <th>Result</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($cdrRecords as $record)
            <tr>
                <td>{{ $record->line_number }}</td>
                <td>{{ $record->subscriber_address }}</td>
                <td>{{ $record->imsi }}</td>
                <td>{{ $record->traffic_type }}</td>
                <td>{{ $record->answer_time?->format('Y-m-d H:i:s') ?? '-' }}</td>
                <td>{{ $record->call_duration ?? '-' }}</td>
                <td>{{ $record->charge_amount }}</td>
                <td>{{ $record->currency }}</td>
                <td>{{ $record->crce_result_code }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="9">No imported CDR records available.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
@endif

@if ($batch->type === 'conf')
    <h2>Imported CONF Records - First {{ $confRecords->count() }}</h2>

    <table class="data">
        <thead>
        <tr>
            <th>Line</th>
            <th>Subscriber</th>
            <th>IMSI</th>
            <th>Operation</th>
            <th>Feature</th>
            <th>Service</th>
            <th>Language</th>
            <th>Result</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($confRecords as $record)
            <tr>
                <td>{{ $record->line_number }}</td>
                <td>{{ $record->subscriber_address }}</td>
                <td>{{ $record->imsi }}</td>
                <td>{{ $record->crce_operation }}</td>
                <td>{{ $record->active_feature ?? '-' }}</td>
                <td>{{ $record->service_type ?? '-' }}</td>
                <td>{{ $record->subscriber_language }}</td>
                <td>{{ $record->crce_result_code }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="8">No imported CONF records available.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
@endif

<p class="footer-note">
    This PDF is a generated audit report based on imported database records.
    It intentionally includes a preview of parsed rows and failures rather than a full raw data dump.
</p>
</body>
</html>
