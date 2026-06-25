<?php

namespace Tests\Unit;

use App\Services\GeofenceService;
use PHPUnit\Framework\TestCase;

class GeofenceServiceTest extends TestCase
{
    public function test_distance_is_near_zero_for_same_point(): void
    {
        $service = new GeofenceService();
        $distance = $service->distanceInMeters(14.65473, 121.06414, 14.65473, 121.06414);

        $this->assertLessThan(0.1, $distance);
    }

    public function test_within_radius_validation_works(): void
    {
        $service = new GeofenceService();

        $within = $service->isWithinRadius(14.65473, 121.06414, 14.65480, 121.06420, 20);
        $outside = $service->isWithinRadius(14.65473, 121.06414, 14.66000, 121.07000, 20);

        $this->assertTrue($within);
        $this->assertFalse($outside);
    }

    public function test_point_inside_polygon_validation_works(): void
    {
        $service = new GeofenceService();

        $polygon = [
            ['lat' => 10.3555000, 'lng' => 124.9657000],
            ['lat' => 10.3555000, 'lng' => 124.9661000],
            ['lat' => 10.3551000, 'lng' => 124.9661000],
            ['lat' => 10.3551000, 'lng' => 124.9657000],
        ];

        $inside = $service->isInsidePolygon(10.3553000, 124.9659000, $polygon);
        $outside = $service->isInsidePolygon(10.3560000, 124.9670000, $polygon);

        $this->assertTrue($inside);
        $this->assertFalse($outside);
    }
}
