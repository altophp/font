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
use Alto\Font\OpenType\LtshCompactor;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(LtshCompactor::class)]
final class LtshCompactorTest extends TestCase
{
    public function testItKeepsTheThresholdsOfRetainedGlyphsInNewOrder(): void
    {
        $ltsh = self::ltsh(0, 6, "\x01\x02\x03\x04\x05\x06");
        $glyphIds = GlyphIdMap::fromRetained(6, [5 => true, 2 => true]);

        self::assertSame("\0\0\0\3\x01\x03\x06", LtshCompactor::compact($ltsh, $glyphIds));
    }

    public function testItIgnoresBytesAfterTheDeclaredGlyphs(): void
    {
        $ltsh = self::ltsh(0, 2, "\x07\x08\0\0");

        self::assertSame("\0\0\0\1\x07", LtshCompactor::compact($ltsh, GlyphIdMap::fromRetained(2, [])));
    }

    public function testItRejectsAnUnsupportedVersion(): void
    {
        $this->expectException(UnsupportedFontException::class);
        $this->expectExceptionMessage('Compact LTSH output supports version 0 only.');

        LtshCompactor::compact(self::ltsh(1, 2, "\1\1"), GlyphIdMap::fromRetained(2, []));
    }

    public function testItRejectsAGlyphCountThatDiffersFromTheFont(): void
    {
        $this->expectException(InvalidFontException::class);
        $this->expectExceptionMessage('LTSH numGlyphs 2 does not match the font glyph count 3.');

        LtshCompactor::compact(self::ltsh(0, 2, "\1\1"), GlyphIdMap::fromRetained(3, []));
    }

    public function testItRejectsTruncatedThresholds(): void
    {
        $this->expectException(InvalidFontException::class);
        $this->expectExceptionMessage('out of bounds in LTSH compaction source');

        LtshCompactor::compact(self::ltsh(0, 3, "\1\1"), GlyphIdMap::fromRetained(3, []));
    }

    public function testItRejectsATruncatedHeader(): void
    {
        $this->expectException(InvalidFontException::class);
        $this->expectExceptionMessage('out of bounds in LTSH compaction source');

        LtshCompactor::compact("\0\0\0", GlyphIdMap::fromRetained(1, []));
    }

    private static function ltsh(int $version, int $glyphCount, string $yPels): string
    {
        return pack('nn', $version, $glyphCount) . $yPels;
    }
}
