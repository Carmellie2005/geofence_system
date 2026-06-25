@extends('layouts.app')

@section('title', 'Settings | Campus Patrol Monitor')

@section('content')
    <section class="panel">
        <h1 class="page-title">Supervisor Settings</h1>
        <p class="subtle">Central place for checkpoint settings, schedule setup, and monitoring tools.</p>
    </section>

    <section class="grid three" style="margin-top: 12px;">
        <article class="panel">
            <div class="subtle">Total Checkpoints</div>
            <h3 style="font-size: 1.45rem; margin: 6px 0 0;">{{ $summary['totalCheckpoints'] }}</h3>
        </article>
        <article class="panel">
            <div class="subtle">Active Checkpoints</div>
            <h3 style="font-size: 1.45rem; margin: 6px 0 0; color: #166534;">{{ $summary['activeCheckpoints'] }}</h3>
        </article>
        <article class="panel">
            <div class="subtle">Schedules Today</div>
            <h3 style="font-size: 1.45rem; margin: 6px 0 0;">{{ $summary['schedulesToday'] }}</h3>
        </article>
        <article class="panel">
            <div class="subtle">Pending Assignments Today</div>
            <h3 style="font-size: 1.45rem; margin: 6px 0 0; color: #92400e;">{{ $summary['pendingAssignmentsToday'] }}</h3>
        </article>
        <article class="panel">
            <div class="subtle">Total Incident Reports</div>
            <h3 style="font-size: 1.45rem; margin: 6px 0 0; color: #991b1b;">{{ $summary['totalIncidents'] }}</h3>
        </article>
    </section>

    <section class="grid two" style="margin-top: 12px;">
        <article class="panel">
            <h2 style="font-size: 1rem; margin-bottom: 8px;">Checkpoint Settings</h2>
            <p class="subtle">Manage checkpoint locations, map buildings, and zone boundaries from one place.</p>
            <div class="actions" style="margin-top: 10px;">
                <a href="{{ route('admin.checkpoints.index') }}" class="btn">Manage Checkpoints</a>
                <a href="{{ route('admin.checkpoints.create') }}" class="btn btn-secondary">Add Checkpoint</a>
                <a href="{{ route('admin.checkpoints.index') }}" class="btn btn-secondary">Manage Geofence</a>
                <a href="{{ route('admin.checkpoints.index', ['locate' => 1]) }}" class="btn btn-secondary">Locate Me</a>
            </div>
        </article>

        <article class="panel">
            <h2 style="font-size: 1rem; margin-bottom: 8px;">Patrol Scheduling</h2>
            <p class="subtle">Create patrol plans, assign checkpoints per guard, and update patrol windows.</p>
            <div class="actions" style="margin-top: 10px;">
                <a href="{{ route('admin.schedules.index') }}" class="btn">Manage Schedules</a>
                <a href="{{ route('admin.logs.index') }}" class="btn btn-secondary">Open Patrol Logs</a>
            </div>
        </article>
    </section>

    <section class="grid three" style="margin-top: 12px;">
        <article class="panel">
            <h3 style="font-size: 0.95rem; margin-bottom: 6px;">Guard Management</h3>
            <p class="subtle">Create guard accounts and update face enrollment records.</p>
            <div class="actions" style="margin-top: 10px;">
                <a href="{{ route('admin.guards.index') }}" class="btn btn-secondary">Open Guard Accounts</a>
            </div>
        </article>

        <article class="panel">
            <h3 style="font-size: 0.95rem; margin-bottom: 6px;">Incident Monitoring</h3>
            <p class="subtle">Track pending incidents and update review/resolution status.</p>
            <div class="actions" style="margin-top: 10px;">
                <a href="{{ route('admin.incidents.index') }}" class="btn btn-secondary">Open Incidents</a>
            </div>
        </article>

        <article class="panel">
            <h3 style="font-size: 0.95rem; margin-bottom: 6px;">Analytics &amp; Reports</h3>
            <p class="subtle">View patrol trends and export filtered reports for documentation.</p>
            <div class="actions" style="margin-top: 10px;">
                <a href="{{ route('admin.analytics.index') }}" class="btn btn-secondary">Analytics</a>
                <a href="{{ route('admin.reports.index') }}" class="btn btn-secondary">Reports</a>
            </div>
        </article>
    </section>
@endsection
