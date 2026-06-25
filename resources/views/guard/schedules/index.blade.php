@extends('layouts.app')

@section('title', 'My Schedules | Campus Patrol Monitoring')

@section('content')
    <section class="panel">
        <h1 class="page-title">Assigned Patrol Schedule</h1>
        <p class="subtle">View checkpoints assigned to your patrol shift for a selected date. Evening patrol window is <strong>18:00 to 23:59</strong>.</p>
    </section>

    <section class="panel" style="margin-top: 12px;">
        <form class="actions" method="GET">
            <div>
                <label class="field-label" for="date">Patrol Date</label>
                <input class="input" id="date" type="date" name="date" value="{{ $selectedDate }}">
            </div>
            <button class="btn btn-secondary" type="submit" style="margin-top: 23px;">Load</button>
            <a class="btn" href="{{ route('guard.scan') }}" style="margin-top: 23px;">Open Scanner</a>
        </form>
    </section>

    <section class="panel" style="margin-top: 12px;">
        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Schedule</th>
                        <th>Checkpoint</th>
                        <th>Window</th>
                        <th>Geofence</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($assignments as $assignment)
                        <tr>
                            <td>#{{ $assignment->sequence_order }}</td>
                            <td>
                                <strong>{{ $assignment->patrolSchedule->title }}</strong>
                                <div class="subtle">{{ $assignment->patrolSchedule->patrol_date->format('M d, Y') }}</div>
                            </td>
                            <td>
                                {{ $assignment->checkpoint->name }}
                                <div class="subtle"><code>{{ $assignment->checkpoint->code }}</code></div>
                            </td>
                            <td>{{ $assignment->window_start ?: '--:--' }} to {{ $assignment->window_end ?: '--:--' }}</td>
                            <td>Polygon Area</td>
                            <td><span class="tag {{ $assignment->status === 'completed' ? 'good' : 'warn' }}">{{ strtoupper($assignment->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="subtle">No schedule assigned for this date.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
