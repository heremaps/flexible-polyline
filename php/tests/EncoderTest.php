<?php

declare(strict_types=1);

namespace Heremaps\FlexiblePolyline\Tests;

use Heremaps\FlexiblePolyline\FlexiblePolyline;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;

class EncoderTest extends FixtureTestCase
{
    #[DataProvider('roundingProvider')]
    public function testEncodesFixtures(string $folder): void
    {
        $originalLines = self::readLines('original.txt');
        $encodedLines = self::readLines($folder . '/encoded.txt');
        self::assertSameSize($originalLines, $encodedLines);

        foreach ($originalLines as $i => $originalLine) {
            $input = self::parseLine($originalLine);

            if (!self::isEncodable($input)) {
                continue;
            }

            $encoded = FlexiblePolyline::encode(
                $input['polyline'],
                $input['precision'],
                $input['thirdDim'],
                $input['thirdDimPrecision']
            );

            self::assertSame($encodedLines[$i], $encoded, sprintf('%s, line %d', $folder, $i + 1));
        }
    }

    public function testEncodesPairsWithDefaultArguments(): void
    {
        $coordinates = [[50.1022829, 8.6982122], [50.1020076, 8.6956695]];

        self::assertSame('BFoz5xJ67i1B1B7P', FlexiblePolyline::encode($coordinates));
        self::assertSame('BFoz5xJ67i1B1B7P', FlexiblePolyline::encode($coordinates, 5, FlexiblePolyline::ABSENT));
    }

    public function testEncodesEmptyPolyline(): void
    {
        self::assertSame('BF', FlexiblePolyline::encode([]));
    }

    public function testRejectsPointWithoutLongitude(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Point 1');

        FlexiblePolyline::encode([[50.1, 8.6], [50.2]]);
    }

    public function testRejectsPointWithoutThirdDimension(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Point 1');

        FlexiblePolyline::encode([[50.1, 8.6, 10], [50.2, 8.7]], 5, FlexiblePolyline::ALTITUDE);
    }

    /**
     * @return array<string, array{int, int, int}>
     */
    public static function invalidHeaderProvider(): array
    {
        return [
            'negative precision' => [-1, 0, 0],
            'precision above 15' => [16, 0, 0],
            'negative third dimension precision' => [5, 2, -1],
            'third dimension precision above 15' => [5, 2, 16],
            'negative third dimension' => [5, -1, 0],
            'reserved third dimension 4' => [5, FlexiblePolyline::RESERVED1, 0],
            'reserved third dimension 5' => [5, FlexiblePolyline::RESERVED2, 0],
            'third dimension above 7' => [5, 8, 0],
        ];
    }

    #[DataProvider('invalidHeaderProvider')]
    public function testRejectsInvalidHeader(int $precision, int $thirdDim, int $thirdDimPrecision): void
    {
        $this->expectException(InvalidArgumentException::class);

        FlexiblePolyline::encode([[50.1, 8.6, 10]], $precision, $thirdDim, $thirdDimPrecision);
    }
}
