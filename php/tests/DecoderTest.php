<?php

declare(strict_types=1);

namespace Heremaps\FlexiblePolyline\Tests;

use Heremaps\FlexiblePolyline\FlexiblePolyline;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;

class DecoderTest extends FixtureTestCase
{
    #[DataProvider('roundingProvider')]
    public function testDecodesFixtures(string $folder): void
    {
        $encodedLines = self::readLines($folder . '/encoded.txt');
        $decodedLines = self::readLines($folder . '/decoded.txt');
        self::assertSameSize($encodedLines, $decodedLines);

        foreach ($encodedLines as $i => $encodedLine) {
            $message = sprintf('%s, line %d', $folder, $i + 1);
            $expected = self::parseLine($decodedLines[$i]);
            $decoded = FlexiblePolyline::decode($encodedLine);

            self::assertSame($expected['precision'], $decoded['precision'], $message);
            self::assertSame($expected['thirdDim'], $decoded['thirdDim'], $message);
            self::assertSame($expected['thirdDimPrecision'], $decoded['thirdDimPrecision'], $message);
            self::assertEqualsWithDelta($expected['polyline'], $decoded['polyline'], 1e-12, $message);
        }
    }

    public function testDoesNotAccumulateFloatingPointError(): void
    {
        $coordinates = [];
        for ($i = 0; $i < 1000; $i++) {
            $coordinates[] = [round(50 + sin($i) / 3, 7), round(8 + cos($i) / 3, 7)];
        }

        $decoded = FlexiblePolyline::decode(FlexiblePolyline::encode($coordinates, 7, FlexiblePolyline::ABSENT));

        foreach ($coordinates as $i => [$lat, $lng]) {
            self::assertSame($lat, (float)$decoded['polyline'][$i][0]);
            self::assertSame($lng, (float)$decoded['polyline'][$i][1]);
        }
    }

    public function testDecodesHeaderWithoutPoints(): void
    {
        self::assertSame(
            ['precision' => 5, 'thirdDim' => 0, 'thirdDimPrecision' => 0, 'polyline' => []],
            FlexiblePolyline::decode('BF')
        );
    }

    public function testReadsThirdDimension(): void
    {
        self::assertSame(FlexiblePolyline::ABSENT, FlexiblePolyline::getThirdDimension('BFoz5xJ67i1BU'));
        self::assertSame(FlexiblePolyline::LEVEL, FlexiblePolyline::getThirdDimension('BVoz5xJ67i1BU'));
        self::assertSame(FlexiblePolyline::ALTITUDE, FlexiblePolyline::getThirdDimension('BlBoz5xJ67i1BU'));
        self::assertSame(FlexiblePolyline::ELEVATION, FlexiblePolyline::getThirdDimension('B1Boz5xJ67i1BU'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidEncodingProvider(): array
    {
        return [
            'empty string' => [''],
            'version only' => ['B'],
            'unsupported version' => ['CFoz5xJ67i1B'],
            'unfinished number' => ['BFoz5xJ67i1B1B7PzIhaxL7'],
            'missing longitude' => ['BFoz5xJ'],
            'missing third dimension' => ['BlBoz5xJ67i1B'],
            'character below the alphabet' => ['BF!!'],
            'character in a gap of the alphabet' => ['BF..'],
            'character above the alphabet' => ['BF~~'],
            'multibyte character' => ['BFž'],
        ];
    }

    #[DataProvider('invalidEncodingProvider')]
    public function testRejectsInvalidEncoding(string $encoded): void
    {
        $this->expectException(InvalidArgumentException::class);

        FlexiblePolyline::decode($encoded);
    }

    public function testThirdDimensionRejectsMissingHeader(): void
    {
        $this->expectException(InvalidArgumentException::class);

        FlexiblePolyline::getThirdDimension('');
    }
}
