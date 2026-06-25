<?php

namespace Tests\Feature;

use App\Models\Checkpoint;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCheckpointPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkpoint_created_from_map_persists_after_logout_and_login(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin User',
            'email' => 'admin@campuspatrol.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN,
        ]);

        $this->actingAs($admin);

        $createResponse = $this->postJson(route('admin.checkpoints.map.store'), [
            'name' => 'Multipurpose Court',
            'description' => 'Covered court checkpoint',
            'latitude' => 10.3551234,
            'longitude' => 124.9661234,
            'is_active' => true,
        ]);

        $createResponse
            ->assertCreated()
            ->assertJsonPath('checkpoint.name', 'Multipurpose Court');

        $checkpointId = (int) $createResponse->json('checkpoint.id');

        $this->assertDatabaseHas('checkpoints', [
            'id' => $checkpointId,
            'name' => 'Multipurpose Court',
        ]);

        $this->post(route('logout'))->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => 'admin@campuspatrol.local',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('checkpoints', [
            'id' => $checkpointId,
            'name' => 'Multipurpose Court',
        ]);

        $dashboardResponse = $this->get(route('dashboard'));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee('Multipurpose Court');

        $checkpoint = Checkpoint::query()->find($checkpointId);
        $this->assertNotNull($checkpoint);
        $this->assertGreaterThanOrEqual(3, count((array) $checkpoint->geofence_polygon));
    }
}

