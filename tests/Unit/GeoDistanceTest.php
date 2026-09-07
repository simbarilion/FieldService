<?php

namespace Tests\Unit;

use App\Services\GeoDistance;
use Tests\TestCase;

class GeoDistanceTest extends TestCase
{
    public function test_same_point_is_zero_meters(): void
    {
        $this->assertSame(0, (new GeoDistance)->meters(53.35, 83.78, 53.35, 83.78));
    }

    public function test_known_points_are_about_one_kilometer(): void
    {
        $meters = (new GeoDistance)->meters(53.3474, 83.7784, 53.3564, 83.7784);
        $this->assertGreaterThan(900, $meters);
        $this->assertLessThan(1100, $meters);
    }
}
