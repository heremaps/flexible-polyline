<?php

declare(strict_types=1);

namespace Heremaps\FlexiblePolyline\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Reads the fixtures shared by all official implementations of the format.
 *
 * @phpstan-type Line array{
 *     precision: int,
 *     thirdDim: int,
 *     thirdDimPrecision: int,
 *     polyline: list<array{0: float, 1: float, 2?: float}>
 * }
 */
abstract class FixtureTestCase extends TestCase
{
    /**
     * @return array<string, array{string}>
     */
    public static function roundingProvider(): array
    {
        return [
            'round half even' => ['round_half_even'],
            'round half up' => ['round_half_up'],
        ];
    }

    /**
     * @return list<string>
     */
    protected static function readLines(string $path): array
    {
        $lines = file(__DIR__ . '/../../test/' . $path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        self::assertIsArray($lines);

        return $lines;
    }

    /**
     * Parses `{(precision, thirdDimPrecision, thirdDim); [(lat, lng, z), ]}`.
     *
     * @return Line
     */
    protected static function parseLine(string $line): array
    {
        [$header, $points] = explode(';', $line);

        preg_match_all('/\d+/', $header, $numbers);
        $numbers = array_map(intval(...), $numbers[0]);

        preg_match_all('/\(([^)]+)\)/', $points, $matches);

        $polyline = [];
        foreach ($matches[1] as $match) {
            $values = array_map(floatval(...), explode(',', $match));
            $polyline[] = isset($values[2])
                ? [$values[0], $values[1], $values[2]]
                : [$values[0], $values[1]];
        }

        return [
            'precision' => $numbers[0],
            'thirdDim' => $numbers[2] ?? 0,
            'thirdDimPrecision' => $numbers[1] ?? 0,
            'polyline' => $polyline,
        ];
    }

    /**
     * Reserved dimensions cannot be encoded, and the fixture inputs do not
     * carry enough digits for precisions above 10.
     *
     * @param Line $line
     */
    protected static function isEncodable(array $line): bool
    {
        return !in_array($line['thirdDim'], [4, 5], true)
            && $line['precision'] <= 10
            && $line['thirdDimPrecision'] <= 10;
    }
}
