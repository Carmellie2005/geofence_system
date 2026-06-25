<?php

namespace App\Http\Controllers\Guard;

use App\Http\Controllers\Controller;
use App\Models\Checkpoint;
use App\Models\GuardFaceEnrollment;
use App\Models\GuardSelfieVerification;
use App\Models\PatrolAssignment;
use App\Models\PatrolLog;
use App\Models\PatrolScheduleAssignment;
use App\Models\User;
use App\Notifications\SystemEventNotification;
use App\Services\GeofenceService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PatrolController extends Controller
{
    private const EVENING_START = '18:00';
    private const EVENING_END = '23:59';
    private const FACE_MATCH_THRESHOLD = 0.48;

    public function index(): View
    {
        $user = auth()->user();

        $mapCheckpoints = Checkpoint::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $todayAssignments = PatrolScheduleAssignment::query()
            ->with(['checkpoint', 'patrolSchedule'])
            ->where('guard_id', $user->id)
            ->whereHas('patrolSchedule', fn ($query) => $query->whereDate('patrol_date', Carbon::today()))
            ->orderBy('sequence_order')
            ->get();

        $recentLogs = PatrolLog::query()
            ->with('checkpoint')
            ->where('guard_id', $user->id)
            ->latest('scanned_at')
            ->limit(10)
            ->get();

        $faceEnrollmentImageUrls = GuardFaceEnrollment::query()
            ->where('guard_id', $user->id)
            ->where('is_active', true)
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (GuardFaceEnrollment $enrollment) => Storage::disk('public')->url($enrollment->image_path))
            ->values();

        return view('guard.scan', [
            'mapCheckpoints' => $mapCheckpoints,
            'todayAssignments' => $todayAssignments,
            'recentLogs' => $recentLogs,
            'faceEnrollmentImageUrls' => $faceEnrollmentImageUrls,
            'selfieDemoFallbackEnabled' => $this->isSelfieDemoFallbackEnabled(),
        ]);
    }

    public function store(Request $request, GeofenceService $geofenceService): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'qr_payload' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'selfie_verification_id' => ['required', 'integer', 'exists:guard_selfie_verifications,id'],
            'checkpoint_status' => ['nullable', 'in:clear,issue_found'],
            'pre_scan_checklist' => ['required', 'array'],
            'pre_scan_checklist.area_inspected' => ['required', 'boolean'],
            'pre_scan_checklist.doors_checked' => ['required', 'boolean'],
            'pre_scan_checklist.lights_checked' => ['required', 'boolean'],
            'pre_scan_checklist.windows_secured' => ['required', 'boolean'],
            'pre_scan_checklist.suspicious_activity_observed' => ['required', 'boolean'],
            'pre_scan_checklist.area_clear' => ['required', 'boolean'],
            'pre_scan_checklist.damage_observed' => ['required', 'boolean'],
            'pre_scan_checklist.checklist_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $requiredChecklistFlags = [
            'area_inspected',
            'doors_checked',
            'lights_checked',
            'windows_secured',
        ];
        foreach ($requiredChecklistFlags as $flag) {
            if (! ($validated['pre_scan_checklist'][$flag] ?? false)) {
                $message = 'Complete the required patrol checklist before scanning.';
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'status' => 'rejected',
                        'message' => $message,
                    ], 422);
                }

                return redirect()
                    ->route('guard.scan')
                    ->with('error', $message);
            }
        }

        $guard = $request->user();
        $selfieVerification = GuardSelfieVerification::query()
            ->find($validated['selfie_verification_id']);

        if (! $selfieVerification || $selfieVerification->guard_id !== $guard->id) {
            $message = 'Selfie verification is required before scanning. Please take a selfie first.';
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'status' => 'rejected',
                    'message' => $message,
                ], 422);
            }

            return redirect()
                ->route('guard.scan')
                ->with('error', $message);
        }

        $checkpoint = Checkpoint::query()
            ->where('code', $validated['qr_payload'])
            ->first();

        $status = 'rejected';
        $failureReason = null;
        $legacyAssignment = null;
        $scheduleAssignment = null;
        $distance = 0.0;

        if (! $checkpoint) {
            $failureReason = 'Checkpoint QR code is invalid.';
        } elseif (! $checkpoint->is_active) {
            $failureReason = 'Checkpoint is currently inactive.';
        } else {
            $scheduleAssignment = PatrolScheduleAssignment::query()
                ->with('patrolSchedule')
                ->where('guard_id', $guard->id)
                ->where('checkpoint_id', $checkpoint->id)
                ->whereHas('patrolSchedule', fn ($query) => $query->whereDate('patrol_date', Carbon::today()))
                ->orderBy('sequence_order')
                ->first();

            if (! $scheduleAssignment) {
                $legacyAssignment = PatrolAssignment::query()
                    ->where('guard_id', $guard->id)
                    ->where('checkpoint_id', $checkpoint->id)
                    ->whereDate('assignment_date', Carbon::today())
                    ->first();
            }

            if (! $scheduleAssignment && ! $legacyAssignment) {
                $failureReason = 'You are not assigned to this checkpoint today.';
            } else {
                $currentTime = now()->format('H:i');
                if ($this->shouldEnforceTimeRestrictions() && ! $this->isWithinEveningWindow($currentTime)) {
                    $failureReason = sprintf(
                        'Checkpoint scanning is allowed only during evening patrol hours (%s-%s).',
                        self::EVENING_START,
                        self::EVENING_END
                    );
                } else {
                    $windowStart = $scheduleAssignment?->window_start ?? $legacyAssignment?->window_start;
                    $windowEnd = $scheduleAssignment?->window_end ?? $legacyAssignment?->window_end;

                    if (
                        $this->shouldEnforceTimeRestrictions()
                        && is_string($windowStart) && $windowStart !== ''
                        && is_string($windowEnd) && $windowEnd !== ''
                        && ! $this->isWithinWindow($currentTime, $windowStart, $windowEnd)
                    ) {
                        $failureReason = sprintf('This checkpoint can only be scanned between %s and %s.', $windowStart, $windowEnd);
                    } else {
                        $guardLatitude = (float) $validated['latitude'];
                        $guardLongitude = (float) $validated['longitude'];
                        $checkpointLatitude = (float) $checkpoint->latitude;
                        $checkpointLongitude = (float) $checkpoint->longitude;

                        $distance = $geofenceService->distanceInMeters(
                            $guardLatitude,
                            $guardLongitude,
                            $checkpointLatitude,
                            $checkpointLongitude
                        );

                        $isInsideGeofence = true;
                        if ($checkpoint->usesPolygonGeofence()) {
                            $isInsideGeofence = $geofenceService->isInsidePolygon(
                                $guardLatitude,
                                $guardLongitude,
                                (array) $checkpoint->geofence_polygon
                            );
                        } elseif ($checkpoint->usesCircleGeofence()) {
                            $isInsideGeofence = $geofenceService->isWithinRadius(
                                $guardLatitude,
                                $guardLongitude,
                                $checkpointLatitude,
                                $checkpointLongitude,
                                (int) $checkpoint->geofence_radius_m
                            );
                        }

                        if (! $isInsideGeofence) {
                            $failureReason = $checkpoint->usesPolygonGeofence()
                                ? 'You are outside the allowed checkpoint geofence polygon.'
                                : 'You are outside the allowed checkpoint geofence radius.';
                        } else {
                            $status = 'verified';
                            if ($scheduleAssignment) {
                                $scheduleAssignment->update([
                                    'status' => 'completed',
                                    'completed_at' => now(),
                                ]);
                            }
                        }
                    }
                }
            }
        }

        $log = PatrolLog::create([
            'guard_id' => $guard->id,
            'checkpoint_id' => $checkpoint?->id,
            'patrol_assignment_id' => $legacyAssignment?->id,
            'patrol_schedule_id' => $scheduleAssignment?->patrol_schedule_id,
            'patrol_schedule_assignment_id' => $scheduleAssignment?->id,
            'qr_payload' => $validated['qr_payload'],
            'guard_latitude' => $validated['latitude'],
            'guard_longitude' => $validated['longitude'],
            'distance_meters' => round($distance, 2),
            'status' => $status,
            'checkpoint_status' => $status === 'verified' ? ($validated['checkpoint_status'] ?? 'clear') : null,
            'failure_reason' => $failureReason,
            'pre_scan_checklist' => $validated['pre_scan_checklist'],
            'pre_scan_checklist_completed' => true,
            'checklist_completed' => false,
            'scanned_at' => now(),
        ]);

        $message = $status === 'verified'
            ? 'Patrol checkpoint verified successfully.'
            : ($failureReason ?? 'Patrol validation failed.');

        $admins = User::query()
            ->where('role', User::ROLE_ADMIN)
            ->get();
        foreach ($admins as $admin) {
            $admin->notify(new SystemEventNotification(
                title: $status === 'verified' ? 'Checkpoint Verified' : 'Checkpoint Scan Rejected',
                message: $status === 'verified'
                    ? sprintf(
                        '%s verified %s (%s).',
                        $guard->name,
                        $checkpoint?->name ?? $validated['qr_payload'],
                        optional($log->scanned_at)->format('M d, Y H:i')
                    )
                    : sprintf(
                        '%s scan rejected at %s. Reason: %s',
                        $guard->name,
                        $checkpoint?->name ?? $validated['qr_payload'],
                        $failureReason ?? 'Validation failed'
                    ),
                level: $status === 'verified' ? 'info' : 'danger',
                actionUrl: route('admin.logs.index')
            ));
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => $status === 'verified',
                'status' => $status,
                'message' => $message,
                'checkpoint' => $checkpoint?->name,
                'distance_meters' => $log->distance_meters,
                'geofence_type' => $checkpoint?->hasEnabledGeofence()
                    ? ($checkpoint->usesPolygonGeofence() ? 'polygon' : 'circle')
                    : 'disabled',
                'scanned_at' => $log->scanned_at->toDateTimeString(),
                'log_id' => $log->id,
                'checklist_url' => route('guard.checklists.edit', $log),
            ], $status === 'verified' ? 200 : 422);
        }

        return redirect()
            ->route('guard.scan')
            ->with($status === 'verified' ? 'success' : 'error', $message);
    }

    public function storeSelfie(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'selfie_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'face_verified' => ['required', 'accepted'],
            'face_match_score' => ['nullable', 'numeric', 'between:0,2'],
            'face_match_threshold' => ['nullable', 'numeric', 'between:0,2'],
        ]);

        $guard = $request->user();
        $enrollmentCount = GuardFaceEnrollment::query()
            ->where('guard_id', $guard->id)
            ->where('is_active', true)
            ->count();
        $hasEnrollment = $enrollmentCount > 0;
        $demoFallbackEnabled = $this->isSelfieDemoFallbackEnabled();

        if (! $hasEnrollment && ! $demoFallbackEnabled) {
            return response()->json([
                'success' => false,
                'message' => 'No face enrollment found for this guard. Ask supervisor to upload enrollment images first.',
            ], 422);
        }

        $serverFaceMatchThreshold = self::FACE_MATCH_THRESHOLD;
        $score = null;

        if ($hasEnrollment) {
            if (! isset($validated['face_match_score'], $validated['face_match_threshold'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Face verification payload is incomplete. Please retake selfie.',
                ], 422);
            }

            $score = round((float) $validated['face_match_score'], 6);
            $clientThreshold = round((float) $validated['face_match_threshold'], 6);

            if ($clientThreshold > 0.8 || $clientThreshold < 0.2) {
                return response()->json([
                    'success' => false,
                    'message' => 'Face verification threshold is invalid. Please retry verification.',
                ], 422);
            }

            if ($score > $serverFaceMatchThreshold) {
                return response()->json([
                    'success' => false,
                    'message' => 'Face did not match enrolled identity. Please retake a clear selfie.',
                ], 422);
            }
        }

        $path = $validated['selfie_image']->store('patrol-selfies', 'public');

        $verification = GuardSelfieVerification::query()->create([
            'guard_id' => $guard->id,
            'image_path' => $path,
            'face_verified' => true,
            'face_match_score' => $score,
            'face_match_threshold' => $hasEnrollment ? $serverFaceMatchThreshold : null,
            'captured_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => $hasEnrollment
                ? 'Selfie verified. QR scanner is now enabled.'
                : 'Selfie captured in demo mode. QR scanner is now enabled.',
            'selfie_verification_id' => $verification->id,
            'captured_at' => $verification->captured_at?->toDateTimeString(),
            'image_url' => Storage::disk('public')->url($path),
            'face_match_score' => $verification->face_match_score,
            'verification_mode' => $hasEnrollment ? 'face_match' : 'demo_selfie',
        ], 201);
    }

    private function isWithinEveningWindow(string $time): bool
    {
        return $this->isWithinWindow($time, self::EVENING_START, self::EVENING_END);
    }

    private function isWithinWindow(string $time, string $start, string $end): bool
    {
        return preg_match('/^\d{2}:\d{2}$/', $time) === 1
            && preg_match('/^\d{2}:\d{2}$/', $start) === 1
            && preg_match('/^\d{2}:\d{2}$/', $end) === 1
            && $time >= $start
            && $time <= $end;
    }

    private function isSelfieDemoFallbackEnabled(): bool
    {
        $rawOverride = env('SELFIE_DEMO_FALLBACK');
        if ($rawOverride !== null && $rawOverride !== '') {
            $envOverride = filter_var(
                (string) $rawOverride,
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );
            if (is_bool($envOverride)) {
                return $envOverride;
            }
        }

        return app()->environment('local');
    }

    private function shouldEnforceTimeRestrictions(): bool
    {
        if (app()->environment('testing')) {
            return false;
        }

        $rawOverride = env('PATROL_ENFORCE_TIME_RESTRICTIONS');
        if ($rawOverride !== null && $rawOverride !== '') {
            $envOverride = filter_var(
                (string) $rawOverride,
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );
            if (is_bool($envOverride)) {
                return $envOverride;
            }
        }

        return true;
    }
}
