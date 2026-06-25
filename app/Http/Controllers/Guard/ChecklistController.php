<?php

namespace App\Http\Controllers\Guard;

use App\Http\Controllers\Controller;
use App\Models\ChecklistItem;
use App\Models\ChecklistResponse;
use App\Models\PatrolLog;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ChecklistController extends Controller
{
    public function edit(Request $request, PatrolLog $patrolLog): View
    {
        abort_unless($patrolLog->guard_id === $request->user()->id, 403);
        abort_unless($patrolLog->status === 'verified', 403, 'Checklist is only available for verified scans.');

        $patrolLog->load(['checkpoint', 'checklistResponses.checklistItem']);

        $checklistItems = ChecklistItem::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $existing = $patrolLog->checklistResponses->keyBy('checklist_item_id');

        return view('guard.checklists.edit', [
            'patrolLog' => $patrolLog,
            'checklistItems' => $checklistItems,
            'existingResponses' => $existing,
        ]);
    }

    public function update(Request $request, PatrolLog $patrolLog): RedirectResponse
    {
        abort_unless($patrolLog->guard_id === $request->user()->id, 403);
        abort_unless($patrolLog->status === 'verified', 403);

        $checklistItems = ChecklistItem::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $rules = [
            'items' => ['required', 'array'],
        ];

        foreach ($checklistItems as $item) {
            $rules['items.'.$item->id.'.value'] = ['required', Rule::in(['0', '1'])];
            $rules['items.'.$item->id.'.remarks'] = ['nullable', 'string', 'max:500'];
        }

        $validated = $request->validate($rules);

        DB::transaction(function () use ($validated, $checklistItems, $patrolLog) {
            foreach ($checklistItems as $item) {
                $payload = $validated['items'][$item->id];

                ChecklistResponse::updateOrCreate(
                    [
                        'patrol_log_id' => $patrolLog->id,
                        'checklist_item_id' => $item->id,
                    ],
                    [
                        'response' => $payload['value'] === '1',
                        'remarks' => $payload['remarks'] ?? null,
                    ]
                );
            }

            $patrolLog->update([
                'checklist_completed' => true,
            ]);
        });

        return redirect()
            ->route('guard.history')
            ->with('success', 'Patrol checklist submitted successfully.');
    }
}
