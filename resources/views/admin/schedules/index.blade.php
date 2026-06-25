@extends('layouts.app')

@section('title', 'Patrol Schedules | Campus Patrol Monitoring')

@section('content')
    <section class="panel">
        <h1 class="page-title">Patrol Schedule Management</h1>
        <p class="subtle">Create schedules, assign guards, and link multiple checkpoint routes for each patrol shift.</p>
    </section>

    <section class="grid two" style="margin-top: 12px;">
        <article class="panel">
            <h2 style="font-size: 1rem;">Create Patrol Schedule</h2>
            <p class="subtle" style="margin-top: 4px;">Patrol time is evening-only: <strong>18:00 to 23:59</strong>.</p>
            <form method="POST" action="{{ route('admin.schedules.store') }}" class="grid" style="margin-top: 8px;">
                @csrf
                <div>
                    <label class="field-label" for="title">Schedule Title</label>
                    <input class="input" id="title" name="title" value="{{ old('title') }}" required>
                </div>
                <div class="grid two">
                    <div>
                        <label class="field-label" for="patrol_date">Patrol Date</label>
                        <input class="input" id="patrol_date" type="date" name="patrol_date" value="{{ old('patrol_date', now()->toDateString()) }}" required>
                    </div>
                    <div>
                        <label class="field-label" for="guard_id">Assigned Guard</label>
                        <select class="input" id="guard_id" name="guard_id" required>
                            <option value="">Select guard</option>
                            @foreach ($guards as $guard)
                                <option value="{{ $guard->id }}" @selected((string) old('guard_id') === (string) $guard->id)>{{ $guard->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid two">
                    <div>
                        <label class="field-label" for="start_time">Start Time</label>
                        <input class="input" id="start_time" type="time" name="start_time" value="{{ old('start_time', '18:00') }}" min="18:00" max="23:59" required>
                    </div>
                    <div>
                        <label class="field-label" for="end_time">End Time</label>
                        <input class="input" id="end_time" type="time" name="end_time" value="{{ old('end_time', '19:00') }}" min="18:00" max="23:59" required>
                    </div>
                </div>
                <div>
                    <label class="field-label" for="status">Status</label>
                    <select class="input" id="status" name="status">
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(old('status', 'scheduled') === $status)>{{ strtoupper($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="field-label" for="checkpoint_ids">Assigned Checkpoints (select multiple)</label>
                    <select class="input" id="checkpoint_ids" name="checkpoint_ids[]" multiple size="8" required>
                        @foreach ($checkpoints as $checkpoint)
                            <option value="{{ $checkpoint->id }}" @selected(collect(old('checkpoint_ids', []))->contains($checkpoint->id))>
                                {{ $checkpoint->name }} ({{ $checkpoint->code }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="field-label" for="notes">Notes</label>
                    <textarea class="input" id="notes" name="notes" rows="3">{{ old('notes') }}</textarea>
                </div>
                <button class="btn" type="submit">Create Schedule</button>
            </form>
        </article>

        <article class="panel">
            <h2 style="font-size: 1rem;">Existing Schedules</h2>
            <form method="GET" class="actions" style="margin: 8px 0 10px;">
                <div>
                    <label class="field-label" for="date-filter">Date</label>
                    <input class="input" id="date-filter" type="date" name="date" value="{{ $filters['date'] }}">
                </div>
                <div>
                    <label class="field-label" for="guard-filter">Guard</label>
                    <select class="input" id="guard-filter" name="guard_id">
                        <option value="">All Guards</option>
                        @foreach ($guards as $guard)
                            <option value="{{ $guard->id }}" @selected((string) $filters['guard_id'] === (string) $guard->id)>{{ $guard->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-secondary" style="margin-top: 23px;" type="submit">Filter</button>
            </form>

            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>Schedule</th>
                            <th>Guard</th>
                            <th>Date/Time</th>
                            <th>Route</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($schedules as $schedule)
                            @php
                                $firstAssignment = $schedule->assignments->first();
                                $guard = $firstAssignment?->guardUser;
                                $checkpointIds = $schedule->assignments->pluck('checkpoint_id')->all();
                            @endphp
                            <tr>
                                <td>{{ $schedule->title }}</td>
                                <td>{{ $guard?->name ?? 'Unassigned' }}</td>
                                <td>{{ $schedule->patrol_date->format('M d, Y') }}<br>{{ $schedule->start_time ?: '--:--' }} to {{ $schedule->end_time ?: '--:--' }}</td>
                                <td>
                                    @foreach ($schedule->assignments as $assignment)
                                        <div class="subtle">#{{ $assignment->sequence_order }} {{ $assignment->checkpoint->name }}</div>
                                    @endforeach
                                </td>
                                <td><span class="tag {{ $schedule->status === 'completed' ? 'good' : ($schedule->status === 'cancelled' ? 'bad' : 'warn') }}">{{ strtoupper($schedule->status) }}</span></td>
                                <td>
                                    <details>
                                        <summary class="subtle" style="cursor: pointer;">Edit</summary>
                                        <form method="POST" action="{{ route('admin.schedules.update', $schedule) }}" class="grid" style="margin-top: 8px; min-width: 260px;">
                                            @csrf
                                            @method('PUT')
                                            <input class="input" name="title" value="{{ $schedule->title }}" required>
                                            <input class="input" type="date" name="patrol_date" value="{{ $schedule->patrol_date->toDateString() }}" required>
                                            <select class="input" name="guard_id" required>
                                                @foreach ($guards as $guardOption)
                                                    <option value="{{ $guardOption->id }}" @selected($guard?->id === $guardOption->id)>{{ $guardOption->name }}</option>
                                                @endforeach
                                            </select>
                                            <div class="grid two">
                                                <input class="input" type="time" name="start_time" value="{{ $schedule->start_time }}" min="18:00" max="23:59" required>
                                                <input class="input" type="time" name="end_time" value="{{ $schedule->end_time }}" min="18:00" max="23:59" required>
                                            </div>
                                            <select class="input" name="status" required>
                                                @foreach ($statuses as $statusOption)
                                                    <option value="{{ $statusOption }}" @selected($schedule->status === $statusOption)>{{ strtoupper($statusOption) }}</option>
                                                @endforeach
                                            </select>
                                            <select class="input" name="checkpoint_ids[]" multiple size="6" required>
                                                @foreach ($checkpoints as $checkpointOption)
                                                    <option value="{{ $checkpointOption->id }}" @selected(in_array($checkpointOption->id, $checkpointIds, true))>{{ $checkpointOption->name }}</option>
                                                @endforeach
                                            </select>
                                            <textarea class="input" name="notes" rows="2">{{ $schedule->notes }}</textarea>
                                            <div class="actions">
                                                <button class="btn" type="submit">Save</button>
                                            </div>
                                        </form>
                                        <form method="POST" action="{{ route('admin.schedules.destroy', $schedule) }}" onsubmit="return confirm('Delete this schedule?');" style="margin-top: 8px;">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-danger" type="submit">Delete</button>
                                        </form>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="subtle">No schedules found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top: 10px;">{{ $schedules->links() }}</div>
        </article>
    </section>
@endsection
