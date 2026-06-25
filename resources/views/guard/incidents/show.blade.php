@extends('layouts.app')

@section('title', 'Incident Detail | Campus Patrol Monitoring')

@section('content')
    <section class="panel">
        <div class="actions" style="justify-content: space-between;">
            <div>
                <h1 class="page-title">{{ $incident->title }}</h1>
                <p class="subtle">
                    {{ $incident->category }} | Severity: {{ strtoupper($incident->severity) }}
                </p>
            </div>
            <span class="tag {{ $incident->status === 'resolved' ? 'good' : ($incident->status === 'reviewed' ? 'warn' : 'bad') }}">{{ strtoupper($incident->status) }}</span>
        </div>
    </section>

    <section class="grid two" style="margin-top: 12px;">
        <article class="panel">
            <h2 style="font-size: 1rem; margin-bottom: 8px;">Incident Details</h2>
            <p><strong>Reported At:</strong> {{ $incident->created_at->format('M d, Y H:i') }}</p>
            <p><strong>Occurred At:</strong> {{ optional($incident->occurred_at)->format('M d, Y H:i') ?? 'Not provided' }}</p>
            <p><strong>Checkpoint:</strong> {{ $incident->checkpoint?->name ?? 'Not linked' }}</p>
            <p><strong>Related Patrol Log:</strong> {{ $incident->patrol_log_id ? '#'.$incident->patrol_log_id : 'None' }}</p>
            <p style="white-space: pre-wrap;"><strong>Description:</strong><br>{{ $incident->description }}</p>
        </article>

        <article class="panel">
            <h2 style="font-size: 1rem; margin-bottom: 8px;">Supervisor Review</h2>
            <p><strong>Status:</strong> {{ strtoupper($incident->status) }}</p>
            <p><strong>Supervisor Notes:</strong> {{ $incident->supervisor_notes ?: 'No notes yet.' }}</p>
            <p><strong>Resolved At:</strong> {{ optional($incident->resolved_at)->format('M d, Y H:i') ?? 'Pending resolution' }}</p>
            <div class="actions" style="margin-top: 8px;">
                <a class="btn btn-secondary" href="{{ route('guard.incidents.index') }}">Back to Incidents</a>
            </div>
        </article>
    </section>

    <section class="panel" style="margin-top: 12px;">
        <h2 style="font-size: 1rem; margin-bottom: 8px;">Attached Images</h2>
        <div class="grid three">
            @forelse ($incident->images as $image)
                <a href="{{ $image->url }}" target="_blank" rel="noopener">
                    <img src="{{ $image->url }}" alt="{{ $image->original_name }}" style="width: 100%; border-radius: 12px; border: 1px solid var(--line);">
                </a>
            @empty
                <p class="subtle">No images attached.</p>
            @endforelse
        </div>
    </section>
@endsection

