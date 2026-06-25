<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IncidentReport;
use App\Models\User;
use App\Notifications\SystemEventNotification;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class IncidentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'status' => $request->input('status'),
            'category' => $request->input('category'),
            'guard_id' => $request->input('guard_id'),
            'from_date' => $request->input('from_date'),
            'to_date' => $request->input('to_date'),
        ];

        $incidents = IncidentReport::query()
            ->with(['guardUser', 'checkpoint', 'images'])
            ->when($filters['status'], fn ($query, $value) => $query->where('status', $value))
            ->when($filters['category'], fn ($query, $value) => $query->where('category', $value))
            ->when($filters['guard_id'], fn ($query, $value) => $query->where('guard_id', $value))
            ->when($filters['from_date'], fn ($query, $value) => $query->whereDate('created_at', '>=', $value))
            ->when($filters['to_date'], fn ($query, $value) => $query->whereDate('created_at', '<=', $value))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $guards = User::query()
            ->where('role', User::ROLE_GUARD)
            ->orderBy('name')
            ->get();

        $categories = IncidentReport::query()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('admin.incidents.index', [
            'incidents' => $incidents,
            'guards' => $guards,
            'categories' => $categories,
            'filters' => $filters,
            'statuses' => ['pending', 'reviewed', 'resolved'],
        ]);
    }

    public function show(IncidentReport $incident): View
    {
        $incident->load(['guardUser', 'checkpoint', 'images', 'patrolLog', 'reviewer']);

        return view('admin.incidents.show', [
            'incident' => $incident,
            'statuses' => ['pending', 'reviewed', 'resolved'],
            'severities' => ['low', 'medium', 'high', 'critical'],
        ]);
    }

    public function update(Request $request, IncidentReport $incident): RedirectResponse
    {
        $previousStatus = $incident->status;

        $validated = $request->validate([
            'status' => ['required', Rule::in(['pending', 'reviewed', 'resolved'])],
            'severity' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'supervisor_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $incident->status = $validated['status'];
        $incident->severity = $validated['severity'];
        $incident->supervisor_notes = $validated['supervisor_notes'] ?? null;
        $incident->reviewed_by = $request->user()->id;

        if ($validated['status'] === 'resolved') {
            $incident->resolved_at = now();
        } elseif ($validated['status'] !== 'resolved') {
            $incident->resolved_at = null;
        }

        $incident->save();

        $guard = User::query()->find($incident->guard_id);
        if ($guard) {
            $statusChanged = $previousStatus !== $incident->status;
            $guard->notify(new SystemEventNotification(
                title: $statusChanged ? 'Incident Status Updated' : 'Incident Reviewed',
                message: $statusChanged
                    ? sprintf('"%s" status changed from %s to %s.', $incident->title, strtoupper($previousStatus), strtoupper($incident->status))
                    : sprintf('"%s" was updated by supervisor.', $incident->title),
                level: $incident->status === 'resolved' ? 'info' : 'warn',
                actionUrl: route('guard.incidents.show', $incident)
            ));
        }

        return redirect()
            ->route('admin.incidents.show', $incident)
            ->with('success', 'Incident report updated.');
    }
}
