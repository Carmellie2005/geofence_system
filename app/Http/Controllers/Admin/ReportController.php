<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Checkpoint;
use App\Models\IncidentReport;
use App\Models\PatrolLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        return $this->buildReportView($request, 'admin.reports.index');
    }

    public function print(Request $request): View
    {
        return $this->buildReportView($request, 'admin.reports.print');
    }

    private function buildReportView(Request $request, string $view): View
    {
        $filters = [
            'from_date' => $request->input('from_date'),
            'to_date' => $request->input('to_date'),
            'guard_id' => $request->input('guard_id'),
            'checkpoint_id' => $request->input('checkpoint_id'),
            'status' => $request->input('status'),
        ];

        $patrolLogsQuery = PatrolLog::query()
            ->with(['guardUser', 'checkpoint'])
            ->when($filters['from_date'], fn ($query, $value) => $query->whereDate('scanned_at', '>=', $value))
            ->when($filters['to_date'], fn ($query, $value) => $query->whereDate('scanned_at', '<=', $value))
            ->when($filters['guard_id'], fn ($query, $value) => $query->where('guard_id', $value))
            ->when($filters['checkpoint_id'], fn ($query, $value) => $query->where('checkpoint_id', $value))
            ->when($filters['status'], fn ($query, $value) => $query->where('status', $value))
            ->latest('scanned_at');

        $incidentQuery = IncidentReport::query()
            ->with(['guardUser', 'checkpoint'])
            ->when($filters['from_date'], fn ($query, $value) => $query->whereDate('created_at', '>=', $value))
            ->when($filters['to_date'], fn ($query, $value) => $query->whereDate('created_at', '<=', $value))
            ->when($filters['guard_id'], fn ($query, $value) => $query->where('guard_id', $value))
            ->when($filters['checkpoint_id'], fn ($query, $value) => $query->where('checkpoint_id', $value))
            ->latest();

        $patrolLogs = (clone $patrolLogsQuery)->limit(200)->get();
        $incidents = (clone $incidentQuery)->limit(200)->get();

        $guardPerformance = (clone $patrolLogsQuery)
            ->reorder()
            ->select('users.name as guard_name')
            ->selectRaw("SUM(CASE WHEN patrol_logs.status = 'verified' THEN 1 ELSE 0 END) as verified_count")
            ->selectRaw("SUM(CASE WHEN patrol_logs.status = 'rejected' THEN 1 ELSE 0 END) as rejected_count")
            ->join('users', 'patrol_logs.guard_id', '=', 'users.id')
            ->groupBy('users.name')
            ->orderByDesc('verified_count')
            ->get();

        $checkpointActivity = (clone $patrolLogsQuery)
            ->reorder()
            ->select('checkpoints.name as checkpoint_name')
            ->selectRaw('COUNT(patrol_logs.id) as scan_count')
            ->join('checkpoints', 'patrol_logs.checkpoint_id', '=', 'checkpoints.id')
            ->groupBy('checkpoints.name')
            ->orderByDesc('scan_count')
            ->get();

        $summary = [
            'totalScans' => $patrolLogs->count(),
            'verifiedScans' => $patrolLogs->where('status', 'verified')->count(),
            'rejectedScans' => $patrolLogs->where('status', 'rejected')->count(),
            'totalIncidents' => $incidents->count(),
            'resolvedIncidents' => $incidents->where('status', 'resolved')->count(),
        ];

        return view($view, [
            'filters' => $filters,
            'summary' => $summary,
            'patrolLogs' => $patrolLogs,
            'incidents' => $incidents,
            'guardPerformance' => $guardPerformance,
            'checkpointActivity' => $checkpointActivity,
            'guards' => User::query()->where('role', User::ROLE_GUARD)->orderBy('name')->get(),
            'checkpoints' => Checkpoint::query()->orderBy('name')->get(),
            'generatedAt' => now(),
        ]);
    }
}
