<?php

namespace App\Services;

class GeofenceService
{
    /**
     * Calculate distance between two latitude/longitude points in meters.
     */
    public function distanceInMeters(
        float $pointALatitude,
        float $pointALongitude,
        float $pointBLatitude,
        float $pointBLongitude
    ): float {
        $earthRadius = 6371000.0;

        $latFrom = deg2rad($pointALatitude);
        $lonFrom = deg2rad($pointALongitude);
        $latTo = deg2rad($pointBLatitude);
        $lonTo = deg2rad($pointBLongitude);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(
            pow(sin($latDelta / 2), 2)
            + cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)
        ));

        return $earthRadius * $angle;
    }

    public function isWithinRadius(
        float $guardLatitude,
        float $guardLongitude,
        float $checkpointLatitude,
        float $checkpointLongitude,
        int $radiusMeters
    ): bool {
        return $this->distanceInMeters(
            $guardLatitude,
            $guardLongitude,
            $checkpointLatitude,
            $checkpointLongitude
        ) <= $radiusMeters;
    }

    /**
     * @param array<int, array{lat: mixed, lng: mixed}> $polygon
     */
    public function isInsidePolygon(
        float $guardLatitude,
        float $guardLongitude,
        array $polygon
    ): bool {
        $points = [];
        foreach ($polygon as $point) {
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

        $count = count($points);
        if ($count < 3) {
            return false;
        }

        $inside = false;
        $epsilon = 0.0000001;

        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            $yi = $points[$i]['lat'];
            $xi = $points[$i]['lng'];
            $yj = $points[$j]['lat'];
            $xj = $points[$j]['lng'];

            $onSegment = abs(($guardLongitude - $xi) * ($yj - $yi) - ($guardLatitude - $yi) * ($xj - $xi)) < $epsilon
                && min($xi, $xj) - $epsilon <= $guardLongitude
                && $guardLongitude <= max($xi, $xj) + $epsilon
                && min($yi, $yj) - $epsilon <= $guardLatitude
                && $guardLatitude <= max($yi, $yj) + $epsilon;

            if ($onSegment) {
                return true;
            }

            $intersect = (($yi > $guardLatitude) !== ($yj > $guardLatitude))
                && ($guardLongitude < ($xj - $xi) * ($guardLatitude - $yi) / (($yj - $yi) ?: $epsilon) + $xi);

            if ($intersect) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }
}
