@extends('layouts.app')

@section('title', 'Patrol Logs | Campus Patrol Monitoring')

@section('content')
    <section class="panel">
        <h1 class="page-title">Patrol Logs Monitoring</h1>
        <p class="subtle">Monitor valid and invalid scans with guard, checkpoint, and date filters.</p>
    </section>

    <section class="panel" style="margin-top: 12px;">
        <form method="GET" class="grid three">
            <div>
                <label class="field-label" for="status">Scan Status</label>
                <select class="input" id="status" name="status">
                    <option value="">All</option>
                    <option value="verified" @selected(($filters['status'] ?? '') === 'verified')>Verified</option>
                    <option value="rejected" @selected(($filters['status'] ?? '') === 'rejected')>Rejected</option>
                </select>
            </div>
            <div>
                <label class="field-label" for="guard_id">Guard</label>
                <select class="input" id="guard_id" name="guard_id">
                    <option value="">All Guards</option>
                    @foreach ($guards as $guard)
                        <option value="{{ $guard->id }}" @selected((string) ($filters['guard_id'] ?? '') === (string) $guard->id)>{{ $guard->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="checkpoint_id">Checkpoint</label>
                <select class="input" id="checkpoint_id" name="checkpoint_id">
                    <option value="">All Checkpoints</option>
                    @foreach ($checkpoints as $checkpoint)
                        <option value="{{ $checkpoint->id }}" @selected((string) ($filters['checkpoint_id'] ?? '') === (string) $checkpoint->id)>{{ $checkpoint->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="from_date">From</label>
                <input class="input" id="from_date" type="date" name="from_date" value="{{ $filters['from_date'] ?? '' }}">
            </div>
            <div>
                <label class="field-label" for="to_date">To</label>
                <input class="input" id="to_date" type="date" name="to_date" value="{{ $filters['to_date'] ?? '' }}">
            </div>
            <div class="actions" style="align-items: end;">
                <button class="btn btn-secondary" type="submit">Apply</button>
            </div>
        </form>
    </section>

    <section class="panel" style="margin-top: 12px;">
        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Scanned At</th>
                        <th>Guard</th>
                        <th>Checkpoint</th>
                        <th>Schedule</th>
                        <th>Status</th>
                        <th>Checkpoint Status</th>
                        <th>Distance</th>
                        <th>Checklist</th>
                        <th>Failure Reason</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td>{{ $log->scanned_at->format('M d, Y H:i:s') }}</td>
                            <td>{{ $log->guardUser?->name ?? 'Unknown' }}</td>
                            <td>{{ $log->checkpoint?->name ?? 'Invalid QR' }}</td>
                            <td>{{ $log->patrolSchedule?->title ?? 'N/A' }}</td>
                            <td><span class="tag {{ $log->status === 'verified' ? 'good' : 'bad' }}">{{ strtoupper($log->status) }}</span></td>
                            <td>{{ $log->checkpoint_status ? strtoupper(str_replace('_', ' ', $log->checkpoint_status)) : 'N/A' }}</td>
                            <td>{{ number_format($log->distance_meters, 2) }} m</td>
                            <td>{{ $log->checklist_completed ? 'Completed' : 'Pending' }}</td>
                            <td>{{ $log->failure_reason ?? 'Within geofence' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="subtle">No patrol logs found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top: 10px;">{{ $logs->links() }}</div>
    </section>
@endsection

