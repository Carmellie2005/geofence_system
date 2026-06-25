<?php

namespace Tests\Feature;

use App\Models\Checkpoint;
use App\Models\GuardSelfieVerification;
use App\Models\PatrolAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuardPatrolScanTest extends TestCase
{
    use RefreshDatabase;

    public function test_guard_can_submit_verified_scan_when_inside_geofence(): void
    {
        $guard = User::factory()->create([
            'role' => User::ROLE_GUARD,
        ]);

        $checkpoint = Checkpoint::create([
            'name' => 'Main Gate',
            'code' => 'CP-MAINGATE',
            'description' => 'Main gate area.',
            'latitude' => 14.6547300,
            'longitude' => 121.0641400,
            'geofence_radius_m' => 50,
            'geofence_type' => 'polygon',
            'geofence_polygon' => [
                ['lat' => 14.6549000, 'lng' => 121.0639500],
                ['lat' => 14.6549000, 'lng' => 121.0643300],
                ['lat' => 14.6545600, 'lng' => 121.0643300],
                ['lat' => 14.6545600, 'lng' => 121.0639500],
            ],
            'is_active' => true,
        ]);

        PatrolAssignment::create([
            'guard_id' => $guard->id,
            'checkpoint_id' => $checkpoint->id,
            'assignment_date' => now()->toDateString(),
            'shift_label' => 'Morning Shift',
            'window_start' => '06:00',
            'window_end' => '10:00',
        ]);

        $selfieVerification = GuardSelfieVerification::create([
            'guard_id' => $guard->id,
            'image_path' => 'patrol-selfies/test-selfie-a.jpg',
            'captured_at' => now(),
        ]);

        $response = $this->actingAs($guard)->postJson(route('guard.scan.store'), [
            'qr_payload' => 'CP-MAINGATE',
            'latitude' => 14.6547300,
            'longitude' => 121.0641400,
            'selfie_verification_id' => $selfieVerification->id,
            'pre_scan_checklist' => $this->validPreScanChecklist(),
        ]);

        $response->assertOk()
            ->assertJsonPath('status', 'verified');

        $this->assertDatabaseHas('patrol_logs', [
            'guard_id' => $guard->id,
            'checkpoint_id' => $checkpoint->id,
            'status' => 'verified',
        ]);
    }

    public function test_guard_scan_is_rejected_when_outside_geofence(): void
    {
        $guard = User::factory()->create([
            'role' => User::ROLE_GUARD,
        ]);

        $checkpoint = Checkpoint::create([
            'name' => 'Library Wing',
            'code' => 'CP-LIBRARY',
            'description' => null,
            'latitude' => 14.6555200,
            'longitude' => 121.0667100,
            'geofence_radius_m' => 30,
            'geofence_type' => 'polygon',
            'geofence_polygon' => [
                ['lat' => 14.6557000, 'lng' => 121.0665000],
                ['lat' => 14.6557000, 'lng' => 121.0669200],
                ['lat' => 14.6553400, 'lng' => 121.0669200],
                ['lat' => 14.6553400, 'lng' => 121.0665000],
            ],
            'is_active' => true,
        ]);

        PatrolAssignment::create([
            'guard_id' => $guard->id,
            'checkpoint_id' => $checkpoint->id,
            'assignment_date' => now()->toDateString(),
            'shift_label' => 'Morning Shift',
        ]);

        $selfieVerification = GuardSelfieVerification::create([
            'guard_id' => $guard->id,
            'image_path' => 'patrol-selfies/test-selfie-b.jpg',
            'captured_at' => now(),
        ]);

        $response = $this->actingAs($guard)->postJson(route('guard.scan.store'), [
            'qr_payload' => 'CP-LIBRARY',
            'latitude' => 14.6600000,
            'longitude' => 121.0700000,
            'selfie_verification_id' => $selfieVerification->id,
            'pre_scan_checklist' => $this->validPreScanChecklist(),
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('status', 'rejected');

        $this->assertDatabaseHas('patrol_logs', [
            'guard_id' => $guard->id,
            'checkpoint_id' => $checkpoint->id,
            'status' => 'rejected',
        ]);
    }

    public function test_guard_scan_requires_selfie_verification_before_qr_submission(): void
    {
        $guard = User::factory()->create([
            'role' => User::ROLE_GUARD,
        ]);

        $checkpoint = Checkpoint::create([
            'name' => 'Admin Building',
            'code' => 'CP-ADMIN',
            'description' => 'Admin area.',
            'latitude' => 10.3554804,
            'longitude' => 124.9664020,
            'geofence_radius_m' => 20,
            'geofence_type' => 'polygon',
            'geofence_polygon' => [
                ['lat' => 10.3556404, 'lng' => 124.9662100],
                ['lat' => 10.3556404, 'lng' => 124.9665940],
                ['lat' => 10.3553204, 'lng' => 124.9665940],
                ['lat' => 10.3553204, 'lng' => 124.9662100],
            ],
            'is_active' => true,
        ]);

        PatrolAssignment::create([
            'guard_id' => $guard->id,
            'checkpoint_id' => $checkpoint->id,
            'assignment_date' => now()->toDateString(),
            'shift_label' => 'Morning Shift',
        ]);

        $response = $this->actingAs($guard)->postJson(route('guard.scan.store'), [
            'qr_payload' => 'CP-ADMIN',
            'latitude' => 10.3554804,
            'longitude' => 124.9664020,
            'pre_scan_checklist' => $this->validPreScanChecklist(),
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('selfie_verification_id');

        $this->assertDatabaseMissing('patrol_logs', [
            'guard_id' => $guard->id,
            'checkpoint_id' => $checkpoint->id,
            'status' => 'verified',
        ]);
    }

    public function test_guard_scan_requires_required_pre_scan_checklist_items(): void
    {
        $guard = User::factory()->create([
            'role' => User::ROLE_GUARD,
        ]);

        $checkpoint = Checkpoint::create([
            'name' => 'Research Building',
            'code' => 'CP-RESEARCH',
            'description' => 'Research zone.',
            'latitude' => 10.3554804,
            'longitude' => 124.9664020,
            'geofence_radius_m' => 20,
            'geofence_type' => 'polygon',
            'geofence_polygon' => [
                ['lat' => 10.3556404, 'lng' => 124.9662100],
                ['lat' => 10.3556404, 'lng' => 124.9665940],
                ['lat' => 10.3553204, 'lng' => 124.9665940],
                ['lat' => 10.3553204, 'lng' => 124.9662100],
            ],
            'is_active' => true,
        ]);

        PatrolAssignment::create([
            'guard_id' => $guard->id,
            'checkpoint_id' => $checkpoint->id,
            'assignment_date' => now()->toDateString(),
            'shift_label' => 'Morning Shift',
        ]);

        $selfieVerification = GuardSelfieVerification::create([
            'guard_id' => $guard->id,
            'image_path' => 'patrol-selfies/test-selfie-c.jpg',
            'captured_at' => now(),
        ]);

        $response = $this->actingAs($guard)->postJson(route('guard.scan.store'), [
            'qr_payload' => 'CP-RESEARCH',
            'latitude' => 10.3554804,
            'longitude' => 124.9664020,
            'selfie_verification_id' => $selfieVerification->id,
            'pre_scan_checklist' => [
                'area_inspected' => false,
                'doors_checked' => true,
                'lights_checked' => true,
                'windows_secured' => true,
                'suspicious_activity_observed' => false,
                'area_clear' => true,
                'damage_observed' => false,
                'checklist_notes' => 'Incomplete required checklist.',
            ],
        ]);

        $response
            ->assertStatus(422)
            ->assertJsonPath('status', 'rejected')
            ->assertJsonPath('message', 'Complete the required patrol checklist before scanning.');
    }

    private function validPreScanChecklist(): array
    {
        return [
            'area_inspected' => true,
            'doors_checked' => true,
            'lights_checked' => true,
            'windows_secured' => true,
            'suspicious_activity_observed' => false,
            'area_clear' => true,
            'damage_observed' => false,
            'checklist_notes' => 'All critical checks completed before scan.',
        ];
    }
}
