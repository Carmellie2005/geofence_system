<?php

namespace Database\Seeders;

use App\Models\Checkpoint;
use App\Models\ChecklistItem;
use App\Models\PatrolAssignment;
use App\Models\PatrolSchedule;
use App\Models\PatrolScheduleAssignment;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $adminEmail = 'admin@campuspatrol.local';
        $adminName = 'Campus Patrol Administrator';
        $adminPassword = 'password';

        $admin = User::query()->where('role', User::ROLE_ADMIN)->first();
        $adminByEmail = User::query()->where('email', $adminEmail)->first();

        if ($adminByEmail) {
            $adminByEmail->forceFill([
                'name' => $adminName,
                'role' => User::ROLE_ADMIN,
                'password' => Hash::make($adminPassword),
            ])->save();

            $admin = $adminByEmail;
        } elseif ($admin) {
            $admin->forceFill([
                'name' => $adminName,
                'email' => $adminEmail,
                'role' => User::ROLE_ADMIN,
                'password' => Hash::make($adminPassword),
            ])->save();
        } else {
            $admin = User::query()->create([
                'name' => $adminName,
                'email' => $adminEmail,
                'password' => Hash::make($adminPassword),
                'role' => User::ROLE_ADMIN,
            ]);
        }

        User::query()
            ->where('role', User::ROLE_ADMIN)
            ->where('id', '!=', $admin->id)
            ->delete();

        User::query()
            ->whereIn('email', ['guard@example.com', 'guard2@campus.local'])
            ->where('role', User::ROLE_GUARD)
            ->delete();

        $guards = User::query()
            ->where('role', User::ROLE_GUARD)
            ->orderBy('id')
            ->take(2)
            ->get()
            ->values();

        $guardA = $guards->get(0);
        $guardB = $guards->get(1);

        $seedDefaultCheckpoints = filter_var(
            (string) env('SEED_DEFAULT_CHECKPOINTS', 'false'),
            FILTER_VALIDATE_BOOLEAN,
            FILTER_NULL_ON_FAILURE
        );
        $seedDefaultCheckpoints = is_bool($seedDefaultCheckpoints) ? $seedDefaultCheckpoints : false;

        $checkpointByCode = collect();

        if ($seedDefaultCheckpoints) {
            $checkpoints = collect([
            [
                'name' => 'Admin Building',
                'code' => 'CP-ADMIN',
                'description' => 'Administration and registrar offices.',
                'building_type' => Checkpoint::BUILDING_TYPE_ADMIN,
                'map_icon' => Checkpoint::ICON_ADMIN,
                'latitude' => 10.3554804,
                'longitude' => 124.9664020,
                'geofence_radius_m' => 20,
                'is_active' => true,
            ],
            [
                'name' => 'Marine Biology Building',
                'code' => 'CP-MARBIO',
                'description' => 'Marine biology classrooms and laboratories.',
                'building_type' => Checkpoint::BUILDING_TYPE_LAB,
                'map_icon' => Checkpoint::ICON_LAB,
                'latitude' => 10.3553667,
                'longitude' => 124.9669404,
                'geofence_radius_m' => 20,
                'is_active' => true,
            ],
            [
                'name' => 'IT Building',
                'code' => 'CP-ITBLDG',
                'description' => 'Information technology lecture rooms and computer labs.',
                'building_type' => Checkpoint::BUILDING_TYPE_ACADEMIC,
                'map_icon' => Checkpoint::ICON_SCHOOL,
                'latitude' => 10.3549520,
                'longitude' => 124.9670974,
                'geofence_radius_m' => 20,
                'is_active' => true,
            ],
            [
                'name' => 'SSC Hall',
                'code' => 'CP-SSCHALL',
                'description' => 'Student services and central hall area.',
                'building_type' => Checkpoint::BUILDING_TYPE_HALL,
                'map_icon' => Checkpoint::ICON_HALL,
                'latitude' => 10.3555157,
                'longitude' => 124.9660492,
                'geofence_radius_m' => 20,
                'is_active' => true,
            ],
            [
                'name' => 'HR Office',
                'code' => 'CP-HROFFICE',
                'description' => 'Human resources office and adjacent hallway.',
                'building_type' => Checkpoint::BUILDING_TYPE_OFFICE,
                'map_icon' => Checkpoint::ICON_OFFICE,
                'latitude' => 10.3554135,
                'longitude' => 124.9666553,
                'geofence_radius_m' => 20,
                'is_active' => true,
            ],
            [
                'name' => 'Fisheries Building',
                'code' => 'CP-FISHERY',
                'description' => 'Fisheries department building perimeter.',
                'building_type' => Checkpoint::BUILDING_TYPE_FISHPOND,
                'map_icon' => Checkpoint::ICON_FISHPOND,
                'latitude' => 10.3553083,
                'longitude' => 124.9654098,
                'geofence_radius_m' => 20,
                'is_active' => true,
            ],
            [
                'name' => 'Ladies Dorm',
                'code' => 'CP-LDORM',
                'description' => 'Women dormitory grounds and entrances.',
                'building_type' => Checkpoint::BUILDING_TYPE_DORM,
                'map_icon' => Checkpoint::ICON_DORM,
                'latitude' => 10.3548023,
                'longitude' => 124.9651857,
                'geofence_radius_m' => 20,
                'is_active' => true,
            ],
            [
                'name' => 'Boys Dorm',
                'code' => 'CP-BDORM',
                'description' => 'Men dormitory grounds and entrances.',
                'building_type' => Checkpoint::BUILDING_TYPE_DORM,
                'map_icon' => Checkpoint::ICON_DORM,
                'latitude' => 10.3531669,
                'longitude' => 124.9664279,
                'geofence_radius_m' => 20,
                'is_active' => true,
            ],
            [
                'name' => 'Agritech Building',
                'code' => 'CP-AGRITECH',
                'description' => 'Agricultural technology classrooms and work areas.',
                'building_type' => Checkpoint::BUILDING_TYPE_ACADEMIC,
                'map_icon' => Checkpoint::ICON_SCHOOL,
                'latitude' => 10.3530343,
                'longitude' => 124.9659973,
                'geofence_radius_m' => 20,
                'is_active' => true,
            ],
            [
                'name' => 'Library',
                'code' => 'CP-LIBRARY',
                'description' => 'Library reading zones and surrounding walkway.',
                'building_type' => Checkpoint::BUILDING_TYPE_LIBRARY,
                'map_icon' => Checkpoint::ICON_LIBRARY,
                'latitude' => 10.3554385,
                'longitude' => 124.9657093,
                'geofence_radius_m' => 20,
                'is_active' => true,
            ],
            [
                'name' => 'Research and Extension Services Building',
                'code' => 'CP-RESBLDG',
                'description' => 'Research and extension offices.',
                'building_type' => Checkpoint::BUILDING_TYPE_FACILITY,
                'map_icon' => Checkpoint::ICON_FACILITY,
                'latitude' => 10.3554209,
                'longitude' => 124.9665730,
                'geofence_radius_m' => 20,
                'is_active' => true,
            ],
        ])->map(function (array $checkpointData) {
            $latitude = (float) $checkpointData['latitude'];
            $longitude = (float) $checkpointData['longitude'];
            $halfSideMeters = 12.0;
            $metersPerDegreeLat = 111320.0;
            $metersPerDegreeLng = max(1.0, $metersPerDegreeLat * cos(deg2rad($latitude)));
            $latDelta = $halfSideMeters / $metersPerDegreeLat;
            $lngDelta = $halfSideMeters / $metersPerDegreeLng;

            $checkpointData['geofence_type'] = 'polygon';
            $checkpointData['geofence_polygon'] = [
                ['lat' => $latitude + $latDelta, 'lng' => $longitude - $lngDelta],
                ['lat' => $latitude + $latDelta, 'lng' => $longitude + $lngDelta],
                ['lat' => $latitude - $latDelta, 'lng' => $longitude + $lngDelta],
                ['lat' => $latitude - $latDelta, 'lng' => $longitude - $lngDelta],
            ];

            return Checkpoint::query()->updateOrCreate(
                ['code' => $checkpointData['code']],
                $checkpointData
            );
            });
            $checkpointByCode = $checkpoints->keyBy('code');
        }

        if ($seedDefaultCheckpoints && $admin && $guardA && $guardB) {
            $today = now()->toDateString();
            $tomorrow = now()->addDay()->toDateString();

            $dailyPlan = [
                [$guardA, 'CP-ADMIN', 'Evening Shift', '18:00', '18:30'],
                [$guardA, 'CP-MARBIO', 'Evening Shift', '18:40', '19:10'],
                [$guardA, 'CP-ITBLDG', 'Evening Shift', '19:20', '19:50'],
                [$guardA, 'CP-LIBRARY', 'Evening Shift', '20:00', '20:30'],
                [$guardA, 'CP-RESBLDG', 'Evening Shift', '20:40', '21:10'],
                [$guardB, 'CP-SSCHALL', 'Evening Shift', '18:00', '18:30'],
                [$guardB, 'CP-HROFFICE', 'Evening Shift', '18:40', '19:10'],
                [$guardB, 'CP-FISHERY', 'Evening Shift', '19:20', '19:50'],
                [$guardB, 'CP-LDORM', 'Evening Shift', '20:00', '20:30'],
                [$guardB, 'CP-BDORM', 'Evening Shift', '20:40', '21:10'],
                [$guardB, 'CP-AGRITECH', 'Evening Shift', '21:20', '21:50'],
            ];

            foreach ($dailyPlan as [$guard, $checkpointCode, $shift, $start, $end]) {
                $checkpoint = $checkpointByCode->get($checkpointCode);
                if (! $checkpoint) {
                    continue;
                }

                PatrolAssignment::query()->updateOrCreate(
                    [
                        'guard_id' => $guard->id,
                        'checkpoint_id' => $checkpoint->id,
                        'assignment_date' => $today,
                    ],
                    [
                        'shift_label' => $shift,
                        'window_start' => $start,
                        'window_end' => $end,
                    ]
                );

                PatrolAssignment::query()->updateOrCreate(
                    [
                        'guard_id' => $guard->id,
                        'checkpoint_id' => $checkpoint->id,
                        'assignment_date' => $tomorrow,
                    ],
                    [
                        'shift_label' => $shift,
                        'window_start' => $start,
                        'window_end' => $end,
                    ]
                );
            }

            PatrolSchedule::query()
                ->where('created_by', $admin->id)
                ->whereIn('patrol_date', [$today, $tomorrow])
                ->whereIn('title', [
                    'Morning Campus Patrol',
                    'Evening Campus Patrol',
                    'Evening Campus Patrol - Team A',
                    'Evening Campus Patrol - Team B',
                ])
                ->delete();

            $schedulePlans = [
                [
                    'title' => 'Evening Campus Patrol - Team A',
                    'date' => $today,
                    'start' => '18:00',
                    'end' => '21:10',
                    'guard' => $guardA,
                    'checkpoint_codes' => ['CP-ADMIN', 'CP-MARBIO', 'CP-ITBLDG', 'CP-LIBRARY', 'CP-RESBLDG'],
                ],
                [
                    'title' => 'Evening Campus Patrol - Team B',
                    'date' => $today,
                    'start' => '18:00',
                    'end' => '21:50',
                    'guard' => $guardB,
                    'checkpoint_codes' => ['CP-SSCHALL', 'CP-HROFFICE', 'CP-FISHERY', 'CP-LDORM', 'CP-BDORM', 'CP-AGRITECH'],
                ],
                [
                    'title' => 'Evening Campus Patrol - Team A',
                    'date' => $tomorrow,
                    'start' => '18:00',
                    'end' => '21:10',
                    'guard' => $guardA,
                    'checkpoint_codes' => ['CP-ADMIN', 'CP-MARBIO', 'CP-ITBLDG', 'CP-LIBRARY', 'CP-RESBLDG'],
                ],
                [
                    'title' => 'Evening Campus Patrol - Team B',
                    'date' => $tomorrow,
                    'start' => '18:00',
                    'end' => '21:50',
                    'guard' => $guardB,
                    'checkpoint_codes' => ['CP-SSCHALL', 'CP-HROFFICE', 'CP-FISHERY', 'CP-LDORM', 'CP-BDORM', 'CP-AGRITECH'],
                ],
            ];

            foreach ($schedulePlans as $plan) {
                $schedule = PatrolSchedule::query()->updateOrCreate(
                    [
                        'title' => $plan['title'],
                        'patrol_date' => $plan['date'],
                        'created_by' => $admin->id,
                    ],
                    [
                        'start_time' => $plan['start'],
                        'end_time' => $plan['end'],
                        'status' => 'scheduled',
                    ]
                );

                $schedule->assignments()->delete();

                $scheduledCheckpoints = collect($plan['checkpoint_codes'])
                    ->map(fn (string $code) => $checkpointByCode->get($code))
                    ->filter()
                    ->values();

                foreach ($scheduledCheckpoints as $index => $checkpoint) {
                    PatrolScheduleAssignment::create([
                        'patrol_schedule_id' => $schedule->id,
                        'guard_id' => $plan['guard']->id,
                        'checkpoint_id' => $checkpoint->id,
                        'sequence_order' => $index + 1,
                        'window_start' => $plan['start'],
                        'window_end' => $plan['end'],
                        'status' => 'pending',
                    ]);
                }
            }
        }

        $defaultChecklistItems = [
            'Area inspected',
            'Doors checked',
            'Lights checked',
            'Windows secured',
            'Suspicious activity observed',
            'Area clear',
            'Damage observed',
        ];

        foreach ($defaultChecklistItems as $index => $label) {
            ChecklistItem::query()->updateOrCreate(
                ['label' => $label],
                [
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );
        }
    }
}
