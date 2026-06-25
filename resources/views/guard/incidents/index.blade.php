@extends('layouts.app')

@section('title', 'My Incidents | Campus Patrol Monitoring')

@section('content')
    <section class="panel">
        <div class="actions" style="justify-content: space-between;">
            <div>
                <h1 class="page-title">My Incident Reports</h1>
                <p class="subtle">Track submitted incidents and supervisor review status.</p>
            </div>
            <a href="{{ route('guard.incidents.create') }}" class="btn">New Incident Report</a>
        </div>
    </section>

    <section class="panel" style="margin-top: 12px;">
        <div style="overflow-x: auto;">
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Severity</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($incidents as $incident)
                        <tr>
                            <td>{{ $incident->created_at->format('M d, Y H:i') }}</td>
                            <td>{{ $incident->title }}</td>
                            <td>{{ $incident->category }}</td>
                            <td>{{ strtoupper($incident->severity) }}</td>
                            <td><span class="tag {{ $incident->status === 'resolved' ? 'good' : ($incident->status === 'reviewed' ? 'warn' : 'bad') }}">{{ strtoupper($incident->status) }}</span></td>
                            <td><a href="{{ route('guard.incidents.show', $incident) }}" class="btn btn-secondary">View</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="subtle">No incidents submitted yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div style="margin-top: 10px;">{{ $incidents->links() }}</div>
    </section>
@endsection

