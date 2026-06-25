<?php

namespace App\Http\Controllers\Guard;

use App\Http\Controllers\Controller;
use App\Models\Checkpoint;
use App\Models\IncidentImage;
use App\Models\IncidentReport;
use App\Models\PatrolLog;
use App\Models\User;
use App\Notifications\SystemEventNotification;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IncidentController extends Controller
{
    public const CATEGORIES = [
        'Suspicious Activity',
        'Unauthorized Access',
        'Property Damage',
        'Medical Emergency',
        'Fire Hazard',
        'Safety Hazard',
        'Theft',
        'Other',
    ];

    public function index(Request $request): View
    {
        $incidents = IncidentReport::query()
            ->with(['checkpoint', 'images'])
            ->where('guard_id', $request->user()->id)
            ->latest()
            ->paginate(12);

        return view('guard.incidents.index', [
            'incidents' => $incidents,
        ]);
    }

    public function create(Request $request): View
    {
        $guard = $request->user();

        $checkpoints = Checkpoint::query()
            ->whereHas('patrolScheduleAssignments', fn ($query) => $query->where('guard_id', $guard->id))
            ->orWhereHas('patrolAssignments', fn ($query) => $query->where('guard_id', $guard->id))
            ->distinct()
            ->orderBy('name')
            ->get();

        $recentPatrolLogs = PatrolLog::query()
            ->with('checkpoint')
            ->where('guard_id', $guard->id)
            ->where('status', 'verified')
            ->latest('scanned_at')
            ->limit(20)
            ->get();

        return view('guard.incidents.create', [
            'categories' => self::CATEGORIES,
            'checkpoints' => $checkpoints,
            'recentPatrolLogs' => $recentPatrolLogs,
            'severities' => ['low', 'medium', 'high', 'critical'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'description' => ['required', 'string', 'max:4000'],
            'checkpoint_id' => ['nullable', 'exists:checkpoints,id'],
            'patrol_log_id' => ['nullable', 'exists:patrol_logs,id'],
            'severity' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'occurred_at' => ['required', 'date'],
            'images' => ['nullable', 'array', 'max:4'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $guard = $request->user();

        if (! empty($validated['patrol_log_id'])) {
            $log = PatrolLog::query()
                ->where('guard_id', $guard->id)
                ->where('id', $validated['patrol_log_id'])
                ->first();

            if (! $log) {
                return back()->withInput()->withErrors([
                    'patrol_log_id' => 'Selected patrol log is not accessible.',
                ]);
            }
        }

        $incident = DB::transaction(function () use ($validated, $guard, $request) {
            $incident = IncidentReport::create([
                'guard_id' => $guard->id,
                'checkpoint_id' => $validated['checkpoint_id'] ?? null,
                'patrol_log_id' => $validated['patrol_log_id'] ?? null,
                'title' => $validated['title'],
                'category' => $validated['category'],
                'description' => $validated['description'],
                'severity' => $validated['severity'],
                'status' => 'pending',
                'occurred_at' => $validated['occurred_at'],
            ]);

            foreach ($request->file('images', []) as $uploadedImage) {
                $storedPath = $uploadedImage->store('incidents', 'public');

                IncidentImage::create([
                    'incident_report_id' => $incident->id,
                    'path' => $storedPath,
                    'original_name' => $uploadedImage->getClientOriginalName(),
                    'mime_type' => $uploadedImage->getMimeType(),
                    'size' => $uploadedImage->getSize(),
                ]);
            }

            return $incident;
        });

        $admins = User::query()
            ->where('role', User::ROLE_ADMIN)
            ->get();

        foreach ($admins as $admin) {
            $admin->notify(new SystemEventNotification(
                title: 'New Incident Report Submitted',
                message: sprintf(
                    '%s submitted "%s" (%s).',
                    $guard->name,
                    $incident->title,
                    $incident->category
                ),
                level: 'danger',
                actionUrl: route('admin.incidents.show', $incident)
            ));
        }

        return redirect()
            ->route('guard.incidents.show', $incident)
            ->with('success', 'Incident report submitted.');
    }

    public function show(Request $request, IncidentReport $incident): View
    {
        abort_unless($incident->guard_id === $request->user()->id, 403);

        $incident->load(['checkpoint', 'images', 'patrolLog']);

        return view('guard.incidents.show', [
            'incident' => $incident,
        ]);
    }
}
