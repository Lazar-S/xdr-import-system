@extends('adminlte::page')

@section('title', 'Import Batch #' . $batch->id)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Import Batch #{{ $batch->id }}</h1>

        <div>
            <a href="{{ route('imports.pdf', $batch) }}" class="btn btn-outline-danger">
                <i class="fas fa-file-pdf mr-1"></i>
                Download PDF
            </a>

            <a href="{{ route('imports.index') }}" class="btn btn-default">
                <i class="fas fa-arrow-left mr-1"></i>
                Back to batches
            </a>
        </div>
    </div>
@endsection

@section('content')
    @if (in_array($batch->status, ['pending', 'processing'], true))
        <div class="alert alert-info">
            This import is currently {{ str_replace('_', ' ', $batch->status) }}.
            Refresh this page in a moment to see updated results.
        </div>
    @endif

    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @php
        $statusClass = match ($batch->status) {
            'completed' => 'success',
            'completed_with_errors' => 'warning',
            'failed' => 'danger',
            'processing' => 'primary',
            default => 'secondary',
        };
    @endphp

    <div class="row">
        <div class="col-md-3">
            <x-adminlte-small-box
                title="{{ number_format($batch->total_rows) }}"
                text="Total Rows"
                icon="fas fa-list"
                theme="info"
            />
        </div>

        <div class="col-md-3">
            <x-adminlte-small-box
                title="{{ number_format($batch->successful_rows) }}"
                text="Successful Rows"
                icon="fas fa-check"
                theme="success"
            />
        </div>

        <div class="col-md-3">
            <x-adminlte-small-box
                title="{{ number_format($batch->failed_rows) }}"
                text="Failed Rows"
                icon="fas fa-exclamation-triangle"
                theme="warning"
            />
        </div>

        <div class="col-md-3">
            <x-adminlte-small-box
                title="{{ ucfirst(str_replace('_', ' ', $batch->status)) }}"
                text="Status"
                icon="fas fa-info-circle"
                theme="{{ $statusClass }}"
            />
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                Batch details
            </h3>
        </div>

        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Type</dt>
                <dd class="col-sm-9">{{ strtoupper($batch->type) }}</dd>

                <dt class="col-sm-3">Original filename</dt>
                <dd class="col-sm-9">{{ $batch->original_filename }}</dd>

                <dt class="col-sm-3">Stored path</dt>
                <dd class="col-sm-9"><code>{{ $batch->stored_path }}</code></dd>

                <dt class="col-sm-3">File hash</dt>
                <dd class="col-sm-9"><code>{{ $batch->file_hash ?? '-' }}</code></dd>

                <dt class="col-sm-3">Delimiter</dt>
                <dd class="col-sm-9"><code>{{ $batch->delimiter }}</code></dd>

                <dt class="col-sm-3">Started at</dt>
                <dd class="col-sm-9">{{ $batch->started_at?->format('Y-m-d H:i:s') ?? '-' }}</dd>

                <dt class="col-sm-3">Finished at</dt>
                <dd class="col-sm-9">{{ $batch->finished_at?->format('Y-m-d H:i:s') ?? '-' }}</dd>

                @if ($batch->failure_reason)
                    <dt class="col-sm-3">Failure reason</dt>
                    <dd class="col-sm-9 text-danger">{{ $batch->failure_reason }}</dd>
                @endif
            </dl>
        </div>
    </div>

    @if ($failures->count() > 0)
        <div class="card card-warning">
            <div class="card-header">
                <h3 class="card-title">Import failures</h3>
            </div>

            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                    <tr>
                        <th style="width: 120px;">Line</th>
                        <th>Error</th>
                        <th>Raw record</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($failures as $failure)
                        <tr>
                            <td>{{ $failure->line_number }}</td>
                            <td class="text-danger">{{ $failure->error_message }}</td>
                            <td>
                                <code style="white-space: pre-wrap;">{{ $failure->raw_record }}</code>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @if ($failures->hasPages())
                <div class="card-footer">
                    {{ $failures->links() }}
                </div>
            @endif
        </div>
    @endif

    @if ($batch->type === 'cdr')
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    Imported CDR records
                </h3>
            </div>

            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                    <tr>
                        <th>Line</th>
                        <th>Ticket Type</th>
                        <th>Subscriber</th>
                        <th>IMSI</th>
                        <th>Traffic</th>
                        <th>Answer Time</th>
                        <th class="text-right">Charge</th>
                        <th>Currency</th>
                        <th>CRCE Result</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($cdrRecords as $record)
                        <tr>
                            <td>{{ $record->line_number }}</td>
                            <td>{{ $record->ticket_type_id }} / {{ $record->ticket_type }}</td>
                            <td>{{ $record->subscriber_address }}</td>
                            <td>{{ $record->imsi }}</td>
                            <td>{{ $record->traffic_type }}</td>
                            <td>{{ $record->answer_time?->format('Y-m-d H:i:s') ?? '-' }}</td>
                            <td class="text-right">{{ number_format($record->charge_amount) }}</td>
                            <td>{{ $record->currency }}</td>
                            <td>
                                    <span class="badge badge-{{ $record->crce_result_code === 'OK' ? 'success' : 'danger' }}">
                                        {{ $record->crce_result_code }}
                                    </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                No valid CDR records imported for this batch.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            @if ($cdrRecords->hasPages())
                <div class="card-footer">
                    {{ $cdrRecords->links() }}
                </div>
            @endif
        </div>
    @endif

    @if ($batch->type === 'conf')
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">
                    Imported CONF records
                </h3>
            </div>

            <div class="card-body table-responsive p-0">
                <table class="table table-hover table-striped mb-0">
                    <thead>
                    <tr>
                        <th>Line</th>
                        <th>Ticket Type</th>
                        <th>Subscriber</th>
                        <th>IMSI</th>
                        <th>Operation</th>
                        <th>Feature</th>
                        <th>Service Type</th>
                        <th>Language</th>
                        <th>CRCE Result</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($confRecords as $record)
                        <tr>
                            <td>{{ $record->line_number }}</td>
                            <td>{{ $record->ticket_type_id }} / {{ $record->ticket_type }}</td>
                            <td>{{ $record->subscriber_address }}</td>
                            <td>{{ $record->imsi }}</td>
                            <td>{{ $record->crce_operation }}</td>
                            <td>{{ $record->active_feature ?? '-' }}</td>
                            <td>{{ $record->service_type ?? '-' }}</td>
                            <td>{{ $record->subscriber_language }}</td>
                            <td>
                                <span class="badge badge-{{ $record->crce_result_code === 'OK' ? 'success' : 'danger' }}">
                                    {{ $record->crce_result_code }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">
                                No valid CONF records imported for this batch.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            @if ($confRecords->hasPages())
                <div class="card-footer">
                    {{ $confRecords->links() }}
                </div>
            @endif
        </div>
    @endif
@endsection

@section('js')
    @if (in_array($batch->status, ['pending', 'processing'], true))
        <script>
            setTimeout(() => {
                window.location.reload();
            }, 3000);
        </script>
    @endif
@endsection
