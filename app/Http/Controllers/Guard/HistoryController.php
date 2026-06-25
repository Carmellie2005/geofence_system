<?php

namespace App\Http\Controllers\Guard;

use App\Http\Controllers\Controller;
use App\Models\IncidentReport;
use App\Models\PatrolLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function index(Request $request): View
    {
        $guardId = $request->user()->id;
        $status = $request->input('status');

        $patrolLogs = PatrolLog::query()
            ->with(['checkpoint', 'patrolSchedule'])
            ->where('guard_id', $guardId)
            ->when($status, fn ($query, $value) => $query->where('status', $value))
            ->latest('scanned_at')
            ->paginate(12)
            ->withQueryString();

        $incidents = IncidentReport::query()
            ->with('checkpoint')
            ->where('guard_id', $guardId)
            ->latest()
            ->limit(6)
            ->get();

        return view('guard.history.index', [
            'patrolLogs' => $patrolLogs,
            'incidents' => $incidents,
            'status' => $status,
        ]);
    }
}
