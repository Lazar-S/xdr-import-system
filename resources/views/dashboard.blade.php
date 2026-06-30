@extends('adminlte::page')

@section('title', 'Dashboard')

@section('content_header')
    <h1>XDR Import Dashboard</h1>
@endsection

@section('content')
    <div class="row">
        <div class="col-md-3">
            <x-adminlte-small-box
                title="{{ number_format($stats['total_batches']) }}"
                text="Total Import Batches"
                icon="fas fa-file-import"
                theme="info"
            />
        </div>

        <div class="col-md-3">
            <x-adminlte-small-box
                title="{{ number_format($stats['cdr_batches']) }}"
                text="CDR Batches"
                icon="fas fa-phone"
                theme="primary"
            />
        </div>

        <div class="col-md-3">
            <x-adminlte-small-box
                title="{{ number_format($stats['conf_batches']) }}"
                text="CONF Batches"
                icon="fas fa-user-cog"
                theme="success"
            />
        </div>

        <div class="col-md-3">
            <x-adminlte-small-box
                title="{{ number_format($stats['failed_rows']) }}"
                text="Failed Rows"
                icon="fas fa-exclamation-triangle"
                theme="warning"
            />
        </div>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Recent import batches</h3>
                </div>

                <div class="card-body table-responsive p-0">
                    <table class="table table-hover table-striped mb-0">
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>Type</th>
                            <th>File</th>
                            <th>Status</th>
                            <th class="text-right">Rows</th>
                            <th class="text-right">Failed</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($recentBatches as $batch)
                            @php
                                $statusClass = match ($batch->status) {
                                    'completed' => 'success',
                                    'completed_with_errors' => 'warning',
                                    'failed' => 'danger',
                                    'processing' => 'primary',
                                    'pending' => 'secondary',
                                    default => 'secondary',
                                };
                            @endphp

                            <tr>
                                <td>{{ $batch->id }}</td>
                                <td>
                                        <span class="badge badge-info text-uppercase">
                                            {{ $batch->type }}
                                        </span>
                                </td>
                                <td>{{ $batch->original_filename }}</td>
                                <td>
                                        <span class="badge badge-{{ $statusClass }}">
                                            {{ str_replace('_', ' ', $batch->status) }}
                                        </span>
                                </td>
                                <td class="text-right">{{ number_format($batch->total_rows) }}</td>
                                <td class="text-right">{{ number_format($batch->failed_rows) }}</td>
                                <td class="text-right">
                                    <a href="{{ route('imports.show', $batch) }}" class="btn btn-sm btn-outline-primary">
                                        View
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    No imports yet.
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="card-footer">
                    <a href="{{ route('imports.index') }}" class="btn btn-default">
                        View all batches
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card card-primary card-outline">
                <div class="card-header">
                    <h3 class="card-title">Quick actions</h3>
                </div>

                <div class="card-body">
                    <a href="{{ route('imports.cdr.create') }}" class="btn btn-primary btn-block">
                        <i class="fas fa-upload mr-1"></i>
                        Import CDR File
                    </a>

                    <a href="{{ route('imports.conf.create') }}" class="btn btn-success btn-block">
                        <i class="fas fa-upload mr-1"></i>
                        Import CONF File
                    </a>

                    <a href="{{ route('imports.index') }}" class="btn btn-default btn-block">
                        <i class="fas fa-list mr-1"></i>
                        View Import Batches
                    </a>
                </div>
            </div>

            <div class="card card-outline card-info">
                <div class="card-header">
                    <h3 class="card-title">Supported formats</h3>
                </div>

                <div class="card-body">
                    <dl class="mb-0">
                        <dt>CDR</dt>
                        <dd>CRCE Call Charge Records, 73 fields, ticket type IDs 100, 101, 102.</dd>

                        <dt>CONF</dt>
                        <dd>CRCE Confirmation Records, 59 fields, ticket type ID 130.</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
