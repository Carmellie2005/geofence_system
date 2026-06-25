@extends('layouts.app')

@section('title', 'Patrol History | Campus Patrol Monitoring')

@section('content')
    <section class="panel">
        <h1 class="page-title">Patrol and Incident History</h1>
        <p class="subtle">Review your previous checkpoint scans, checklist status, and submitted incidents.</p>
    </section>

    <section class="panel" style="margin-top: 12px;">
        <form method="GET" class="actions">
            <div>
                <label class="field-label" for="status">Scan Status Filter</label>
                <select class="input" id="status" name="status">
                    <option value="">All</option>
                    <option value="verified" @selected($status === 'verified')>Verified</option>
                    <option value="rejected" @selected($status === 'rejected')>Rejected</option>
                </select>
            </div>
            <button class="btn btn-secondary" type="submit" style="margin-top: 23px;">Apply</button>
        </form>
    </section>

    <section class="grid two" style="margin-top: 12px;">
        <article class="panel">
            <h2 style="font-size: 1rem;">Patrol Logs</h2>
            <div style="overflow-x: auto; margin-top: 8px;">
                <table>
                    <thead>
                        <tr>
                            <th>Date & Time</th>
                            <th>Checkpoint</th>
                            <th>Result</th>
                            <th>Checklist</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($patrolLogs as $log)
                            <tr>
                                <td>{{ $log->scanned_at->format('M d, Y H:i:s') }}</td>
                                <td>{{ $log->checkpoint?->name ?? 'Invalid QR' }}</td>
                                <td><span class="tag {{ $log->status === 'verified' ? 'good' : 'bad' }}">{{ strtoupper($log->status) }}</span></td>
                                <td>
                                    @if ($log->status === 'verified')
                                        @if ($log->checklist_completed)
                                            <span class="tag good">DONE</span>
                                        @else
                                            <a href="{{ route('guard.checklists.edit', $log) }}" class="btn btn-secondary">Complete</a>
                                        @endif
                                    @else
                                        <span class="subtle">N/A</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="subtle">No patrol logs found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top: 10px;">{{ $patrolLogs->links() }}</div>
        </article>

        <article class="panel">
            <h2 style="font-size: 1rem;">Recent Incident Reports</h2>
            <div style="overflow-x: auto; margin-top: 8px;">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Title</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($incidents as $incident)
                            <tr>
                                <td>{{ $incident->created_at->format('M d, H:i') }}</td>
                                <td><a href="{{ route('guard.incidents.show', $incident) }}" style="color:#0f766e; font-weight:600;">{{ $incident->title }}</a></td>
                                <td><span class="tag {{ $incident->status === 'resolved' ? 'good' : ($incident->status === 'reviewed' ? 'warn' : 'bad') }}">{{ strtoupper($incident->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="subtle">No incidents submitted.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>
    </section>
@endsection

