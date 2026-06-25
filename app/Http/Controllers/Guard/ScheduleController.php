<?php

namespace App\Http\Controllers\Guard;

use App\Http\Controllers\Controller;
use App\Models\PatrolScheduleAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function index(Request $request): View
    {
        $selectedDate = $request->input('date', Carbon::today()->toDateString());

        if (strtotime($selectedDate) === false) {
            $selectedDate = Carbon::today()->toDateString();
        }

        $assignments = PatrolScheduleAssignment::query()
            ->with(['patrolSchedule', 'checkpoint'])
            ->where('guard_id', $request->user()->id)
            ->whereHas('patrolSchedule', fn ($query) => $query->whereDate('patrol_date', $selectedDate))
            ->orderBy('sequence_order')
            ->get();

        return view('guard.schedules.index', [
            'selectedDate' => $selectedDate,
            'assignments' => $assignments,
        ]);
    }
}
