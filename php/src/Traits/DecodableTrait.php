<?php

declare(strict_types=1);

namespace Heremaps\FlexiblePolyline\Traits;

use InvalidArgumentException;

/**
 * @phpstan-type Header array{precision: int, thirdDim: int, thirdDimPrecision: int}
 */
trait DecodableTrait
{
    /**
     * Decodes a flexible polyline into its header values and points.
     *
     * Points are `[lat, lng]`, or `[lat, lng, z]` when the polyline has a third dimension.
     *
     * @return array{
     *     precision: int,
     *     thirdDim: int,
     *     thirdDimPrecision: int,
     *     polyline: list<array{0: int|float, 1: int|float, 2?: int|float}>
     * }
     *
     * @throws InvalidArgumentException when the string is not a valid flexible polyline
     */
    public static function decode(string $encoded): array
    {
        $values = self::decodeUnsignedValues($encoded);
        $header = self::decodeHeaderValues($values);

        $factorDegree = 10 ** $header['precision'];
        $factorZ = 10 ** $header['thirdDimPrecision'];
        $thirdDim = $header['thirdDim'];
        $dimensions = $thirdDim ? 3 : 2;

        if ((count($values) - 2) % $dimensions !== 0) {
            throw new InvalidArgumentException('Invalid encoding. Premature ending reached');
        }

        // Sum the integer deltas and divide last, so that floating point errors do not add up.
        $lat = 0;
        $lng = 0;
        $z = 0;
        $polyline = [];

        for ($i = 2; $i < count($values); $i += $dimensions) {
            $lat += (int)self::toSigned($values[$i]);
            $lng += (int)self::toSigned($values[$i + 1]);
            $point = [$lat / $factorDegree, $lng / $factorDegree];

            if ($thirdDim) {
                $z += (int)self::toSigned($values[$i + 2]);
                $point[] = $z / $factorZ;
            }

            $polyline[] = $point;
        }

        return [
            'precision' => $header['precision'],
            'thirdDim' => $header['thirdDim'],
            'thirdDimPrecision' => $header['thirdDimPrecision'],
            'polyline' => $polyline
        ];
    }

    /**
     * @internal
     *
     * @return Header
     */
    public static function decodeHeader(int $version, int $encodedHeader): array
    {
        if ($version !== self::FORMAT_VERSION) {
            throw new InvalidArgumentException('Invalid format version');
        }

        return [
            'precision' => $encodedHeader & 15,
            'thirdDim' => ($encodedHeader >> 4) & 7,
            'thirdDimPrecision' => ($encodedHeader >> 7) & 15,
        ];
    }

    /**
     * @internal
     */
    public static function toSigned(int $val): string
    {
        if ($val & 1) {
            $val = ~$val;
        }

        return (string)($val >> 1);
    }

    /**
     * @internal
     *
     * @return list<int>
     */
    public static function decodeUnsignedValues(string $encoded): array
    {
        $result = 0;
        $shift = 0;
        $resList = [];

        foreach (str_split($encoded) as $char) {
            $value = (int)self::decodeChar($char);
            $result |= ($value & 0x1F) << $shift;

            if (($value & 0x20) === 0) {
                $resList[] = $result;
                $result = 0;
                $shift = 0;
            } else {
                $shift += 5;
            }
        }

        if ($shift > 0) {
            throw new InvalidArgumentException('Invalid encoding');
        }

        return $resList;
    }

    /**
     * @internal
     */
    public static function decodeChar(string $char): string
    {
        $decoded = self::DECODING_TABLE[ord($char) - 45] ?? -1;

        if ($decoded === -1) {
            throw new InvalidArgumentException('Invalid encoding. Unexpected character');
        }

        return (string)$decoded;
    }

    /**
     * Reads the third dimension type, one of the class constants such as `ALTITUDE`.
     *
     * @throws InvalidArgumentException when the string is not a valid flexible polyline
     */
    public static function getThirdDimension(string $encoded): int
    {
        return self::decodeHeaderValues(self::decodeUnsignedValues($encoded))['thirdDim'];
    }

    /**
     * @param list<int> $values
     *
     * @return Header
     */
    private static function decodeHeaderValues(array $values): array
    {
        if (count($values) < 2) {
            throw new InvalidArgumentException('Invalid encoding. Missing header');
        }

        return self::decodeHeader($values[0], $values[1]);
    }
}
