@extends('layouts.app')

@section('title', 'Report Incident | Campus Patrol Monitoring')

@section('content')
    <section class="panel">
        <h1 class="page-title">Submit Incident Report</h1>
        <p class="subtle">Provide incident details and upload supporting images from the patrol site.</p>
    </section>

    <section class="panel" style="margin-top: 12px;">
        <form method="POST" action="{{ route('guard.incidents.store') }}" enctype="multipart/form-data" class="grid">
            @csrf
            <div>
                <label class="field-label" for="title">Incident Title</label>
                <input class="input" id="title" name="title" value="{{ old('title') }}" required>
            </div>

            <div class="grid two">
                <div>
                    <label class="field-label" for="category">Category</label>
                    <select class="input" id="category" name="category" required>
                        <option value="">Select category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(old('category') === $category)>{{ $category }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="field-label" for="severity">Severity</label>
                    <select class="input" id="severity" name="severity" required>
                        @foreach ($severities as $severity)
                            <option value="{{ $severity }}" @selected(old('severity', 'medium') === $severity)>{{ strtoupper($severity) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="field-label" for="description">Description</label>
                <textarea class="input" id="description" name="description" rows="4" required>{{ old('description') }}</textarea>
            </div>

            <div class="grid two">
                <div>
                    <label class="field-label" for="checkpoint_id">Checkpoint (optional)</label>
                    <select class="input" id="checkpoint_id" name="checkpoint_id">
                        <option value="">Select checkpoint</option>
                        @foreach ($checkpoints as $checkpoint)
                            <option value="{{ $checkpoint->id }}" @selected((string) old('checkpoint_id') === (string) $checkpoint->id)>{{ $checkpoint->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="field-label" for="patrol_log_id">Related Patrol Log (optional)</label>
                    <select class="input" id="patrol_log_id" name="patrol_log_id">
                        <option value="">Select verified log</option>
                        @foreach ($recentPatrolLogs as $log)
                            <option value="{{ $log->id }}" @selected((string) old('patrol_log_id') === (string) $log->id)>
                                {{ $log->scanned_at->format('M d H:i') }} - {{ $log->checkpoint?->name ?? 'Unknown' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid two">
                <div>
                    <label class="field-label" for="occurred_at">Date and Time</label>
                    <input class="input" id="occurred_at" type="datetime-local" name="occurred_at" value="{{ old('occurred_at', now()->format('Y-m-d\TH:i')) }}" required>
                </div>
                <div>
                    <label class="field-label" for="images">Incident Images (up to 4)</label>
                    <input class="input" id="images" type="file" name="images[]" accept="image/*" multiple>
                </div>
            </div>

            <div class="actions">
                <button class="btn" type="submit">Submit Incident</button>
                <a href="{{ route('guard.incidents.index') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </section>
@endsection

