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

namespace Alto\Font\OpenType;

use Alto\Font\Binary\BinaryReader;
use Alto\Font\Exception\InvalidFontException;
use Alto\Font\Exception\UnsupportedFontException;

/**
 * Compacts hdmx device widths.
 *
 * Each device record keeps the widths of the retained glyphs in their new
 * order. The record maximum width is recomputed from those widths and every
 * record is padded to a 4-byte boundary.
 *
 * @author Simon André <smn.andre@gmail.com>
 *
 * @internal
 */
final readonly class HdmxCompactor
{
    private const int HEADER_SIZE = 8;
    private const int RECORD_HEADER_SIZE = 2;

    public static function compact(string $hdmx, GlyphIdMap $glyphIds): string
    {
        $reader = new BinaryReader($hdmx, 'hdmx compaction source');

        if (0 !== $reader->uint16(0)) {
            throw new UnsupportedFontException('Compact hdmx output supports version 0 only.');
        }

        $recordCount = $reader->int16(2);
        $sourceRecordSize = $reader->int32(4);
        $sourceGlyphCount = $glyphIds->sourceGlyphCount();

        if ($recordCount < 0) {
            throw new InvalidFontException(\sprintf('hdmx numRecords %d is invalid.', $recordCount));
        }

        if ($sourceRecordSize < self::RECORD_HEADER_SIZE + $sourceGlyphCount) {
            throw new InvalidFontException(\sprintf(
                'hdmx sizeDeviceRecord %d is too small for %d glyphs.',
                $sourceRecordSize,
                $sourceGlyphCount,
            ));
        }

        $reader->string(self::HEADER_SIZE, $recordCount * $sourceRecordSize);
        $recordSize = self::paddedRecordSize(\count($glyphIds));
        $records = '';

        for ($index = 0; $index < $recordCount; ++$index) {
            $offset = self::HEADER_SIZE + $index * $sourceRecordSize;
            $widths = $reader->string($offset + self::RECORD_HEADER_SIZE, $sourceGlyphCount);
            $compacted = '';
            $maxWidth = 0;

            foreach ($glyphIds->pairs() as $oldGlyphId => $_newGlyphId) {
                $width = $widths[$oldGlyphId];
                $compacted .= $width;
                $maxWidth = max($maxWidth, \ord($width));
            }

            $record = $reader->string($offset, 1) . \chr($maxWidth) . $compacted;
            $records .= str_pad($record, $recordSize, "\0");
        }

        return pack('nnN', 0, $recordCount, $recordSize) . $records;
    }

    private static function paddedRecordSize(int $glyphCount): int
    {
        return (self::RECORD_HEADER_SIZE + $glyphCount + 3) & ~3;
    }
}
