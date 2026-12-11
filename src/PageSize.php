<?php

declare(strict_types=1);

namespace NativePdf;

/**
 * Immutable page geometry in PDF points (1 pt = 1/72 inch).
 */
final readonly class PageSize
{
    public function __construct(
        public int $width,
        public int $height,
        public int $marginLeft = 42,
        public int $marginTop = 44,
        public int $marginBottom = 48,
    ) {
    }

    public static function a4(): self
    {
        return new self(width: 595, height: 842);
    }

    public static function letter(): self
    {
        return new self(width: 612, height: 792);
    }

    public function topBaselineY(): int
    {
        return $this->height - $this->marginTop;
    }
}
