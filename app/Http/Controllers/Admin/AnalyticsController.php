<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IncidentReport;
use App\Models\PatrolLog;
use App\Services\AnalyticsAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $days = (int) $request->input('days', 14);
        $days = max(7, min($days, 90));
        $analyticsData = $this->buildAnalyticsData($days);

        return view('admin.analytics.index', $analyticsData + [
            'openAiConfigured' => (string) config('services.openai.api_key') !== '',
        ]);
    }

    public function insights(Request $request, AnalyticsAiService $analyticsAiService): JsonResponse
    {
        $days = (int) $request->input('days', 14);
        $days = max(7, min($days, 90));
        $analyticsData = $this->buildAnalyticsData($days);
        $insightResult = $analyticsAiService->generateInsights($analyticsData);

        return response()->json($insightResult);
    }

    private function buildAnalyticsData(int $days): array
    {
        $startDate = Carbon::today()->subDays($days - 1);

        $incidentCategories = IncidentReport::query()
            ->select('category', DB::raw('COUNT(*) as total'))
            ->whereDate('created_at', '>=', $startDate)
            ->groupBy('category')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($row) => ['category' => $row->category, 'total' => (int) $row->total])
            ->values()
            ->all();

        $topCheckpoints = IncidentReport::query()
            ->select('checkpoints.name as checkpoint_name', DB::raw('COUNT(incident_reports.id) as total'))
            ->join('checkpoints', 'incident_reports.checkpoint_id', '=', 'checkpoints.id')
            ->whereDate('incident_reports.created_at', '>=', $startDate)
            ->groupBy('checkpoints.name')
            ->orderByDesc('total')
            ->limit(8)
            ->get()
            ->map(fn ($row) => ['checkpoint_name' => $row->checkpoint_name, 'total' => (int) $row->total])
            ->values()
            ->all();

        $incidentsOverTime = IncidentReport::query()
            ->selectRaw('DATE(created_at) as report_date, COUNT(*) as total')
            ->whereDate('created_at', '>=', $startDate)
            ->groupBy('report_date')
            ->orderBy('report_date')
            ->get()
            ->map(fn ($row) => ['report_date' => $row->report_date, 'total' => (int) $row->total])
            ->values()
            ->all();

        $patrolCompletionRows = PatrolLog::query()
            ->selectRaw('DATE(scanned_at) as patrol_date')
            ->selectRaw("SUM(CASE WHEN status = 'verified' THEN 1 ELSE 0 END) as verified_count")
            ->selectRaw("SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count")
            ->whereDate('scanned_at', '>=', $startDate)
            ->groupBy('patrol_date')
            ->orderBy('patrol_date')
            ->get();

        $completionRate = $patrolCompletionRows->map(function ($row): array {
            $total = (int) $row->verified_count + (int) $row->rejected_count;
            $rate = $total > 0 ? round(((int) $row->verified_count / $total) * 100, 1) : 0;

            return [
                'patrol_date' => $row->patrol_date,
                'rate' => $rate,
            ];
        })->values()->all();

        $summary = [
            'totalIncidents' => IncidentReport::query()->whereDate('created_at', '>=', $startDate)->count(),
            'resolvedIncidents' => IncidentReport::query()
                ->whereDate('created_at', '>=', $startDate)
                ->where('status', 'resolved')
                ->count(),
            'totalScans' => PatrolLog::query()->whereDate('scanned_at', '>=', $startDate)->count(),
            'verifiedScans' => PatrolLog::query()
                ->whereDate('scanned_at', '>=', $startDate)
                ->where('status', 'verified')
                ->count(),
        ];

        return [
            'days' => $days,
            'summary' => $summary,
            'incidentCategories' => $incidentCategories,
            'topCheckpoints' => $topCheckpoints,
            'incidentsOverTime' => $incidentsOverTime,
            'completionRate' => $completionRate,
        ];
    }
}
