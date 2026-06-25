<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Checkpoint;
use App\Models\PatrolAssignment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PatrolAssignmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $selectedDate = $request->input('date');

        if (! $selectedDate || strtotime($selectedDate) === false) {
            $selectedDate = now()->toDateString();
        }

        $assignments = PatrolAssignment::query()
            ->with(['guardUser', 'checkpoint'])
            ->whereDate('assignment_date', $selectedDate)
            ->orderBy('window_start')
            ->paginate(15)
            ->withQueryString();

        $guards = User::query()
            ->where('role', User::ROLE_GUARD)
            ->orderBy('name')
            ->get();

        $checkpoints = Checkpoint::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.assignments.index', [
            'assignments' => $assignments,
            'guards' => $guards,
            'checkpoints' => $checkpoints,
            'selectedDate' => $selectedDate,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'guard_id' => ['required', 'exists:users,id'],
            'checkpoint_id' => ['required', 'exists:checkpoints,id'],
            'assignment_date' => ['required', 'date'],
            'shift_label' => ['required', 'string', 'max:40'],
            'window_start' => ['nullable', 'date_format:H:i'],
            'window_end' => ['nullable', 'date_format:H:i', 'after:window_start'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $guard = User::findOrFail($validated['guard_id']);

        if (! $guard->isGuard()) {
            return back()
                ->withInput()
                ->withErrors(['guard_id' => 'Selected user is not a guard account.']);
        }

        PatrolAssignment::updateOrCreate(
            [
                'guard_id' => $validated['guard_id'],
                'checkpoint_id' => $validated['checkpoint_id'],
                'assignment_date' => $validated['assignment_date'],
            ],
            [
                'shift_label' => $validated['shift_label'],
                'window_start' => $validated['window_start'] ?? null,
                'window_end' => $validated['window_end'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return redirect()
            ->route('admin.assignments.index', ['date' => $validated['assignment_date']])
            ->with('success', 'Assignment saved successfully.');
    }

    /**
     * Update the specified resource in storage.
     */
    public function destroy(PatrolAssignment $assignment): RedirectResponse
    {
        $date = $assignment->assignment_date->toDateString();
        $assignment->delete();

        return redirect()
            ->route('admin.assignments.index', ['date' => $date])
            ->with('success', 'Assignment removed.');
    }
}
