@extends('layouts.app')

@section('title', 'Reports | Campus Patrol Monitoring')

@section('content')
    <section class="panel">
        <div class="actions" style="justify-content: space-between;">
            <div>
                <h1 class="page-title">Report Generation</h1>
                <p class="subtle">Generate patrol and incident summary reports with date/guard/checkpoint filters.</p>
            </div>
            <a href="{{ route('admin.reports.print', request()->query()) }}" target="_blank" class="btn">Printable View</a>
        </div>
    </section>

    <section class="panel" style="margin-top: 12px;">
        <form method="GET" class="grid three">
            <div>
                <label class="field-label" for="from_date">From Date</label>
                <input class="input" id="from_date" type="date" name="from_date" value="{{ $filters['from_date'] }}">
            </div>
            <div>
                <label class="field-label" for="to_date">To Date</label>
                <input class="input" id="to_date" type="date" name="to_date" value="{{ $filters['to_date'] }}">
            </div>
            <div>
                <label class="field-label" for="guard_id">Guard</label>
                <select class="input" id="guard_id" name="guard_id">
                    <option value="">All Guards</option>
                    @foreach ($guards as $guard)
                        <option value="{{ $guard->id }}" @selected((string) $filters['guard_id'] === (string) $guard->id)>{{ $guard->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="checkpoint_id">Checkpoint</label>
                <select class="input" id="checkpoint_id" name="checkpoint_id">
                    <option value="">All Checkpoints</option>
                    @foreach ($checkpoints as $checkpoint)
                        <option value="{{ $checkpoint->id }}" @selected((string) $filters['checkpoint_id'] === (string) $checkpoint->id)>{{ $checkpoint->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="status">Scan Status</label>
                <select class="input" id="status" name="status">
                    <option value="">All</option>
                    <option value="verified" @selected($filters['status'] === 'verified')>Verified</option>
                    <option value="rejected" @selected($filters['status'] === 'rejected')>Rejected</option>
                </select>
            </div>
            <div class="actions" style="align-items: end;">
                <button class="btn btn-secondary" type="submit">Generate</button>
            </div>
        </form>
    </section>

    <section class="grid three" style="margin-top: 12px;">
        <article class="panel"><div class="subtle">Total Scans</div><h3 style="font-size: 1.4rem; margin: 6px 0 0;">{{ $summary['totalScans'] }}</h3></article>
        <article class="panel"><div class="subtle">Valid vs Invalid</div><h3 style="font-size: 1.4rem; margin: 6px 0 0;">{{ $summary['verifiedScans'] }} / {{ $summary['rejectedScans'] }}</h3></article>
        <article class="panel"><div class="subtle">Incidents (Resolved)</div><h3 style="font-size: 1.4rem; margin: 6px 0 0;">{{ $summary['totalIncidents'] }} ({{ $summary['resolvedIncidents'] }})</h3></article>
    </section>

    <section class="grid two" style="margin-top: 12px;">
        <article class="panel">
            <h2 style="font-size: 1rem;">Guard Performance</h2>
            <div style="overflow-x: auto;">
                <table>
                    <thead><tr><th>Guard</th><th>Verified</th><th>Rejected</th></tr></thead>
                    <tbody>
                        @forelse ($guardPerformance as $row)
                            <tr>
                                <td>{{ $row->guard_name }}</td>
                                <td>{{ $row->verified_count }}</td>
                                <td>{{ $row->rejected_count }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="subtle">No guard data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>

        <article class="panel">
            <h2 style="font-size: 1rem;">Checkpoint Activity</h2>
            <div style="overflow-x: auto;">
                <table>
                    <thead><tr><th>Checkpoint</th><th>Scan Count</th></tr></thead>
                    <tbody>
                        @forelse ($checkpointActivity as $row)
                            <tr>
                                <td>{{ $row->checkpoint_name }}</td>
                                <td>{{ $row->scan_count }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="subtle">No checkpoint activity found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>
    </section>

    <section class="grid two" style="margin-top: 12px;">
        <article class="panel">
            <h2 style="font-size: 1rem;">Patrol Logs (Sample)</h2>
            <div style="overflow-x: auto;">
                <table>
                    <thead><tr><th>Time</th><th>Guard</th><th>Checkpoint</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($patrolLogs as $log)
                            <tr>
                                <td>{{ $log->scanned_at->format('M d H:i') }}</td>
                                <td>{{ $log->guardUser?->name ?? 'Unknown' }}</td>
                                <td>{{ $log->checkpoint?->name ?? 'Invalid QR' }}</td>
                                <td><span class="tag {{ $log->status === 'verified' ? 'good' : 'bad' }}">{{ strtoupper($log->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="subtle">No patrol logs in current filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>

        <article class="panel">
            <h2 style="font-size: 1rem;">Incident Summary (Sample)</h2>
            <div style="overflow-x: auto;">
                <table>
                    <thead><tr><th>Date</th><th>Guard</th><th>Category</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($incidents as $incident)
                            <tr>
                                <td>{{ $incident->created_at->format('M d H:i') }}</td>
                                <td>{{ $incident->guardUser?->name ?? 'Unknown' }}</td>
                                <td>{{ $incident->category }}</td>
                                <td><span class="tag {{ $incident->status === 'resolved' ? 'good' : ($incident->status === 'reviewed' ? 'warn' : 'bad') }}">{{ strtoupper($incident->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="subtle">No incidents in current filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>
    </section>
@endsection

