@extends('layouts.app')

@section('title', 'Assignments | Campus Patrol Monitor')

@section('content')
    <section class="panel">
        <h1 class="page-title">Patrol Assignment Scheduler</h1>
        <p class="subtle">Assign guards to checkpoints with date and optional shift windows.</p>
    </section>

    <section class="grid two" style="margin-top: 14px;">
        <article class="panel">
            <h2 style="font-size: 1.05rem; margin-bottom: 12px;">Create Assignment</h2>
            <form method="POST" action="{{ route('admin.assignments.store') }}" class="grid">
                @csrf
                <div>
                    <label class="field-label" for="guard_id">Guard</label>
                    <select class="input" id="guard_id" name="guard_id" required>
                        <option value="">Select guard</option>
                        @foreach ($guards as $guard)
                            <option value="{{ $guard->id }}" @selected(old('guard_id') == $guard->id)>{{ $guard->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="field-label" for="checkpoint_id">Checkpoint</label>
                    <select class="input" id="checkpoint_id" name="checkpoint_id" required>
                        <option value="">Select checkpoint</option>
                        @foreach ($checkpoints as $checkpoint)
                            <option value="{{ $checkpoint->id }}" @selected(old('checkpoint_id') == $checkpoint->id)>{{ $checkpoint->name }} ({{ $checkpoint->code }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid two">
                    <div>
                        <label class="field-label" for="assignment_date">Date</label>
                        <input class="input" id="assignment_date" type="date" name="assignment_date" value="{{ old('assignment_date', $selectedDate) }}" required>
                    </div>
                    <div>
                        <label class="field-label" for="shift_label">Shift Label</label>
                        <input class="input" id="shift_label" name="shift_label" value="{{ old('shift_label', 'Regular Shift') }}" required>
                    </div>
                </div>

                <div class="grid two">
                    <div>
                        <label class="field-label" for="window_start">Window Start</label>
                        <input class="input" id="window_start" type="time" name="window_start" value="{{ old('window_start') }}">
                    </div>
                    <div>
                        <label class="field-label" for="window_end">Window End</label>
                        <input class="input" id="window_end" type="time" name="window_end" value="{{ old('window_end') }}">
                    </div>
                </div>

                <div>
                    <label class="field-label" for="notes">Notes</label>
                    <textarea class="input" id="notes" name="notes" rows="3">{{ old('notes') }}</textarea>
                </div>

                <button class="btn" type="submit">Save Assignment</button>
            </form>
        </article>

        <article class="panel">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
                <h2 style="font-size: 1.05rem; margin: 0;">Assignments for {{ \Illuminate\Support\Carbon::parse($selectedDate)->format('M d, Y') }}</h2>
                <form method="GET" style="display: inline-flex; gap: 8px; align-items: center;">
                    <input class="input" type="date" name="date" value="{{ $selectedDate }}">
                    <button class="btn btn-secondary" type="submit">Load</button>
                </form>
            </div>

            <div style="overflow-x: auto; margin-top: 10px;">
                <table>
                    <thead>
                        <tr>
                            <th>Guard</th>
                            <th>Checkpoint</th>
                            <th>Shift</th>
                            <th>Window</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($assignments as $assignment)
                            <tr>
                                <td>{{ $assignment->guardUser->name }}</td>
                                <td>{{ $assignment->checkpoint->name }}</td>
                                <td>{{ $assignment->shift_label }}</td>
                                <td>{{ $assignment->window_start ?: '--:--' }} to {{ $assignment->window_end ?: '--:--' }}</td>
                                <td>
                                    <form action="{{ route('admin.assignments.destroy', $assignment) }}" method="POST" onsubmit="return confirm('Remove this assignment?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger" type="submit">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="subtle">No assignments for this date.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="pagination">{{ $assignments->links() }}</div>
        </article>
    </section>
@endsection
