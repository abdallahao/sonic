<?php

namespace Tests\Unit;

use App\Services\DistanceService;
use PHPUnit\Framework\TestCase;

final class DistanceServiceTest extends TestCase
{
    public function test_distance_is_symmetric_and_wraps_at_the_date_line(): void
    {
        $service = new DistanceService;
        $this->assertSame(0.0, $service->haversineKm(31.5, 34.5, 31.5, 34.5));
        $this->assertEqualsWithDelta(22.239, $service->haversineKm(0, 179.9, 0, -179.9), 0.001);
        $this->assertEqualsWithDelta(M_PI * 6371, $service->haversineKm(0, 0, 0, 180), 0.001);
        $this->assertEqualsWithDelta($service->haversineKm(31, 34, 32, 35), $service->haversineKm(32, 35, 31, 34), 1e-8);
    }
}
