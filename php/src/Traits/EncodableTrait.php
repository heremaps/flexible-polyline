<?php

declare(strict_types=1);

namespace Heremaps\FlexiblePolyline\Traits;

use InvalidArgumentException;

trait EncodableTrait
{
    /**
     * Encodes points into a flexible polyline.
     *
     * @param array<array{0: int|float, 1: int|float, 2?: int|float}> $coordinates `[lat, lng]` or `[lat, lng, z]`
     * @param int|null $precision Decimal places of latitude and longitude, 0 to 15
     * @param int|null $thirdDim Meaning of the third value, one of the class constants such as `ALTITUDE`
     * @param int $thirdDimPrecision Decimal places of the third value, 0 to 15
     *
     * @throws InvalidArgumentException when an argument is out of range or a point misses a coordinate
     */
    public static function encode(
        array $coordinates,
        ?int $precision = null,
        ?int $thirdDim = null,
        int $thirdDimPrecision = 0
    ): string {
        $precision ??= self::DEFAULT_PRECISION;
        $thirdDim ??= self::ABSENT;

        $multiplierDegree = 10 ** $precision;
        $multiplierZ = 10 ** $thirdDimPrecision;
        $encodedHeaderList = self::encodeHeader($precision, $thirdDim, $thirdDimPrecision);
        $encodedCoords = [];
        $dimensions = $thirdDim ? 3 : 2;

        $lastLat = 0;
        $lastLng = 0;
        $lastZ = 0;

        foreach ($coordinates as $index => $location) {
            if (!isset($location[0], $location[1]) || ($thirdDim && !isset($location[2]))) {
                throw new InvalidArgumentException(sprintf(
                    'Point %s should have %d coordinates',
                    $index,
                    $dimensions
                ));
            }

            $lat = (int)round($location[0] * $multiplierDegree);
            $encodedCoords[] = self::encodeScaledValue($lat - $lastLat);
            $lastLat = $lat;

            $lng = (int)round($location[1] * $multiplierDegree);
            $encodedCoords[] = self::encodeScaledValue($lng - $lastLng);
            $lastLng = $lng;

            if ($thirdDim) {
                $z = (int)round($location[2] * $multiplierZ);
                $encodedCoords[] = self::encodeScaledValue($z - $lastZ);
                $lastZ = $z;
            }
        }

        return implode('', array_merge([$encodedHeaderList], $encodedCoords));
    }

    /**
     * @internal
     */
    public static function encodeHeader(int $precision, int $thirdDim, int $thirdDimPrecision): string
    {
        if ($precision < 0 || $precision > 15) {
            throw new InvalidArgumentException('precision out of range. Should be between 0 and 15');
        }
        if ($thirdDimPrecision < 0 || $thirdDimPrecision > 15) {
            throw new InvalidArgumentException('thirdDimPrecision out of range. Should be between 0 and 15');
        }
        if ($thirdDim < 0 || $thirdDim > 7 || $thirdDim === 4 || $thirdDim === 5) {
            throw new InvalidArgumentException('thirdDim should be one of 0, 1, 2, 3, 6 or 7');
        }

        $res = ($thirdDimPrecision << 7) | ($thirdDim << 4) | $precision;
        return self::encodeUnsignedNumber(self::FORMAT_VERSION) . self::encodeUnsignedNumber($res);
    }

    /**
     * @internal
     */
    public static function encodeUnsignedNumber(float $val): string
    {
        $res = '';
        $numVal = (int)$val;
        while ($numVal > 0x1F) {
            $res .= self::ENCODING_TABLE[($numVal & 0x1F) | 0x20];
            $numVal >>= 5;
        }

        return $res . self::ENCODING_TABLE[$numVal];
    }

    /**
     * @internal
     */
    public static function encodeScaledValue(float $value): string
    {
        $shifted = (int)$value << 1;

        return self::encodeUnsignedNumber($value < 0 ? ~$shifted : $shifted);
    }
}
