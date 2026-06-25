<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Checkpoint;
use App\Models\PatrolLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatrolLogController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->input('status');
        $guardId = $request->input('guard_id');
        $checkpointId = $request->input('checkpoint_id');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $logs = PatrolLog::query()
            ->with(['guardUser', 'checkpoint', 'patrolSchedule'])
            ->when(in_array($status, ['verified', 'rejected'], true), fn ($query) => $query->where('status', $status))
            ->when($guardId, fn ($query) => $query->where('guard_id', $guardId))
            ->when($checkpointId, fn ($query) => $query->where('checkpoint_id', $checkpointId))
            ->when($fromDate, fn ($query) => $query->whereDate('scanned_at', '>=', $fromDate))
            ->when($toDate, fn ($query) => $query->whereDate('scanned_at', '<=', $toDate))
            ->latest('scanned_at')
            ->paginate(20)
            ->withQueryString();

        $guards = User::query()
            ->where('role', User::ROLE_GUARD)
            ->orderBy('name')
            ->get();

        $checkpoints = Checkpoint::query()
            ->orderBy('name')
            ->get();

        return view('admin.logs.index', [
            'logs' => $logs,
            'guards' => $guards,
            'checkpoints' => $checkpoints,
            'filters' => [
                'status' => $status,
                'guard_id' => $guardId,
                'checkpoint_id' => $checkpointId,
                'from_date' => $fromDate,
                'to_date' => $toDate,
            ],
        ]);
    }
}
