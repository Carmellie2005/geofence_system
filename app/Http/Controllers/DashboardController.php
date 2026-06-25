<?php

namespace App\Http\Controllers;

use App\Models\Checkpoint;
use App\Models\IncidentReport;
use App\Models\PatrolLog;
use App\Models\PatrolScheduleAssignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View|RedirectResponse
    {
        $user = auth()->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->isGuard()) {
            $todayAssignments = PatrolScheduleAssignment::query()
                ->with(['checkpoint', 'patrolSchedule'])
                ->where('guard_id', $user->id)
                ->whereHas('patrolSchedule', fn ($query) => $query->whereDate('patrol_date', Carbon::today()))
                ->orderBy('sequence_order')
                ->get();

            $todayPatrolCount = PatrolLog::query()
                ->where('guard_id', $user->id)
                ->whereDate('scanned_at', Carbon::today())
                ->count();

            $verifiedLogCount = PatrolLog::query()
                ->where('guard_id', $user->id)
                ->whereDate('scanned_at', Carbon::today())
                ->where('status', 'verified')
                ->count();

            $pendingAssignments = $todayAssignments->where('status', 'pending')->count();

            $recentPatrolLogs = PatrolLog::query()
                ->with('checkpoint')
                ->where('guard_id', $user->id)
                ->latest('scanned_at')
                ->limit(6)
                ->get();

            $recentIncidents = IncidentReport::query()
                ->with('checkpoint')
                ->where('guard_id', $user->id)
                ->latest()
                ->limit(5)
                ->get();

            $guardMapCheckpoints = $todayAssignments
                ->pluck('checkpoint')
                ->filter()
                ->unique('id')
                ->values()
                ->map(function (Checkpoint $checkpoint) use ($todayAssignments): array {
                    $assignment = $todayAssignments->firstWhere('checkpoint_id', $checkpoint->id);
                    $iconMeta = $checkpoint->iconMeta();

                    return [
                        'id' => $checkpoint->id,
                        'name' => $checkpoint->name,
                        'code' => $checkpoint->code,
                        'building_type_label' => $checkpoint->buildingTypeLabel(),
                        'map_icon' => $iconMeta['key'],
                        'map_icon_color' => $iconMeta['color'],
                        'latitude' => (float) $checkpoint->latitude,
                        'longitude' => (float) $checkpoint->longitude,
                        'is_active' => (bool) $checkpoint->is_active,
                        'assignment_status' => $assignment?->status ?? 'pending',
                        'window_start' => $assignment?->window_start,
                        'window_end' => $assignment?->window_end,
                    ];
                })
                ->values();

            $guardRecentMapScans = PatrolLog::query()
                ->with('checkpoint:id,name')
                ->where('guard_id', $user->id)
                ->whereNotNull('guard_latitude')
                ->whereNotNull('guard_longitude')
                ->latest('scanned_at')
                ->limit(20)
                ->get()
                ->map(function (PatrolLog $log): array {
                    return [
                        'id' => $log->id,
                        'checkpoint_name' => $log->checkpoint?->name ?? 'Unknown checkpoint',
                        'guard_latitude' => (float) $log->guard_latitude,
                        'guard_longitude' => (float) $log->guard_longitude,
                        'status' => (string) $log->status,
                        'distance_meters' => (float) ($log->distance_meters ?? 0),
                        'scanned_at' => optional($log->scanned_at)->format('M d, Y H:i:s'),
                    ];
                })
                ->values();

            return view('guard.dashboard', [
                'todayAssignments' => $todayAssignments,
                'todayPatrolCount' => $todayPatrolCount,
                'verifiedLogCount' => $verifiedLogCount,
                'pendingAssignments' => $pendingAssignments,
                'recentPatrolLogs' => $recentPatrolLogs,
                'recentIncidents' => $recentIncidents,
                'guardMapCheckpoints' => $guardMapCheckpoints,
                'guardRecentMapScans' => $guardRecentMapScans,
            ]);
        }

        $today = Carbon::today();

        $summary = [
            'guards' => User::query()->where('role', User::ROLE_GUARD)->count(),
            'checkpoints' => Checkpoint::query()->count(),
            'todayAssignments' => PatrolScheduleAssignment::query()
                ->whereHas('patrolSchedule', fn ($query) => $query->whereDate('patrol_date', $today))
                ->count(),
            'todayVerifiedScans' => PatrolLog::query()
                ->whereDate('scanned_at', $today)
                ->where('status', 'verified')
                ->count(),
            'todayRejectedScans' => PatrolLog::query()
                ->whereDate('scanned_at', $today)
                ->where('status', 'rejected')
                ->count(),
            'totalIncidentReports' => IncidentReport::query()->count(),
        ];

        $recentLogs = PatrolLog::query()
            ->with(['guardUser', 'checkpoint'])
            ->latest('scanned_at')
            ->limit(8)
            ->get();

        $recentIncidents = IncidentReport::query()
            ->with(['guardUser', 'checkpoint', 'images'])
            ->latest()
            ->limit(6)
            ->get();

        $incidentCategoryBreakdown = IncidentReport::query()
            ->select('category', DB::raw('COUNT(*) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $checkpointMapData = Checkpoint::query()
            ->withCount([
                'patrolLogs as verified_logs_count' => fn ($query) => $query->where('status', 'verified'),
                'patrolLogs as rejected_logs_count' => fn ($query) => $query->where('status', 'rejected'),
                'incidentReports as incidents_count',
            ])
            ->orderBy('name')
            ->get()
            ->map(function (Checkpoint $checkpoint): array {
                $iconMeta = $checkpoint->iconMeta();
                return [
                    'id' => $checkpoint->id,
                    'name' => $checkpoint->name,
                    'code' => $checkpoint->code,
                    'building_type' => $checkpoint->building_type ?: Checkpoint::BUILDING_TYPE_BUILDING,
                    'building_type_label' => $checkpoint->buildingTypeLabel(),
                    'map_icon' => $iconMeta['key'],
                    'map_icon_label' => $iconMeta['label'],
                    'map_icon_badge' => $iconMeta['badge'],
                    'map_icon_color' => $iconMeta['color'],
                    'latitude' => (float) $checkpoint->latitude,
                    'longitude' => (float) $checkpoint->longitude,
                    'geofence_type' => $checkpoint->hasEnabledGeofence()
                        ? ($checkpoint->usesPolygonGeofence() ? 'polygon' : 'circle')
                        : 'disabled',
                    'geofence_polygon' => is_array($checkpoint->geofence_polygon) ? $checkpoint->geofence_polygon : [],
                    'is_active' => (bool) $checkpoint->is_active,
                    'verified_logs_count' => (int) ($checkpoint->verified_logs_count ?? 0),
                    'rejected_logs_count' => (int) ($checkpoint->rejected_logs_count ?? 0),
                    'incidents_count' => (int) ($checkpoint->incidents_count ?? 0),
                ];
            })
            ->values();

        $recentMapScans = PatrolLog::query()
            ->with(['guardUser:id,name', 'checkpoint:id,name'])
            ->whereNotNull('guard_latitude')
            ->whereNotNull('guard_longitude')
            ->latest('scanned_at')
            ->limit(20)
            ->get()
            ->map(function (PatrolLog $log): array {
                return [
                    'id' => $log->id,
                    'guard_name' => $log->guardUser?->name ?? 'Unknown Guard',
                    'checkpoint_name' => $log->checkpoint?->name ?? 'Unknown Checkpoint',
                    'guard_latitude' => (float) $log->guard_latitude,
                    'guard_longitude' => (float) $log->guard_longitude,
                    'distance_meters' => (float) ($log->distance_meters ?? 0),
                    'status' => $log->status,
                    'scanned_at' => optional($log->scanned_at)->format('M d, Y H:i:s'),
                ];
            })
            ->values();

        return view('admin.dashboard', [
            'summary' => $summary,
            'recentLogs' => $recentLogs,
            'recentIncidents' => $recentIncidents,
            'incidentCategoryBreakdown' => $incidentCategoryBreakdown,
            'checkpointMapData' => $checkpointMapData,
            'recentMapScans' => $recentMapScans,
        ]);
    }
}
