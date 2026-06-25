@extends('layouts.app')

@section('title', 'Guard Dashboard | Campus Patrol Monitoring')

@section('content')
    <section class="panel">
        <h1 class="page-title">Welcome, {{ auth()->user()->name }}</h1>
        <p class="subtle">Ready for patrol. Follow the guided flow to complete tonight's checkpoint verification.</p>

        <div class="actions" style="margin-top: 12px;">
            <a href="{{ route('guard.scan') }}" class="btn">Start Patrol</a>
            <a href="{{ route('guard.incidents.create') }}" class="btn btn-secondary">Report Incident</a>
            <a href="{{ route('guard.schedules.index') }}" class="btn btn-secondary">My Schedule</a>
            <a href="{{ route('guard.history') }}" class="btn btn-secondary">My History</a>
        </div>
    </section>

    <section class="grid three" style="margin-top: 12px;">
        <article class="panel">
            <div class="subtle">Assigned Checkpoints</div>
            <h3 style="font-size: 1.42rem; margin: 6px 0 0;">{{ $todayAssignments->count() }}</h3>
        </article>
        <article class="panel">
            <div class="subtle">Scans Submitted Today</div>
            <h3 style="font-size: 1.42rem; margin: 6px 0 0;">{{ $todayPatrolCount }}</h3>
        </article>
        <article class="panel">
            <div class="subtle">Verified Today</div>
            <h3 style="font-size: 1.42rem; margin: 6px 0 0; color: #166534;">{{ $verifiedLogCount }}</h3>
        </article>
        <article class="panel">
            <div class="subtle">Pending Checkpoints</div>
            <h3 style="font-size: 1.42rem; margin: 6px 0 0; color: #92400e;">{{ $pendingAssignments }}</h3>
        </article>
    </section>

    <section class="grid two" style="margin-top: 12px;">
        <article class="panel">
            <h2 style="font-size: 1rem; margin-bottom: 8px;">Tonight's Patrol Route</h2>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Checkpoint</th>
                            <th>Time Window</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($todayAssignments as $assignment)
                            <tr>
                                <td>#{{ $assignment->sequence_order }}</td>
                                <td>{{ $assignment->checkpoint->name }}</td>
                                <td>{{ $assignment->window_start ?: '--:--' }} to {{ $assignment->window_end ?: '--:--' }}</td>
                                <td>
                                    <span class="tag {{ $assignment->status === 'completed' ? 'good' : 'warn' }}">
                                        {{ strtoupper($assignment->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="subtle">No assigned checkpoints for today.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>

        <article class="panel">
            <h2 style="font-size: 1rem; margin-bottom: 8px;">Recent Patrol Activity</h2>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Checkpoint</th>
                            <th>Result</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentPatrolLogs as $log)
                            <tr>
                                <td>{{ $log->scanned_at->format('H:i:s') }}</td>
                                <td>{{ $log->checkpoint?->name ?? 'Invalid QR' }}</td>
                                <td><span class="tag {{ $log->status === 'verified' ? 'good' : 'bad' }}">{{ strtoupper($log->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="subtle">No patrol scans yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </article>
    </section>

    <section class="panel" style="margin-top: 12px;">
        <h2 style="font-size: 1rem; margin-bottom: 8px;">Recent Incidents</h2>
        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Created</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentIncidents as $incident)
                        <tr>
                            <td>{{ $incident->created_at->format('M d, H:i') }}</td>
                            <td>
                                <a href="{{ route('guard.incidents.show', $incident) }}" style="color:#0f766e; font-weight:600;">
                                    {{ $incident->title }}
                                </a>
                            </td>
                            <td>{{ $incident->category }}</td>
                            <td>
                                <span class="tag {{ $incident->status === 'resolved' ? 'good' : ($incident->status === 'reviewed' ? 'warn' : 'bad') }}">
                                    {{ strtoupper($incident->status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="subtle">No incident reports submitted yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

