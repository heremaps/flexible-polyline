<?php

declare(strict_types=1);

namespace Heremaps\FlexiblePolyline\Tests;

use Heremaps\FlexiblePolyline\FlexiblePolyline;
use PHPUnit\Framework\TestCase;

class ReadmeExamplesTest extends TestCase
{
    private const ENCODED = 'BlBoz5xJ67i1BU1B7PUzIhaUxL7YU';

    private const POLYLINE = [
        [50.10228, 8.69821, 10],
        [50.10201, 8.69567, 20],
        [50.10063, 8.6915, 30],
        [50.09878, 8.68752, 40],
    ];

    public function testDecode(): void
    {
        self::assertSame(
            ['precision' => 5, 'thirdDim' => 2, 'thirdDimPrecision' => 0, 'polyline' => self::POLYLINE],
            FlexiblePolyline::decode(self::ENCODED)
        );
    }

    public function testEncode(): void
    {
        self::assertSame(
            self::ENCODED,
            FlexiblePolyline::encode(self::POLYLINE, 5, FlexiblePolyline::ALTITUDE, 0)
        );
    }
}
