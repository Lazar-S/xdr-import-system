@extends('adminlte::page')

@section('title', 'Import CDR File')

@section('content_header')
    <h1>Import CDR File</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-lg-8">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title">Upload pipe-delimited CDR TXT file</h3>
                </div>

                <form method="POST" action="{{ route('imports.cdr.store') }}" enctype="multipart/form-data">
                    @csrf

                    <div class="card-body">
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <strong>Import could not be started.</strong>

                                <ul class="mb-0 mt-2">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="form-group">
                            <label for="cdr_file">CDR file</label>

                            <div class="custom-file">
                                <input
                                    type="file"
                                    name="cdr_file"
                                    id="cdr_file"
                                    class="custom-file-input @error('cdr_file') is-invalid @enderror"
                                    required
                                >
                                <label class="custom-file-label" for="cdr_file">Choose file</label>

                                @error('cdr_file')
                                <span class="invalid-feedback d-block">{{ $message }}</span>
                                @enderror
                            </div>

                            <small class="form-text text-muted">
                                Expected format: CRCE CDR pipe-delimited TXT file with 73 fields per row.
                            </small>
                        </div>

                        <div class="form-group">
                            <label for="chunk_size">Insert chunk size</label>

                            <input
                                type="number"
                                name="chunk_size"
                                id="chunk_size"
                                class="form-control @error('chunk_size') is-invalid @enderror"
                                value="{{ old('chunk_size', 500) }}"
                                min="1"
                                max="5000"
                            >

                            @error('chunk_size')
                                <span class="invalid-feedback d-block">{{ $message }}</span>
                            @enderror

                            <small class="form-text text-muted">
                                Number of valid rows inserted per database batch. Default: 500.
                            </small>
                        </div>

                            <select name="delimiter" class="form-control">
                                <option value="|">Pipe-delimited TXT (|)</option>
                                <option value=",">Comma-separated CSV (,)</option>
                            </select>
                    </div>

                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-file-import mr-1"></i>
                            Import
                        </button>

                        <a href="{{ route('imports.index') }}" class="btn btn-default">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card card-outline card-info">
                <div class="card-header">
                    <h3 class="card-title">Import behavior</h3>
                </div>

                <div class="card-body">
                    <p>
                        Valid CDR rows are imported into the CDR table.
                        Invalid rows are stored separately as import failures.
                    </p>

                    <ul class="mb-0">
                        <li>Blank lines are skipped.</li>
                        <li>Physical line numbers are preserved.</li>
                        <li>Expected ticket types: 100, 101, 102.</li>
                        <li>Expected ticket category: <code>CDR</code>.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('js')
    <script>
        document.querySelectorAll('.custom-file-input').forEach((input) => {
            input.addEventListener('change', (event) => {
                const fileName = event.target.files[0]?.name || 'Choose file';
                const label = event.target.closest('.custom-file').querySelector('.custom-file-label');

                if (label) {
                    label.textContent = fileName;
                }
            });
        });
    </script>
@endsection
