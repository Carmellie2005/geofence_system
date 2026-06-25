<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Checkpoint;
use App\Services\CheckpointIconAiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckpointController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): View
    {
        $search = $request->string('q')->toString();

        $checkpoints = Checkpoint::query()
            ->when($search, function ($query, $searchValue) {
                $query->where('name', 'like', '%'.$searchValue.'%')
                    ->orWhere('code', 'like', '%'.$searchValue.'%');
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $mapCheckpoints = Checkpoint::query()
            ->latest()
            ->get();

        return view('admin.checkpoints.index', [
            'checkpoints' => $checkpoints,
            'mapCheckpoints' => $mapCheckpoints,
            'search' => $search,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('admin.checkpoints.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, CheckpointIconAiService $checkpointIconAiService): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'building_type' => ['nullable', 'string', 'max:50'],
            'map_icon' => ['nullable', 'string', 'max:50'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'geofence_radius_m' => ['nullable', 'integer', 'between:5,1000'],
            'geofence_polygon' => ['required', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $polygon = $this->decodePolygon($request->input('geofence_polygon'));
        if (count($polygon) < 3) {
            throw ValidationException::withMessages([
                'geofence_polygon' => 'Draw a polygon with at least 3 points for polygon geofence.',
            ]);
        }

        [$centroidLatitude, $centroidLongitude] = $this->polygonCentroid($polygon);
        $validated['latitude'] = $centroidLatitude;
        $validated['longitude'] = $centroidLongitude;
        $classification = $checkpointIconAiService->classify(
            $validated['name'],
            $validated['description'] ?? null,
            $request->input('building_type'),
            $request->input('map_icon')
        );
        $validated['building_type'] = $classification['building_type'];
        $validated['map_icon'] = $classification['map_icon'];
        $validated['geofence_type'] = 'polygon';
        $validated['geofence_polygon'] = $polygon;
        $validated['geofence_radius_m'] = (int) ($validated['geofence_radius_m'] ?? 20);

        do {
            $generatedCode = 'CP-'.Str::upper(Str::random(8));
        } while (Checkpoint::query()->where('code', $generatedCode)->exists());

        $validated['code'] = $generatedCode;
        $validated['is_active'] = $request->boolean('is_active', true);

        Checkpoint::create($validated);

        return redirect()
            ->route('admin.checkpoints.index')
            ->with('success', 'Checkpoint created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Checkpoint $checkpoint): View
    {
        return view('admin.checkpoints.show', [
            'checkpoint' => $checkpoint,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Checkpoint $checkpoint): View
    {
        return view('admin.checkpoints.edit', [
            'checkpoint' => $checkpoint,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(
        Request $request,
        Checkpoint $checkpoint,
        CheckpointIconAiService $checkpointIconAiService
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'building_type' => ['nullable', 'string', 'max:50'],
            'map_icon' => ['nullable', 'string', 'max:50'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'geofence_radius_m' => ['nullable', 'integer', 'between:5,1000'],
            'geofence_polygon' => ['required', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $polygon = $this->decodePolygon($request->input('geofence_polygon'));
        if (count($polygon) < 3) {
            throw ValidationException::withMessages([
                'geofence_polygon' => 'Draw a polygon with at least 3 points for polygon geofence.',
            ]);
        }

        [$centroidLatitude, $centroidLongitude] = $this->polygonCentroid($polygon);
        $validated['latitude'] = $centroidLatitude;
        $validated['longitude'] = $centroidLongitude;
        $classification = $checkpointIconAiService->classify(
            $validated['name'],
            $validated['description'] ?? null,
            $request->input('building_type'),
            $request->input('map_icon')
        );
        $validated['building_type'] = $classification['building_type'];
        $validated['map_icon'] = $classification['map_icon'];
        $validated['geofence_type'] = 'polygon';
        $validated['geofence_polygon'] = $polygon;
        $validated['geofence_radius_m'] = (int) ($validated['geofence_radius_m'] ?? $checkpoint->geofence_radius_m ?? 20);

        $validated['is_active'] = $request->boolean('is_active');

        $checkpoint->update($validated);

        return redirect()
            ->route('admin.checkpoints.index')
            ->with('success', 'Checkpoint updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Checkpoint $checkpoint): RedirectResponse
    {
        $checkpoint->delete();

        return redirect()
            ->route('admin.checkpoints.index')
            ->with('success', 'Checkpoint deleted successfully.');
    }

    public function autoAssignIcons(CheckpointIconAiService $checkpointIconAiService): RedirectResponse
    {
        $checkpoints = Checkpoint::query()->orderBy('id')->get();
        $updatedCount = 0;
        $aiCount = 0;
        $heuristicCount = 0;

        foreach ($checkpoints as $checkpoint) {
            $oldBuildingType = (string) $checkpoint->building_type;
            $oldMapIcon = (string) $checkpoint->map_icon;

            $classification = $checkpointIconAiService->classify(
                (string) $checkpoint->name,
                $checkpoint->description,
                $checkpoint->building_type,
                $checkpoint->map_icon
            );

            $newBuildingType = (string) $classification['building_type'];
            $newMapIcon = (string) $classification['map_icon'];

            if ($oldBuildingType === $newBuildingType && $oldMapIcon === $newMapIcon) {
                continue;
            }

            $checkpoint->update([
                'building_type' => $newBuildingType,
                'map_icon' => $newMapIcon,
            ]);
            $updatedCount++;

            if (($classification['source'] ?? '') === 'ai') {
                $aiCount++;
            } else {
                $heuristicCount++;
            }
        }

        if ($updatedCount === 0) {
            return redirect()
                ->route('admin.checkpoints.index')
                ->with('success', 'AI icon identification completed. No changes were needed.');
        }

        return redirect()
            ->route('admin.checkpoints.index')
            ->with(
                'success',
                "AI icon identification completed. Updated {$updatedCount} checkpoint(s) ({$aiCount} AI, {$heuristicCount} fallback)."
            );
    }

    public function storeGeofenceFromMap(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'checkpoint_id' => ['required', 'integer', 'exists:checkpoints,id'],
            'geofence_polygon' => ['nullable', 'array'],
            'geofence_polygon.*.lat' => ['required_with:geofence_polygon', 'numeric', 'between:-90,90'],
            'geofence_polygon.*.lng' => ['required_with:geofence_polygon', 'numeric', 'between:-180,180'],
        ]);

        /** @var Checkpoint $checkpoint */
        $checkpoint = Checkpoint::query()->findOrFail((int) $validated['checkpoint_id']);
        $polygon = collect($validated['geofence_polygon'] ?? [])
            ->map(fn (array $point): array => [
                'lat' => (float) $point['lat'],
                'lng' => (float) $point['lng'],
            ])
            ->values()
            ->all();

        if (count($polygon) < 3) {
            $checkpoint->update([
                'geofence_type' => 'disabled',
                'geofence_polygon' => null,
            ]);

            return response()->json([
                'message' => 'Checkpoint geofence disabled. You can draw and save an area later.',
                'checkpoint' => [
                    'id' => $checkpoint->id,
                    'name' => $checkpoint->name,
                    'geofence_type' => $checkpoint->geofence_type,
                    'geofence_polygon' => $checkpoint->geofence_polygon,
                    'latitude' => (float) $checkpoint->latitude,
                    'longitude' => (float) $checkpoint->longitude,
                ],
            ]);
        }

        [$centroidLatitude, $centroidLongitude] = $this->polygonCentroid($polygon);

        $checkpoint->update([
            'geofence_type' => 'polygon',
            'geofence_polygon' => $polygon,
            'latitude' => $centroidLatitude,
            'longitude' => $centroidLongitude,
        ]);

        return response()->json([
            'message' => 'Checkpoint geofence area updated successfully.',
            'checkpoint' => [
                'id' => $checkpoint->id,
                'name' => $checkpoint->name,
                'geofence_type' => $checkpoint->geofence_type,
                'geofence_polygon' => $checkpoint->geofence_polygon,
                'latitude' => (float) $checkpoint->latitude,
                'longitude' => (float) $checkpoint->longitude,
            ],
        ]);
    }

    public function storeFromMap(Request $request, CheckpointIconAiService $checkpointIconAiService): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'building_type' => ['nullable', 'string', 'max:50'],
            'map_icon' => ['nullable', 'string', 'max:50'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'is_active' => ['nullable', 'boolean'],
            'geofence_polygon' => ['nullable', 'array', 'min:3'],
            'geofence_polygon.*.lat' => ['required_with:geofence_polygon', 'numeric', 'between:-90,90'],
            'geofence_polygon.*.lng' => ['required_with:geofence_polygon', 'numeric', 'between:-180,180'],
        ]);

        $polygon = collect($validated['geofence_polygon'] ?? [])
            ->map(fn (array $point): array => [
                'lat' => (float) $point['lat'],
                'lng' => (float) $point['lng'],
            ])
            ->values()
            ->all();

        $latitude = (float) $validated['latitude'];
        $longitude = (float) $validated['longitude'];

        if (count($polygon) < 3) {
            $polygon = $this->defaultPolygonAroundPoint($latitude, $longitude, 12.0);
        }

        [$centroidLatitude, $centroidLongitude] = $this->polygonCentroid($polygon);
        $classification = $checkpointIconAiService->classify(
            $validated['name'],
            $validated['description'] ?? null,
            $request->input('building_type'),
            $request->input('map_icon')
        );
        $buildingType = $classification['building_type'];
        $mapIcon = $classification['map_icon'];

        do {
            $generatedCode = 'CP-'.Str::upper(Str::random(8));
        } while (Checkpoint::query()->where('code', $generatedCode)->exists());

        $checkpoint = Checkpoint::query()->create([
            'name' => $validated['name'],
            'code' => $generatedCode,
            'description' => $validated['description'] ?? null,
            'building_type' => $buildingType,
            'map_icon' => $mapIcon,
            'latitude' => $centroidLatitude,
            'longitude' => $centroidLongitude,
            'geofence_radius_m' => 20,
            'geofence_type' => 'polygon',
            'geofence_polygon' => $polygon,
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        return response()->json([
            'message' => 'Building checkpoint added from map successfully.',
            'checkpoint' => [
                'id' => $checkpoint->id,
                'name' => $checkpoint->name,
                'code' => $checkpoint->code,
                'building_type' => $checkpoint->building_type,
                'building_type_label' => $checkpoint->buildingTypeLabel(),
                'map_icon' => $checkpoint->map_icon,
                'map_icon_color' => $checkpoint->iconMeta()['color'],
                'latitude' => (float) $checkpoint->latitude,
                'longitude' => (float) $checkpoint->longitude,
                'geofence_type' => $checkpoint->geofence_type,
                'geofence_polygon' => $checkpoint->geofence_polygon,
                'is_active' => (bool) $checkpoint->is_active,
                'icon_ai_source' => $classification['source'] ?? 'heuristic',
                'icon_ai_confidence' => $classification['confidence'] ?? 0.0,
            ],
        ], 201);
    }

    /**
     * @return array<int, array{lat: float, lng: float}>
     */
    private function decodePolygon(?string $rawPolygon): array
    {
        if (! is_string($rawPolygon) || trim($rawPolygon) === '') {
            return [];
        }

        $decoded = json_decode($rawPolygon, true);
        if (! is_array($decoded)) {
            return [];
        }

        $points = [];
        foreach ($decoded as $point) {
            $lat = is_array($point) ? ($point['lat'] ?? null) : null;
            $lng = is_array($point) ? ($point['lng'] ?? null) : null;

            if (! is_numeric($lat) || ! is_numeric($lng)) {
                continue;
            }

            $points[] = [
                'lat' => (float) $lat,
                'lng' => (float) $lng,
            ];
        }

        return $points;
    }

    /**
     * @param array<int, array{lat: float, lng: float}> $polygon
     * @return array{0: float, 1: float}
     */
    private function polygonCentroid(array $polygon): array
    {
        if (count($polygon) === 0) {
            return [0.0, 0.0];
        }

        $sumLat = 0.0;
        $sumLng = 0.0;

        foreach ($polygon as $point) {
            $sumLat += $point['lat'];
            $sumLng += $point['lng'];
        }

        $count = (float) count($polygon);

        return [
            $sumLat / $count,
            $sumLng / $count,
        ];
    }

    /**
     * @return array<int, array{lat: float, lng: float}>
     */
    private function defaultPolygonAroundPoint(float $latitude, float $longitude, float $halfSideMeters = 12.0): array
    {
        $metersPerDegreeLat = 111320.0;
        $metersPerDegreeLng = max(1.0, $metersPerDegreeLat * cos(deg2rad($latitude)));

        $latDelta = $halfSideMeters / $metersPerDegreeLat;
        $lngDelta = $halfSideMeters / $metersPerDegreeLng;

        return [
            ['lat' => $latitude + $latDelta, 'lng' => $longitude - $lngDelta],
            ['lat' => $latitude + $latDelta, 'lng' => $longitude + $lngDelta],
            ['lat' => $latitude - $latDelta, 'lng' => $longitude + $lngDelta],
            ['lat' => $latitude - $latDelta, 'lng' => $longitude - $lngDelta],
        ];
    }
}
