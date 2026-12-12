<?php

declare(strict_types=1);

/*
 * This file is part of the ALTO library.
 *
 * © 2026-present Simon André
 *
 * For full copyright and license information, please see
 * the LICENSE file distributed with this source code.
 */

namespace Alto\Font\Tests\OpenType;

use Alto\Font\Exception\InvalidFontException;
use Alto\Font\Exception\UnsupportedFontException;
use Alto\Font\OpenType\GlyphIdMap;
use Alto\Font\OpenType\HdmxCompactor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(HdmxCompactor::class)]
final class HdmxCompactorTest extends TestCase
{
    public function testItRebuildsEachRecordForTheRetainedGlyphs(): void
    {
        $hdmx = self::hdmx(8, [
            [12, 14, [5, 9, 6, 14, 8]],
            [16, 18, [7, 12, 8, 18, 11]],
        ]);
        $glyphIds = GlyphIdMap::fromRetained(5, [1 => true, 4 => true]);

        self::assertSame(
            "\0\0\0\2\0\0\0\x08"
            . "\x0C\x09\x05\x09\x08\0\0\0"
            . "\x10\x0C\x07\x0C\x0B\0\0\0",
            HdmxCompactor::compact($hdmx, $glyphIds),
        );
    }

    public function testItPadsRecordsToFourBytesWhateverTheSourceRecordSize(): void
    {
        $unpadded = self::hdmx(7, [[9, 6, [4, 6, 5, 3, 2]]]);
        $oversized = self::hdmx(12, [[9, 6, [4, 6, 5, 3, 2]]]);
        $glyphIds = GlyphIdMap::fromRetained(5, [2 => true, 3 => true, 4 => true]);
        $expected = "\0\0\0\1\0\0\0\x08" . "\x09\x05\x04\x05\x03\x02\0\0";

        self::assertSame($expected, HdmxCompactor::compact($unpadded, $glyphIds));
        self::assertSame($expected, HdmxCompactor::compact($oversized, $glyphIds));
    }

    public function testItKeepsAnEmptyTableEmpty(): void
    {
        self::assertSame(
            "\0\0\0\0\0\0\0\x04",
            HdmxCompactor::compact(self::hdmx(8, []), GlyphIdMap::fromRetained(5, [1 => true])),
        );
    }

    /**
     * @param class-string<\Throwable> $exception
     */
    #[DataProvider('provideMalformedTables')]
    public function testItRejectsMalformedTables(string $hdmx, string $exception, string $message): void
    {
        $this->expectException($exception);
        $this->expectExceptionMessage($message);

        HdmxCompactor::compact($hdmx, GlyphIdMap::fromRetained(5, [1 => true]));
    }

    /**
     * @return iterable<string, array{string, class-string<\Throwable>, string}>
     */
    public static function provideMalformedTables(): iterable
    {
        $record = [[12, 9, [5, 9, 6, 7, 8]]];

        yield 'unsupported version' => [
            substr_replace(self::hdmx(8, $record), "\0\1", 0, 2),
            UnsupportedFontException::class,
            'Compact hdmx output supports version 0 only.',
        ];
        yield 'negative record count' => [
            substr_replace(self::hdmx(8, $record), "\xFF\xFF", 2, 2),
            InvalidFontException::class,
            'hdmx numRecords -1 is invalid.',
        ];
        yield 'record too small for the glyphs' => [
            substr_replace(self::hdmx(8, $record), "\0\0\0\x06", 4, 4),
            InvalidFontException::class,
            'hdmx sizeDeviceRecord 6 is too small for 5 glyphs.',
        ];
        yield 'negative record size' => [
            substr_replace(self::hdmx(8, $record), "\xFF\xFF\xFF\xF8", 4, 4),
            InvalidFontException::class,
            'hdmx sizeDeviceRecord -8 is too small for 5 glyphs.',
        ];
        yield 'truncated records' => [
            substr(self::hdmx(8, $record), 0, -4),
            InvalidFontException::class,
            'out of bounds in hdmx compaction source',
        ];
        yield 'oversized record count' => [
            substr_replace(self::hdmx(8, $record), "\0\2", 2, 2),
            InvalidFontException::class,
            'out of bounds in hdmx compaction source',
        ];
        yield 'truncated header' => [
            "\0\0\0\0\0\0",
            InvalidFontException::class,
            'out of bounds in hdmx compaction source',
        ];
    }

    /**
     * @param list<array{int, int, list<int>}> $records
     */
    private static function hdmx(int $recordSize, array $records): string
    {
        $data = pack('nnN', 0, \count($records), $recordSize);

        foreach ($records as [$pixelSize, $maxWidth, $widths]) {
            $data .= str_pad(pack('CC', $pixelSize, $maxWidth) . pack('C*', ...$widths), $recordSize, "\0");
        }

        return $data;
    }
}
