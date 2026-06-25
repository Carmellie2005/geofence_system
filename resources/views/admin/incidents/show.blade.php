@extends('layouts.app')

@section('title', 'Incident Review | Campus Patrol Monitoring')

@section('content')
    <section class="panel">
        <h1 class="page-title">Incident Review</h1>
        <p class="subtle">Review details, view evidence, and update incident workflow status.</p>
    </section>

    <section class="grid two" style="margin-top: 12px;">
        <article class="panel">
            <h2 style="font-size: 1rem; margin-bottom: 8px;">Incident Information</h2>
            <p><strong>Title:</strong> {{ $incident->title }}</p>
            <p><strong>Guard:</strong> {{ $incident->guardUser?->name ?? 'Unknown' }}</p>
            <p><strong>Category:</strong> {{ $incident->category }}</p>
            <p><strong>Severity:</strong> {{ strtoupper($incident->severity) }}</p>
            <p><strong>Checkpoint:</strong> {{ $incident->checkpoint?->name ?? 'N/A' }}</p>
            <p><strong>Occurred At:</strong> {{ optional($incident->occurred_at)->format('M d, Y H:i') ?? 'Not provided' }}</p>
            <p><strong>Related Patrol Log:</strong> {{ $incident->patrol_log_id ? '#'.$incident->patrol_log_id : 'N/A' }}</p>
            <p style="white-space: pre-wrap;"><strong>Description:</strong><br>{{ $incident->description }}</p>
        </article>

        <article class="panel">
            <h2 style="font-size: 1rem; margin-bottom: 8px;">Update Incident Status</h2>
            <form method="POST" action="{{ route('admin.incidents.update', $incident) }}" class="grid">
                @csrf
                @method('PUT')
                <div>
                    <label class="field-label" for="status">Status</label>
                    <select class="input" id="status" name="status" required>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected($incident->status === $status)>{{ strtoupper($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="field-label" for="severity">Severity</label>
                    <select class="input" id="severity" name="severity" required>
                        @foreach ($severities as $severity)
                            <option value="{{ $severity }}" @selected($incident->severity === $severity)>{{ strtoupper($severity) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="field-label" for="supervisor_notes">Supervisor Notes</label>
                    <textarea class="input" id="supervisor_notes" name="supervisor_notes" rows="4">{{ old('supervisor_notes', $incident->supervisor_notes) }}</textarea>
                </div>
                <div class="actions">
                    <button class="btn" type="submit">Save Update</button>
                    <a class="btn btn-secondary" href="{{ route('admin.incidents.index') }}">Back</a>
                </div>
            </form>
            <div style="margin-top: 10px;" class="subtle">
                Last reviewed by: {{ $incident->reviewer?->name ?? 'Not reviewed yet' }}
                <br>
                Resolved at: {{ optional($incident->resolved_at)->format('M d, Y H:i') ?? 'Pending' }}
            </div>
        </article>
    </section>

    <section class="panel" style="margin-top: 12px;">
        <h2 style="font-size: 1rem; margin-bottom: 8px;">Attached Incident Images</h2>
        <div class="grid three">
            @forelse ($incident->images as $image)
                <a href="{{ $image->url }}" target="_blank" rel="noopener">
                    <img src="{{ $image->url }}" alt="{{ $image->original_name }}" style="width: 100%; border-radius: 12px; border: 1px solid var(--line);">
                </a>
            @empty
                <p class="subtle">No images uploaded.</p>
            @endforelse
        </div>
    </section>
@endsection

