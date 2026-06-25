<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Checkpoint;
use App\Models\IncidentReport;
use App\Models\PatrolSchedule;
use App\Models\PatrolScheduleAssignment;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $today = now()->toDateString();

        $summary = [
            'totalCheckpoints' => Checkpoint::query()->count(),
            'activeCheckpoints' => Checkpoint::query()->where('is_active', true)->count(),
            'schedulesToday' => PatrolSchedule::query()
                ->whereDate('patrol_date', $today)
                ->count(),
            'pendingAssignmentsToday' => PatrolScheduleAssignment::query()
                ->where('status', 'pending')
                ->whereHas('patrolSchedule', fn ($query) => $query->whereDate('patrol_date', $today))
                ->count(),
            'totalIncidents' => IncidentReport::query()->count(),
        ];

        return view('admin.settings.index', [
            'summary' => $summary,
        ]);
    }
}

