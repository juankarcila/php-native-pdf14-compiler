<?php

declare(strict_types=1);

namespace NativePdf;

/**
 * Built-in Standard-14 PDF Type1 fonts guaranteed across all PDF readers
 * without embedding external TTF binaries.
 */
enum FontStyle: string
{
    case Regular = 'F1';
    case Bold = 'F2';
    case Mono = 'F3';

    public function baseFontName(): string
    {
        return match ($this) {
            self::Regular => 'Helvetica',
            self::Bold => 'Helvetica-Bold',
            self::Mono => 'Courier',
        };
    }
}
