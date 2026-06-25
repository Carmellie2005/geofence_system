@extends('layouts.app')

@section('title', 'Patrol Checklist | Campus Patrol Monitoring')

@section('content')
    <section class="panel">
        <h1 class="page-title">Patrol Checklist</h1>
        <p class="subtle">
            Checkpoint: <strong>{{ $patrolLog->checkpoint?->name ?? 'Unknown' }}</strong>
            | Scan Time: {{ $patrolLog->scanned_at->format('M d, Y H:i:s') }}
        </p>
    </section>

    <section class="panel" style="margin-top: 12px;">
        <form method="POST" action="{{ route('guard.checklists.update', $patrolLog) }}" class="grid">
            @csrf
            @method('PUT')

            @foreach ($checklistItems as $item)
                @php
                    $current = $existingResponses[$item->id] ?? null;
                    $currentValue = old("items.$item->id.value", $current?->response ? '1' : '0');
                @endphp
                <div class="panel" style="background: #f7fbfd;">
                    <strong>{{ $item->label }}</strong>
                    <div class="actions" style="margin-top: 8px;">
                        <label><input type="radio" name="items[{{ $item->id }}][value]" value="1" {{ $currentValue === '1' ? 'checked' : '' }}> Yes</label>
                        <label><input type="radio" name="items[{{ $item->id }}][value]" value="0" {{ $currentValue === '0' ? 'checked' : '' }}> No</label>
                    </div>
                    <div style="margin-top: 8px;">
                        <label class="field-label" for="remarks-{{ $item->id }}">Remarks (optional)</label>
                        <textarea class="input" id="remarks-{{ $item->id }}" name="items[{{ $item->id }}][remarks]" rows="2">{{ old("items.$item->id.remarks", $current?->remarks) }}</textarea>
                    </div>
                </div>
            @endforeach

            <div class="actions">
                <button class="btn" type="submit">Submit Checklist</button>
                <a href="{{ route('guard.history') }}" class="btn btn-secondary">Back to History</a>
            </div>
        </form>
    </section>
@endsection

