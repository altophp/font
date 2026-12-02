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
 * Compacts LTSH linear thresholds.
 *
 * The table stores one yPel byte per glyph, so the compact table keeps the
 * bytes of the retained glyphs in their new order.
 *
 * @author Simon André <smn.andre@gmail.com>
 *
 * @internal
 */
final readonly class LtshCompactor
{
    private const int HEADER_SIZE = 4;

    public static function compact(string $ltsh, GlyphIdMap $glyphIds): string
    {
        $reader = new BinaryReader($ltsh, 'LTSH compaction source');

        if (0 !== $reader->uint16(0)) {
            throw new UnsupportedFontException('Compact LTSH output supports version 0 only.');
        }

        $glyphCount = $reader->uint16(2);

        if ($glyphCount !== $glyphIds->sourceGlyphCount()) {
            throw new InvalidFontException(\sprintf(
                'LTSH numGlyphs %d does not match the font glyph count %d.',
                $glyphCount,
                $glyphIds->sourceGlyphCount(),
            ));
        }

        $yPels = $reader->string(self::HEADER_SIZE, $glyphCount);
        $compacted = '';

        foreach ($glyphIds->pairs() as $oldGlyphId => $_newGlyphId) {
            $compacted .= $yPels[$oldGlyphId];
        }

        return pack('nn', 0, \count($glyphIds)) . $compacted;
    }
}
