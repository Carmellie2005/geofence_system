<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Printable Report</title>
    <style>
        body { font-family: Arial, sans-serif; color: #111; margin: 24px; font-size: 13px; }
        h1, h2 { margin: 0 0 8px; }
        .meta { margin-bottom: 12px; }
        .cards { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 16px; }
        .card { border: 1px solid #ccc; border-radius: 8px; padding: 8px 10px; min-width: 150px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #f4f4f4; font-size: 11px; text-transform: uppercase; }
    </style>
</head>
<body>
    <h1>Campus Patrol Monitoring Report</h1>
    <div class="meta">
        Generated at: {{ $generatedAt->format('M d, Y H:i:s') }}<br>
        Filters:
        {{ $filters['from_date'] ?: 'Any start' }} to {{ $filters['to_date'] ?: 'Any end' }},
        Guard: {{ $guards->firstWhere('id', $filters['guard_id'])?->name ?? 'All' }},
        Checkpoint: {{ $checkpoints->firstWhere('id', $filters['checkpoint_id'])?->name ?? 'All' }},
        Status: {{ $filters['status'] ?: 'All' }}
    </div>

    <div class="cards">
        <div class="card"><strong>Total Scans:</strong> {{ $summary['totalScans'] }}</div>
        <div class="card"><strong>Verified:</strong> {{ $summary['verifiedScans'] }}</div>
        <div class="card"><strong>Rejected:</strong> {{ $summary['rejectedScans'] }}</div>
        <div class="card"><strong>Incidents:</strong> {{ $summary['totalIncidents'] }}</div>
        <div class="card"><strong>Resolved Incidents:</strong> {{ $summary['resolvedIncidents'] }}</div>
    </div>

    <h2>Guard Performance</h2>
    <table>
        <thead><tr><th>Guard</th><th>Verified</th><th>Rejected</th></tr></thead>
        <tbody>
            @forelse ($guardPerformance as $row)
                <tr><td>{{ $row->guard_name }}</td><td>{{ $row->verified_count }}</td><td>{{ $row->rejected_count }}</td></tr>
            @empty
                <tr><td colspan="3">No data</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Checkpoint Activity</h2>
    <table>
        <thead><tr><th>Checkpoint</th><th>Scans</th></tr></thead>
        <tbody>
            @forelse ($checkpointActivity as $row)
                <tr><td>{{ $row->checkpoint_name }}</td><td>{{ $row->scan_count }}</td></tr>
            @empty
                <tr><td colspan="2">No data</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Patrol Logs</h2>
    <table>
        <thead><tr><th>Time</th><th>Guard</th><th>Checkpoint</th><th>Status</th><th>Distance</th></tr></thead>
        <tbody>
            @forelse ($patrolLogs as $log)
                <tr>
                    <td>{{ $log->scanned_at->format('M d, Y H:i') }}</td>
                    <td>{{ $log->guardUser?->name ?? 'Unknown' }}</td>
                    <td>{{ $log->checkpoint?->name ?? 'Invalid QR' }}</td>
                    <td>{{ strtoupper($log->status) }}</td>
                    <td>{{ number_format($log->distance_meters, 2) }} m</td>
                </tr>
            @empty
                <tr><td colspan="5">No patrol logs in filter.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Incident Reports</h2>
    <table>
        <thead><tr><th>Date</th><th>Guard</th><th>Title</th><th>Category</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($incidents as $incident)
                <tr>
                    <td>{{ $incident->created_at->format('M d, Y H:i') }}</td>
                    <td>{{ $incident->guardUser?->name ?? 'Unknown' }}</td>
                    <td>{{ $incident->title }}</td>
                    <td>{{ $incident->category }}</td>
                    <td>{{ strtoupper($incident->status) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">No incidents in filter.</td></tr>
            @endforelse
        </tbody>
    </table>

    <script>window.print();</script>
</body>
</html>

