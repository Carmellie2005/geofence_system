@extends('layouts.app')

@section('title', 'Incident Management | Campus Patrol Monitoring')

@section('content')
    <section class="panel">
        <h1 class="page-title">Incident Management</h1>
        <p class="subtle">Review, filter, and resolve incident reports submitted by guards.</p>
    </section>

    <section class="panel" style="margin-top: 12px;">
        <form method="GET" class="grid three">
            <div>
                <label class="field-label" for="status">Status</label>
                <select class="input" id="status" name="status">
                    <option value="">All</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status }}" @selected($filters['status'] === $status)>{{ strtoupper($status) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="field-label" for="category">Category</label>
                <select class="input" id="category" name="category">
                    <option value="">All Categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected($filters['category'] === $category)>{{ $category }}</option>
                    @endforeach
                </select>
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
                <label class="field-label" for="from_date">From Date</label>
                <input class="input" id="from_date" type="date" name="from_date" value="{{ $filters['from_date'] }}">
            </div>
            <div>
                <label class="field-label" for="to_date">To Date</label>
                <input class="input" id="to_date" type="date" name="to_date" value="{{ $filters['to_date'] }}">
            </div>
            <div class="actions" style="align-items: end;">
                <button class="btn btn-secondary" type="submit">Apply Filters</button>
            </div>
        </form>
    </section>

    <section class="panel" style="margin-top: 12px;">
        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Reported</th>
                        <th>Guard</th>
                        <th>Category</th>
                        <th>Title</th>
                        <th>Checkpoint</th>
                        <th>Status</th>
                        <th>Severity</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($incidents as $incident)
                        <tr>
                            <td>{{ $incident->created_at->format('M d, Y H:i') }}</td>
                            <td>{{ $incident->guardUser?->name ?? 'Unknown' }}</td>
                            <td>{{ $incident->category }}</td>
                            <td>{{ $incident->title }}</td>
                            <td>{{ $incident->checkpoint?->name ?? 'N/A' }}</td>
                            <td><span class="tag {{ $incident->status === 'resolved' ? 'good' : ($incident->status === 'reviewed' ? 'warn' : 'bad') }}">{{ strtoupper($incident->status) }}</span></td>
                            <td>{{ strtoupper($incident->severity) }}</td>
                            <td><a class="btn btn-secondary" href="{{ route('admin.incidents.show', $incident) }}">Review</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="subtle">No incidents found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top: 10px;">{{ $incidents->links() }}</div>
    </section>
@endsection

