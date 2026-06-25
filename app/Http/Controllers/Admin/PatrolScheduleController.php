<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Checkpoint;
use App\Models\PatrolSchedule;
use App\Models\PatrolScheduleAssignment;
use App\Models\User;
use App\Notifications\SystemEventNotification;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PatrolScheduleController extends Controller
{
    private const EVENING_START = '18:00';
    private const EVENING_END = '23:59';

    public function index(Request $request): View
    {
        $selectedDate = $request->input('date');
        $selectedGuardId = $request->input('guard_id');

        $schedules = PatrolSchedule::query()
            ->with(['assignments.guardUser', 'assignments.checkpoint'])
            ->when($selectedDate, fn ($query) => $query->whereDate('patrol_date', $selectedDate))
            ->when($selectedGuardId, fn ($query) => $query->whereHas('assignments', fn ($assignmentQuery) => $assignmentQuery->where('guard_id', $selectedGuardId)))
            ->orderByDesc('patrol_date')
            ->orderByDesc('start_time')
            ->paginate(10)
            ->withQueryString();

        $guards = User::query()
            ->where('role', User::ROLE_GUARD)
            ->orderBy('name')
            ->get();

        $checkpoints = Checkpoint::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.schedules.index', [
            'schedules' => $schedules,
            'guards' => $guards,
            'checkpoints' => $checkpoints,
            'filters' => [
                'date' => $selectedDate,
                'guard_id' => $selectedGuardId,
            ],
            'statuses' => ['scheduled', 'active', 'completed', 'cancelled'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->scheduleValidationRules());

        $guard = User::findOrFail($validated['guard_id']);
        if (! $guard->isGuard()) {
            return back()->withInput()->withErrors([
                'guard_id' => 'Selected user must be a guard account.',
            ]);
        }

        DB::transaction(function () use ($validated, $request) {
            $schedule = PatrolSchedule::create([
                'title' => $validated['title'],
                'patrol_date' => $validated['patrol_date'],
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            foreach (array_values($validated['checkpoint_ids']) as $index => $checkpointId) {
                PatrolScheduleAssignment::create([
                    'patrol_schedule_id' => $schedule->id,
                    'guard_id' => $validated['guard_id'],
                    'checkpoint_id' => $checkpointId,
                    'sequence_order' => $index + 1,
                    'window_start' => $validated['start_time'],
                    'window_end' => $validated['end_time'],
                    'status' => 'pending',
                ]);
            }
        });

        $guard->notify(new SystemEventNotification(
            title: 'New Patrol Schedule Assigned',
            message: sprintf(
                '%s on %s (%s-%s)',
                $validated['title'],
                date('M d, Y', strtotime((string) $validated['patrol_date'])),
                $validated['start_time'],
                $validated['end_time']
            ),
            level: 'info',
            actionUrl: route('guard.schedules.index', ['date' => $validated['patrol_date']])
        ));

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Patrol schedule created successfully.');
    }

    public function update(Request $request, PatrolSchedule $schedule): RedirectResponse
    {
        $validated = $request->validate($this->scheduleValidationRules());

        $guard = User::findOrFail($validated['guard_id']);
        if (! $guard->isGuard()) {
            return back()->withInput()->withErrors([
                'guard_id' => 'Selected user must be a guard account.',
            ]);
        }

        DB::transaction(function () use ($validated, $schedule) {
            $schedule->update([
                'title' => $validated['title'],
                'patrol_date' => $validated['patrol_date'],
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'status' => $validated['status'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $schedule->assignments()->delete();

            foreach (array_values($validated['checkpoint_ids']) as $index => $checkpointId) {
                PatrolScheduleAssignment::create([
                    'patrol_schedule_id' => $schedule->id,
                    'guard_id' => $validated['guard_id'],
                    'checkpoint_id' => $checkpointId,
                    'sequence_order' => $index + 1,
                    'window_start' => $validated['start_time'],
                    'window_end' => $validated['end_time'],
                    'status' => 'pending',
                ]);
            }
        });

        $guard->notify(new SystemEventNotification(
            title: 'Patrol Schedule Updated',
            message: sprintf(
                '%s on %s (%s-%s)',
                $validated['title'],
                date('M d, Y', strtotime((string) $validated['patrol_date'])),
                $validated['start_time'],
                $validated['end_time']
            ),
            level: 'warn',
            actionUrl: route('guard.schedules.index', ['date' => $validated['patrol_date']])
        ));

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Patrol schedule updated successfully.');
    }

    public function destroy(PatrolSchedule $schedule): RedirectResponse
    {
        $affectedGuards = $schedule->assignments()
            ->with('guardUser')
            ->get()
            ->pluck('guardUser')
            ->filter()
            ->unique('id')
            ->values();

        $scheduleTitle = $schedule->title;
        $scheduleDate = $schedule->patrol_date?->toDateString();

        $schedule->delete();

        foreach ($affectedGuards as $guard) {
            $guard->notify(new SystemEventNotification(
                title: 'Patrol Schedule Removed',
                message: sprintf(
                    '%s on %s was removed by supervisor.',
                    $scheduleTitle,
                    $scheduleDate ? date('M d, Y', strtotime($scheduleDate)) : 'selected date'
                ),
                level: 'danger',
                actionUrl: route('guard.schedules.index', $scheduleDate ? ['date' => $scheduleDate] : [])
            ));
        }

        return redirect()
            ->route('admin.schedules.index')
            ->with('success', 'Patrol schedule deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function scheduleValidationRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'patrol_date' => ['required', 'date'],
            'start_time' => [
                'required',
                'date_format:H:i',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $time = (string) $value;
                    if (! $this->isWithinEveningWindow($time)) {
                        $fail(sprintf(
                            'Start time must be between %s and %s (evening patrol only).',
                            self::EVENING_START,
                            self::EVENING_END
                        ));
                    }
                },
            ],
            'end_time' => [
                'required',
                'date_format:H:i',
                'after:start_time',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $time = (string) $value;
                    if (! $this->isWithinEveningWindow($time)) {
                        $fail(sprintf(
                            'End time must be between %s and %s (evening patrol only).',
                            self::EVENING_START,
                            self::EVENING_END
                        ));
                    }
                },
            ],
            'status' => ['required', Rule::in(['scheduled', 'active', 'completed', 'cancelled'])],
            'notes' => ['nullable', 'string', 'max:1000'],
            'guard_id' => ['required', 'exists:users,id'],
            'checkpoint_ids' => ['required', 'array', 'min:1'],
            'checkpoint_ids.*' => ['required', 'distinct', 'exists:checkpoints,id'],
        ];
    }

    private function isWithinEveningWindow(string $time): bool
    {
        return preg_match('/^\d{2}:\d{2}$/', $time) === 1
            && $time >= self::EVENING_START
            && $time <= self::EVENING_END;
    }
}
