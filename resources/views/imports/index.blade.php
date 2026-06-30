@extends('adminlte::page')

@section('title', 'Import Batches')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Import Batches</h1>

        <a href="{{ route('imports.cdr.create') }}" class="btn btn-primary">
            <i class="fas fa-upload mr-1"></i>
            Import CDR
        </a>
    </div>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                Recent imports
            </h3>
        </div>

        <div class="card-body table-responsive p-0">
            <table class="table table-hover table-striped mb-0">
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Type</th>
                    <th>File</th>
                    <th>Status</th>
                    <th class="text-right">Total</th>
                    <th class="text-right">Successful</th>
                    <th class="text-right">Failed</th>
                    <th>Started</th>
                    <th>Finished</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($batches as $batch)
                    <tr>
                        <td>{{ $batch->id }}</td>
                        <td>
                                <span class="badge badge-info text-uppercase">
                                    {{ $batch->type }}
                                </span>
                        </td>
                        <td>{{ $batch->original_filename }}</td>
                        <td>
                            @php
                                $statusClass = match ($batch->status) {
                                    'completed' => 'success',
                                    'completed_with_errors' => 'warning',
                                    'failed' => 'danger',
                                    'processing' => 'primary',
                                    default => 'secondary',
                                };
                            @endphp

                            <span class="badge badge-{{ $statusClass }}">
                                    {{ str_replace('_', ' ', $batch->status) }}
                                </span>
                        </td>
                        <td class="text-right">{{ number_format($batch->total_rows) }}</td>
                        <td class="text-right">{{ number_format($batch->successful_rows) }}</td>
                        <td class="text-right">{{ number_format($batch->failed_rows) }}</td>
                        <td>{{ $batch->started_at?->format('Y-m-d H:i:s') ?? '-' }}</td>
                        <td>{{ $batch->finished_at?->format('Y-m-d H:i:s') ?? '-' }}</td>
                        <td class="text-right">
                            <a href="{{ route('imports.show', $batch) }}" class="btn btn-sm btn-outline-primary">
                                View
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center text-muted py-4">
                            No import batches yet.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        @if ($batches->hasPages())
            <div class="card-footer">
                {{ $batches->links() }}
            </div>
        @endif
    </div>
@endsection
